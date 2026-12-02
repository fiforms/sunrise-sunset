<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\ZipCode;
use App\Services\ScheduleBuilder;
use App\Support\Branding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

class ScheduleController extends Controller
{
    public function __construct(private ScheduleBuilder $builder) {}

    /** Home page: the schedule (defaults, or whatever the query string selects) plus the options panel. */
    public function index(Request $request)
    {
        $years = $this->builder->availableYears();
        $cities = City::query()->orderBy('sort_order')->orderBy('name')->get();

        [$schedule, $errors] = $years->isEmpty() ? [null, new MessageBag] : $this->resolve($request);

        $zips = array_values((array) $request->query('zip', ['']));
        $labels = array_values((array) $request->query('label', []));
        $selectedYear = (int) ($request->query('year') && $years->contains((int) $request->query('year')) ? $request->query('year') : $years->last());

        // Phone layout: every city plus any ZIP codes in the URL, one location shown at a time.
        $mobile = null;
        $mobileDefault = 0;
        if ($years->isNotEmpty()) {
            $custom = $this->customFromQuery($request);
            $known = ZipCode::query()->whereIn('zip', array_column($custom, 'zip'))->pluck('zip')->all();
            $custom = array_values(array_filter($custom, fn ($c) => in_array($c['zip'], $known, true)));
            $mobile = $this->builder->mobile($selectedYear, $cities, $custom);

            $defaultIds = $request->has('cities') ? array_map('intval', (array) $request->query('cities')) : $cities->where('is_default', true)->pluck('id')->all();
            if ($custom && ! $request->has('cities')) {
                $mobileDefault = $cities->count();
            } else {
                foreach ($mobile['locations'] as $i => $l) {
                    if ($l['id'] !== null && in_array($l['id'], $defaultIds, true)) {
                        $mobileDefault = $i;
                        break;
                    }
                }
            }
        }

        // A real ZIP code for the example API link (the first default city's, if it can be found).
        $firstCity = $cities->firstWhere('is_default', true) ?? $cities->first();
        $apiExampleZip = $firstCity
            ? ZipCode::query()->where('city', $firstCity->name)->where('state', $firstCity->state)->orderBy('zip')->value('zip')
            : null;

        return view('home', [
            'apiExampleZip' => $apiExampleZip,
            'mobile' => $mobile,
            'mobileDefault' => $mobileDefault,
            'years' => $years,
            'cities' => $cities,
            'zipsLoaded' => ZipCode::query()->exists(),
            'schedule' => $schedule,
            'query' => $request->query(),
            'selectedYear' => $selectedYear,
            'yearChosen' => $years->contains((int) $request->query('year')),
            'selectedCities' => $request->has('cities') ? array_map('intval', (array) $request->query('cities')) : $cities->where('is_default', true)->pluck('id')->all(),
            'zipRows' => array_map(fn ($z, $i) => ['zip' => (string) $z, 'label' => (string) ($labels[$i] ?? '')], $zips ?: [''], array_keys($zips ?: [''])),
            'openOptions' => $schedule === null,
        ])->withErrors($errors);
    }

    /** Old shareable URLs (/schedule?...) now live on the home page. */
    public function legacy(Request $request)
    {
        return redirect()->route('home', $request->query(), 301);
    }

    public function pdf(Request $request)
    {
        [$schedule, $errors] = $this->resolve($request);
        if ($schedule === null) {
            return redirect()->route('home')->withErrors($errors);
        }
        $result = $schedule;

        $render = fn (?string $logo) => Pdf::loadView('schedule.pdf', ['schedule' => $result, 'logo' => $logo])
            ->setPaper('letter', 'landscape');

        try {
            $pdf = $render(Branding::logoDataUri());
            $output = $pdf->output();
        } catch (\Throwable $e) {
            // A logo the PDF engine cannot draw must not break the download.
            report($e);
            $output = $render(null)->output();
        }

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            // inline: the browser's PDF viewer shows it (with its own print/save buttons)
            'Content-Disposition' => 'inline; filename="sabbath-offering-schedule-'.$result['year'].'.pdf"',
        ]);
    }

    /** @return array<int,array{zip:string,label:string}> ZIP codes (and headings) from the query string, unvalidated */
    private function customFromQuery(Request $request): array
    {
        $zips = array_values((array) $request->query('zip', []));
        $labels = array_values((array) $request->query('label', []));
        $custom = [];
        foreach ($zips as $i => $zip) {
            $zip = substr(preg_replace('/\D/', '', (string) $zip), 0, 5);
            if ($zip !== '') {
                $custom[] = ['zip' => $zip, 'label' => mb_substr((string) ($labels[$i] ?? ''), 0, 60)];
            }
        }

        return $custom;
    }

    /** @return array{0: ?array, 1: MessageBag} the schedule (or null) and any validation errors */
    private function resolve(Request $request)
    {
        $years = $this->builder->availableYears()->all();

        $custom = $this->customFromQuery($request);

        $validator = Validator::make([
            'year' => $request->query('year', max($years ?: [(int) date('Y')])),
            'cities' => $request->query('cities', []),
            'custom' => $custom,
        ], [
            'year' => ['required', 'integer', 'in:'.implode(',', $years ?: [0])],
            'cities' => ['array'],
            'cities.*' => ['integer', 'exists:cities,id'],
            'custom' => ['array', 'max:30'],
            'custom.*.zip' => ['digits:5', 'exists:zip_codes,zip'],
        ], [
            'year.in' => 'There is no offering schedule for that year yet.',
            'custom.*.zip.digits' => 'ZIP codes must be 5 digits.',
            'custom.*.zip.exists' => 'ZIP code :input was not found.',
        ]);

        if ($validator->fails()) {
            return [null, $validator->errors()];
        }

        $data = $validator->validated();

        // No explicit choice means "every default city".
        $explicit = ! empty($data['cities']);
        $cities = City::query()
            ->when($explicit, fn ($q) => $q->whereIn('id', $data['cities']))
            ->when(! $explicit && empty($custom), fn ($q) => $q->where('is_default', true))
            ->when(! $explicit && ! empty($custom), fn ($q) => $q->whereRaw('0 = 1'))
            ->orderBy('sort_order')->orderBy('name')->get();

        if ($cities->isEmpty() && empty($custom)) {
            return [null, new MessageBag(['cities' => ['Choose at least one location or enter a ZIP code.']])];
        }

        return [$this->builder->build((int) $data['year'], $cities, $custom), new MessageBag];
    }
}
