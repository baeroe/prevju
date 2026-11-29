<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Back to the previous page, but never to another host via a forged Referer. */
    protected function backWithinApp(): string
    {
        $back = url()->previous();

        return str_starts_with($back, url('/').'/') || $back === url('/') ? $back : url('/');
    }
}
