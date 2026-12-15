<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SiteSettingController extends Controller
{
    private const URL_KEYS = ['resume_link_en', 'resume_link_id', 'social_link'];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('admin/settings', [
            'profile' => Profile::query()->first(),
        ]);
    }

    /**
     * Batch update site settings and hero bio.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => ['required', 'array', 'max:50'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ]);

        $settings = $validated['settings'];
        $errors = [];

        foreach ($settings as $key => $value) {
            if (!is_string($key) || !preg_match('/^[a-z0-9_]{1,100}$/', $key)) {
                $errors["settings.{$key}"] = 'Invalid setting key format.';
                continue;
            }

            if ($value === null || $value === '' || $value === '#') {
                continue;
            }

            if (in_array($key, self::URL_KEYS, true)) {
                if (strlen($value) > 500 || !filter_var($value, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $value)) {
                    $errors["settings.{$key}"] = "The {$key} must be a valid http/https URL or '#'.";
                }
            } elseif ($key === 'social_email') {
                if (strlen($value) > 255 || !preg_match('/^(mailto:)?[^\s@]+@[^\s@]+\.[^\s@]+$/i', $value)) {
                    $errors['settings.social_email'] = "The social_email must be a valid email, mailto: link, or '#'.";
                } elseif (!str_starts_with(strtolower($value), 'mailto:')) {
                    $settings['social_email'] = 'mailto:' . $value;
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $hasBio = array_key_exists('bio', $validated);
        $bioValue = $validated['bio'] ?? null;

        DB::transaction(function () use ($settings, $hasBio, $bioValue) {
            foreach ($settings as $key => $value) {
                SiteSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value ?? '']
                );
            }

            if ($hasBio) {
                $profile = Profile::query()->first() ?? new Profile();
                $profile->bio = $bioValue;
                $profile->save();
            }
        });

        session()->flash('success', 'Settings updated.');
        session()->save();
        return redirect()->back();
    }
}
