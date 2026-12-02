<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Offering;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfferingController extends Controller
{
    public function index(Request $request)
    {
        $years = Offering::query()->orderBy('sabbath_date')->pluck('sabbath_date')
            ->map(fn ($d) => (int) $d->format('Y'))->unique()->values();
        $year = (int) $request->query('year', $years->last() ?? date('Y'));

        return view('admin.offerings', [
            'year' => $year,
            'years' => $years->push($year)->push($year + 1)->unique()->sort()->values(),
            'offerings' => Offering::query()->whereBetween('sabbath_date', ["$year-01-01", "$year-12-31"])->orderBy('sabbath_date')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sabbath_date' => ['required', 'date', 'unique:offerings,sabbath_date'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        $this->requireSaturday($data['sabbath_date']);

        $offering = Offering::query()->create($data);

        return $this->backToYear($offering, 'Offering added.');
    }

    public function update(Request $request, Offering $offering)
    {
        $data = $request->validate([
            'sabbath_date' => ['required', 'date', Rule::unique('offerings', 'sabbath_date')->ignore($offering->id)],
            'name' => ['required', 'string', 'max:120'],
        ]);
        $this->requireSaturday($data['sabbath_date']);

        $offering->update($data);

        return $this->backToYear($offering, 'Offering updated.');
    }

    public function destroy(Offering $offering)
    {
        $offering->delete();

        return $this->backToYear($offering, 'Offering deleted.');
    }

    /**
     * Bulk add: one offering per line as "date, name" (date like 2027-01-02, 1/2/2027 or Jan 2 2027).
     * Existing dates are updated.
     */
    public function bulk(Request $request)
    {
        $request->validate(['lines' => ['required', 'string']]);

        $errors = [];
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', $request->input('lines')) as $n => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = preg_split('/\s*[,\t]\s*/', $line, 2);
            try {
                $date = Carbon::parse($parts[0] ?? '');
            } catch (\Throwable) {
                $date = null;
            }
            if (! $date || empty($parts[1]) || ! $date->isSaturday()) {
                $errors[] = 'Line '.($n + 1).': expected "date, name" where the date is a Saturday.';

                continue;
            }
            $rows[] = ['sabbath_date' => $date->toDateString(), 'name' => mb_substr(trim($parts[1]), 0, 120)];
        }

        if ($errors) {
            return back()->withErrors(['lines' => $errors])->withInput();
        }

        foreach ($rows as $row) {
            Offering::query()->updateOrCreate(['sabbath_date' => $row['sabbath_date']], ['name' => $row['name']]);
        }

        $year = $rows ? substr($rows[0]['sabbath_date'], 0, 4) : date('Y');

        return redirect()->route('admin.offerings', ['year' => $year])->with('status', count($rows).' offerings saved.');
    }

    private function requireSaturday(string $date): void
    {
        if (! Carbon::parse($date)->isSaturday()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['sabbath_date' => 'The Sabbath date must be a Saturday.']);
        }
    }

    private function backToYear(Offering $offering, string $message)
    {
        return redirect()->route('admin.offerings', ['year' => $offering->sabbath_date->format('Y')])->with('status', $message);
    }
}
