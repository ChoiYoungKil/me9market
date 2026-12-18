<?php

namespace Tests\Feature;

use Laravel\Passport\Passport;
use Tests\TestCase;

class PassportAvailabilityTest extends TestCase
{
    public function test_unconfigured_passport_reports_unavailability_without_disclosing_internal_errors(): void
    {
        $original = Passport::$keyPath;
        Passport::loadKeysFrom(storage_path('framework/testing/no-passport-keys'));
        config(['passport.private_key' => null, 'passport.public_key' => null]);
        try {
            foreach (['passport.token', 'passport.device.code'] as $name) {
                $this->postJson(route($name))->assertStatus(503)
                    ->assertJsonPath('error', 'temporarily_unavailable')
                    ->assertDontSee('LogicException');
            }
            foreach (['passport.authorizations.authorize', 'passport.device'] as $name) {
                $this->get(route($name))->assertStatus(503)->assertSee('외부 인증 서비스');
            }
            $this->postJson(route('passport.token.refresh'))->assertUnauthorized();
        } finally {
            Passport::$keyPath = $original;
        }
    }
}
