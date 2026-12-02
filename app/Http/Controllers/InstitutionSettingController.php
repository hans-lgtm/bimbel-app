<?php

namespace App\Http\Controllers;

use App\Models\InstitutionSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class InstitutionSettingController extends Controller
{
    public function edit(): View
    {
        $setting = InstitutionSetting::current();

        return view('settings.institution', compact('setting'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'institution_name' => ['required', 'string', 'max:120'],
            'institution_tagline' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'director_name' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ], [
            'institution_name.required' => __('app.institution_name_required'),
            'logo.mimes' => __('app.logo_mimes_error'),
            'logo.max' => __('app.logo_max_error'),
        ]);

        $setting = InstitutionSetting::current();
        $logoPath = $setting->logo_path;

        if ($request->boolean('remove_logo') && $logoPath) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $isSvg = strtolower((string) $file->getClientOriginalExtension()) === 'svg'
                || str_contains((string) $file->getMimeType(), 'svg');

            if ($isSvg) {
                $sanitizedSvg = $this->sanitizeSvg((string) file_get_contents($file->getRealPath()));
                if ($sanitizedSvg === null) {
                    return back()->withErrors(['logo' => __('app.logo_mimes_error')]);
                }
                if ($logoPath) {
                    Storage::disk('public')->delete($logoPath);
                }
                $logoPath = 'branding/logos/' . $file->hashName();
                Storage::disk('public')->put($logoPath, $sanitizedSvg);
            } else {
                if ($logoPath) {
                    Storage::disk('public')->delete($logoPath);
                }
                $logoPath = $file->store('branding/logos', 'public');
            }
        }

        $setting->update([
            'institution_name' => $validated['institution_name'],
            'institution_tagline' => $validated['institution_tagline'] ?? null,
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'city' => $validated['city'] ?? null,
            'director_name' => $validated['director_name'] ?? null,
            'logo_path' => $logoPath,
        ]);

        return redirect()
            ->route('settings.institution.edit')
            ->with('success', __('app.settings_saved'));
    }

    /**
     * Strip dangerous scripts, event handlers, and external/script URIs from uploaded SVG files.
     */
    private function sanitizeSvg(string $rawSvg): ?string
    {
        if (! str_contains(strtolower($rawSvg), '<svg')) {
            return null;
        }

        // Remove dangerous elements (<script>, <foreignObject>, <iframe>, <object>, <embed>)
        $cleaned = preg_replace('/<\s*(script|foreignObject|iframe|object|embed)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $rawSvg);
        $cleaned = preg_replace('/<\s*(script|foreignObject|iframe|object|embed)\b[^>]*\/?\s*>/is', '', (string) $cleaned);

        // Remove inline event handlers (onload=, onerror=, onclick=, etc.)
        $cleaned = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string) $cleaned);

        // Neutralize javascript: and data:text/html URIs in href/xlink:href
        $cleaned = preg_replace('/\b(xlink:)?href\s*=\s*(["\'])\s*(javascript:|data:text\/html)[^"\']*\2/i', '$1href=$2#$2', (string) $cleaned);

        return trim((string) $cleaned) !== '' ? $cleaned : null;
    }
}
