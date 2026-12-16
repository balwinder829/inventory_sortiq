<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * Disable setting the XSRF-TOKEN cookie in response headers.
     *
     * @var bool
     */
    protected $addHttpCookie = false;
}
