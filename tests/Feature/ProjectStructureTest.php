<?php

use App\Shared\ApiResponse;
use Tests\TestCase;

uses(TestCase::class);

it('autoloads the response envelope from the shared kernel only', function () {
    expect(class_exists(ApiResponse::class))->toBeTrue()
        ->and(class_exists('App\Support\ApiResponse'))->toBeFalse();
});

it('declares every module boundary', function () {
    $modules = ['Identity', 'Organization', 'Tenancy', 'Billing', 'Support', 'Platform', 'Expense', 'Reporting'];

    foreach ($modules as $module) {
        expect(file_exists(base_path("app/Modules/{$module}/README.md")))->toBeTrue();
    }
});

it('exposes the accepted policy defaults through configuration', function () {
    expect(config('renter.invitation_ttl_days'))->toBe(7)
        ->and(config('billing.invoice.max_attempts'))->toBe(3)
        ->and(config('billing.increment.proposal_lead_days'))->toBe(7)
        ->and(config('localization.currency'))->toBe('BDT')
        ->and(config('localization.sms.enabled'))->toBeFalse();
});

it('registers the three additional api route files', function () {
    foreach (['api_v1_renter.php', 'api_v1_platform.php', 'api_v1_webhooks.php'] as $file) {
        expect(file_exists(base_path("routes/v1/{$file}")))->toBeTrue();
    }
});

it('does not serve api documentation in the testing environment', function () {
    $ui = $this->get('/docs/api');
    $document = $this->get('/docs/api.json');

    expect($ui->isSuccessful())->toBeFalse()
        ->and($document->isSuccessful())->toBeFalse();
});
