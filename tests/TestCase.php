<?php

namespace Tests;

use App\Modules\Security\Captcha;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Siapkan captcha yang jawabannya diketahui, lalu kirim jawaban itu di form login. */
    protected function withCaptcha(string $code = 'TES23'): static
    {
        $this->app->make(Captcha::class)->put($code);

        return $this;
    }
}
