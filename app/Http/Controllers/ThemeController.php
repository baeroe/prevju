<?php

namespace App\Http\Controllers;

/** Light/dark switch in the admin: remembered per browser, rendered by the server as data-theme on <html>. */
class ThemeController extends Controller
{
    /** Fixed modes; without a cookie prevju follows the device ('system'). */
    public const MODES = ['light', 'dark'];

    public function __invoke(string $mode)
    {
        abort_unless($mode === 'system' || in_array($mode, self::MODES, true), 404);

        // never back to another host via a forged Referer
        $back = url()->previous();
        $target = str_starts_with($back, url('/').'/') || $back === url('/') ? $back : url('/');

        return redirect($target)->withCookie($mode === 'system' ? cookie()->forget('theme') : cookie()->forever('theme', $mode));
    }

    /** 'light', 'dark' or null; only whitelisted values ever reach the HTML. */
    public static function current(): ?string
    {
        $theme = request()->cookie('theme');

        return in_array($theme, self::MODES, true) ? $theme : null;
    }
}
