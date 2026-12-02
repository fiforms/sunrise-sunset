<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\ZipCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CityController extends Controller
{
    public function index()
    {
        return view('admin.cities', [
            'cities' => City::query()->orderBy('sort_order')->orderBy('name')->get(),
            'zipsLoaded' => ZipCode::query()->exists(),
        ]);
    }

    public function store(Request $request)
    {
        City::query()->create($this->validated($request));

        return redirect()->route('admin.cities')->with('status', 'Location added.');
    }

    public function update(Request $request, City $city)
    {
        $city->update($this->validated($request));

        return redirect()->route('admin.cities')->with('status', 'Location updated.');
    }

    public function destroy(City $city)
    {
        $city->delete();

        return redirect()->route('admin.cities')->with('status', 'Location deleted.');
    }

    /** JSON helper for the "look up ZIP" button on the form. */
    public function lookup(string $zip)
    {
        $row = ZipCode::query()->find(substr(preg_replace('/\D/', '', $zip), 0, 5));
        abort_unless($row, 404);

        return response()->json($row->only(['city', 'state', 'latitude', 'longitude', 'timezone']));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'size:2'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['state'] = strtoupper($data['state']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_default'] = $request->boolean('is_default');

        return $data;
    }
}
