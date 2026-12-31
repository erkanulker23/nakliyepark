<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Testler gerçek bot korumasına bağlanmaz; bilgisayardaki .env anahtarı testleri etkilemesin
        config(['services.turnstile.secret_key' => null]);
    }
}
