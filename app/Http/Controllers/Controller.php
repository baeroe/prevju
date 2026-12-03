<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Back to the previous page, but never to another host via a forged Referer. */
    protected function backWithinApp(): string
    {
        return $this->withinApp(url()->previous(), url('/'));
    }

    /** $url if it points into this app, else $fallback. */
    protected function withinApp(?string $url, string $fallback): string
    {
        $url = $url ? url($url) : null;

        return $url && (str_starts_with($url, url('/').'/') || $url === url('/')) ? $url : $fallback;
    }
}
