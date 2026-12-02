<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\ZipCode;
use App\Services\ScheduleBuilder;
use App\Support\Branding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ScheduleController extends Controller
{
    public function __construct(private ScheduleBuilder $builder) {}

    public function index()
    {
        return view('home', [
            'years' => $this->builder->availableYears(),
            'cities' => City::query()->orderBy('sort_order')->orderBy('name')->get(),
            'zipsLoaded' => ZipCode::query()->exists(),
        ]);
    }

    public function show(Request $request)
    {
        $result = $this->resolve($request);
        if (! is_array($result)) {
            return $result;
        }

        return view('schedule.show', ['schedule' => $result, 'query' => $request->query()]);
    }

    public function pdf(Request $request)
    {
        $result = $this->resolve($request);
        if (! is_array($result)) {
            return $result;
        }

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
            'Content-Disposition' => 'attachment; filename="sabbath-offering-schedule-'.$result['year'].'.pdf"',
        ]);
    }

    /** @return array|\Illuminate\Http\RedirectResponse */
    private function resolve(Request $request)
    {
        $years = $this->builder->availableYears()->all();

        $zips = array_values((array) $request->query('zip', []));
        $labels = array_values((array) $request->query('label', []));
        $custom = [];
        foreach ($zips as $i => $zip) {
            $zip = substr(preg_replace('/\D/', '', (string) $zip), 0, 5);
            if ($zip !== '') {
                $custom[] = ['zip' => $zip, 'label' => mb_substr((string) ($labels[$i] ?? ''), 0, 60)];
            }
        }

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
            return redirect()->route('home')->withErrors($validator)->withInput();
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
            return redirect()->route('home')->withErrors(['cities' => 'Choose at least one location or enter a ZIP code.'])->withInput();
        }

        return $this->builder->build((int) $data['year'], $cities, $custom);
    }
}
