<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsOriginsTest extends TestCase
{
    public function test_cors_allows_every_configured_dev_origin(): void
    {
        config()->set('cors.allowed_origins', [
            'http://localhost:5173',
            'http://localhost:5174',
            'http://localhost:5175',
        ]);

        foreach (config('cors.allowed_origins') as $origin) {
            $this->withHeaders([
                'Origin' => $origin,
                'Access-Control-Request-Method' => 'POST',
                'Access-Control-Request-Headers' => 'content-type,accept',
            ])->options('/api/v1/renter/auth/login')
                ->assertStatus(204)
                ->assertHeader('Access-Control-Allow-Origin', $origin);
        }
    }

    public function test_comma_separated_frontend_url_is_parsed_into_allowed_origins(): void
    {
        $value = 'http://localhost:5173, http://localhost:5174,http://localhost:5175';
        putenv("FRONTEND_URL={$value}");
        $_ENV['FRONTEND_URL'] = $_SERVER['FRONTEND_URL'] = $value;

        try {
            $cors = require config_path('cors.php');
            $this->assertSame(
                ['http://localhost:5173', 'http://localhost:5174', 'http://localhost:5175'],
                $cors['allowed_origins'],
            );
        } finally {
            putenv('FRONTEND_URL');
            unset($_ENV['FRONTEND_URL'], $_SERVER['FRONTEND_URL']);
        }
    }
}
