<?php

namespace App\Modules\Administrator\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administrator\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function show(): View
    {
        $settings = Setting::query()->pluck('value', 'key')->all();
        $timezones = DB::table('timezone')->orderBy('id')->get();

        return view('administrator::settings.show', compact('settings', 'timezones'));
    }

    public function save(Request $request): RedirectResponse
    {
        $request->validate([
            'header_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:1024'],
            'footer_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:1024'],
            'pagination' => ['nullable', 'integer', 'min:1', 'max:500'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $data = $request->except(['_token', '_method', 'header_logo', 'footer_logo']);

        foreach (['header_logo', 'footer_logo'] as $logoField) {
            if ($request->hasFile($logoField)) {
                $path = $request->file($logoField)->store('settings', 'public');
                $data[$logoField] = 'storage/'.$path;
            }
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                continue;
            }

            Setting::query()->updateOrCreate(
                ['key' => (string) $key],
                ['value' => $value !== null ? (string) $value : null]
            );
        }

        return redirect()
            ->route('admin.settings.show')
            ->with('success', 'Settings updated successfully!');
    }
}
