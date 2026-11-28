<?php

use App\Enums\PaymentStatus;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Tests\TestCase;

uses(TestCase::class);

function reportTokenFor(Organization $organization, bool $withRole = true): string
{
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();

    if ($withRole) {
        $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());
    }

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return $issued->plainTextToken;
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function reportingFixture(Organization $organization): array
{
    $property = Property::factory()->for($organization)->create(['name' => 'Block, "A"']);
    $unit = Unit::factory()->for($property)->create();
    $lease = Lease::factory()->for($unit)->create();

    Payment::factory()->for($lease)->for($organization, 'organization')->create([
        'status' => PaymentStatus::SUCCEEDED,
        'amount' => '100.00',
        'created_at' => '2026-11-10 10:00:00',
    ]);
    Payment::factory()->for($lease)->for($organization, 'organization')->create([
        'status' => PaymentStatus::FAILED,
        'amount' => '999.00',
        'created_at' => '2026-11-11 10:00:00',
    ]);
    Expense::factory()->for($property)->for($organization, 'organization')->create([
        'amount' => '40.00',
        'spent_at' => '2026-11-12',
    ]);

    return [$property, $lease];
}

it('reconciles income, property income and income versus expense', function () {
    $organization = Organization::factory()->create();
    [$property] = reportingFixture($organization);

    $this->withToken(reportTokenFor($organization));

    $this->getJson('/api/v1/reports/monthly-income')
        ->assertOk()
        ->assertJsonPath('data.rows.0.period', '2026-11')
        ->assertJsonPath('data.rows.0.income', '100.00')
        ->assertJsonPath('data.totals.income', '100.00');

    $this->getJson('/api/v1/reports/property-income')
        ->assertOk()
        ->assertJsonPath('data.rows.0.property_id', (string) $property->id)
        ->assertJsonPath('data.rows.0.income', '100.00');

    $this->getJson('/api/v1/reports/income-vs-expense')
        ->assertOk()
        ->assertJsonPath('data.totals.income', '100.00')
        ->assertJsonPath('data.totals.expense', '40.00')
        ->assertJsonPath('data.totals.net', '60.00');
});

it('returns empty aggregates for a foreign property filter', function () {
    $organization = Organization::factory()->create();
    reportingFixture($organization);
    $foreignProperty = Property::factory()->for(Organization::factory()->create())->create();

    $this->withToken(reportTokenFor($organization))
        ->getJson("/api/v1/reports/monthly-income?property_id={$foreignProperty->id}")
        ->assertOk()
        ->assertJsonCount(0, 'data.rows')
        ->assertJsonPath('data.totals.income', '0.00');
});

it('exports CSV with escaped values and a valid XLSX workbook', function () {
    $organization = Organization::factory()->create();
    reportingFixture($organization);
    $token = reportTokenFor($organization);

    $csv = $this->withToken($token)
        ->get('/api/v1/reports/export?type=property-income&format=csv')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->streamedContent();

    expect($csv)->toContain('"Block, ""A"""');

    $response = $this->withToken($token)
        ->get('/api/v1/reports/export?type=income-vs-expense&format=xlsx')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue()
        ->and($zip->locateName('xl/worksheets/sheet1.xml'))->not->toBeFalse();
    $zip->close();
});

it('requires the export permission for exports and the view permission for reports', function () {
    $organization = Organization::factory()->create();
    $user = User::factory()->create();
    OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    $this->withToken($issued->plainTextToken)
        ->getJson('/api/v1/reports/monthly-income')->assertForbidden();
    $this->withToken($issued->plainTextToken)
        ->get('/api/v1/reports/export?type=monthly-income&format=csv')->assertForbidden();
});
