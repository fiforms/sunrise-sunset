<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'org_name' => Setting::get('org_name'),
            'schedule_title' => Setting::get('schedule_title'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'org_name' => ['required', 'string', 'max:120'],
            'schedule_title' => ['required', 'string', 'max:120'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return redirect()->route('admin.settings')->with('status', 'Settings saved.');
    }
}
