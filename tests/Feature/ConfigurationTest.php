<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_application_uses_wib_and_indonesian_locale(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
        $this->assertSame('id', config('app.fallback_locale'));
    }

    public function test_default_password_hash_driver_is_argon2id(): void
    {
        $this->assertSame('argon2id', config('hashing.driver'));
    }
}
