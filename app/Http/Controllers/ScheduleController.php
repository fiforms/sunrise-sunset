<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\ZipCode;
use App\Services\ScheduleBuilder;
use App\Support\Branding;
use App\Support\ShareQuery;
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

        $cityIds = ShareQuery::cities($request);
        $selectedYear = (int) ($request->query('year') && $years->contains((int) $request->query('year')) ? $request->query('year') : $years->last());

        // Phone layout: every city plus any ZIP codes in the URL, one location shown at a time.
        $mobile = null;
        $mobileDefault = 0;
        if ($years->isNotEmpty()) {
            $custom = ShareQuery::custom($request);
            $known = ZipCode::query()->whereIn('zip', array_column($custom, 'zip'))->pluck('zip')->all();
            $custom = array_values(array_filter($custom, fn ($c) => in_array($c['zip'], $known, true)));
            $mobile = $this->builder->mobile($selectedYear, $cities, $custom);

            $defaultIds = $cityIds ?? $cities->where('is_default', true)->pluck('id')->all();
            if ($custom && $cityIds === null) {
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
            // ZIP codes without a cities list means "only those ZIP codes" (matches what resolve() shows).
            'selectedCities' => $cityIds ?? (ShareQuery::custom($request) ? [] : $cities->where('is_default', true)->pluck('id')->all()),
            'zipRows' => ShareQuery::custom($request) ?: [['zip' => '', 'label' => '']],
            'openOptions' => $schedule === null,
        ])->withErrors($errors);
    }

    /** Old shareable URLs (/schedule?...) now live on the home page. */
    public function legacy(Request $request)
    {
        return redirect()->route('home', $request->query(), 301);
    }

    /** Phone-friendly picker: tick the locations to include, then open the PDF. */
    public function print(Request $request)
    {
        $years = $this->builder->availableYears();
        if ($years->isEmpty()) {
            return redirect()->route('home');
        }
        $year = (int) $request->query('year');
        $year = $years->contains($year) ? $year : (int) $years->last();
        $cities = City::query()->orderBy('sort_order')->orderBy('name')->get();
        $zips = ShareQuery::custom($request);
        $known = ZipCode::query()->whereIn('zip', array_column($zips, 'zip'))->pluck('zip')->all();
        $zips = array_values(array_filter($zips, fn ($c) => in_array($c['zip'], $known, true)));

        return view('print', [
            'years' => $years,
            'year' => $year,
            'cities' => $cities,
            'zips' => $zips,
            'checked' => ShareQuery::cities($request) ?? ($zips ? [] : $cities->where('is_default', true)->pluck('id')->all()),
        ]);
    }

    /** City name for a ZIP code, used to fill in the column heading as people type. */
    public function zip(string $zip)
    {
        $row = ZipCode::query()->find(substr(preg_replace('/\D/', '', $zip), 0, 5));
        abort_unless($row, 404);

        return response()->json(['city' => $row->city, 'state' => $row->state]);
    }

    public function pdf(Request $request)
    {
        [$schedule, $errors] = $this->resolve($request);
        if ($schedule === null) {
            return redirect()->route('home')->withErrors($errors);
        }
        $result = $schedule;

        // Built from config and whitelisted params only, never from the Host header or the raw query string.
        $base = rtrim((string) config('app.url'), '/');
        $shareHost = parse_url($base, PHP_URL_HOST) ?: 'localhost';
        $params = array_filter(
            array_map(fn ($k) => is_scalar($request->query($k)) ? (string) $request->query($k) : null, ['year' => 'year', 'cities' => 'cities', 'zip' => 'zip']),
            fn ($v) => $v !== null && $v !== ''
        );
        $shareUrl = $base.'/'.($params ? '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '');

        $logo = Branding::logoDataUri();

        // The PDF is a pure function of these inputs, so use them (not the rendered bytes) as the ETag: a
        // revalidation from the browser or Cloudflare is answered with 304 without running the PDF engine.
        $headers = [
            'ETag' => '"'.md5(json_encode([$result, $shareUrl, md5((string) $logo), $this->templateVersion()])).'"',
            'Cache-Control' => 'public, max-age=300, s-maxage=1800, must-revalidate',
        ];
        $probe = response('', 200, $headers);
        if ($probe->isNotModified($request)) {
            return $probe;
        }

        $render = fn (?string $logo) => Pdf::loadView('schedule.pdf', ['schedule' => $result, 'logo' => $logo, 'shareUrl' => $shareUrl, 'shareHost' => $shareHost])
            ->setPaper('letter', 'landscape');

        try {
            $pdf = $render($logo);
            $output = $pdf->output();
        } catch (\Throwable $e) {
            // A logo the PDF engine cannot draw must not break the download.
            report($e);
            $output = $render(null)->output();
        }

        return response($output, 200, $headers + [
            'Content-Type' => 'application/pdf',
            // inline: the browser's PDF viewer shows it (with its own print/save buttons)
            'Content-Disposition' => 'inline; filename="sabbath-offering-schedule-'.$result['year'].'.pdf"',
        ]);
    }

    /** Changes when the PDF layout files change, so a deploy invalidates cached PDFs. */
    private function templateVersion(): int
    {
        return max(array_map('filemtime', glob(resource_path('views/schedule/*.blade.php')) ?: [__FILE__]));
    }

    /** @return array{0: ?array, 1: MessageBag} the schedule (or null) and any validation errors */
    private function resolve(Request $request)
    {
        $years = $this->builder->availableYears()->all();

        $custom = ShareQuery::custom($request);

        $validator = Validator::make([
            'year' => $request->query('year', max($years ?: [(int) date('Y')])),
            'cities' => ShareQuery::cities($request) ?? [],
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
