<?php

namespace App\Http\Middleware;

use App\Http\Controllers\ThemeController;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            ...parent::share($request),
            'locale' => $locale,
            'theme' => ThemeController::current() ?? 'system',
            'translations' => fn () => json_decode(file_get_contents(lang_path("{$locale}.json")), true),
        ];
    }
}
