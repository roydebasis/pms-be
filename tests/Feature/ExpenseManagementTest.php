<?php

use App\Models\Expense;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

function expenseTokenFor(Organization $organization): array
{
    $user = User::factory()->create();
    $membership = OrganizationMembership::factory()->for($user)->for($organization, 'organization')->create();
    $user->assignRole(Role::where('organization_id', $organization->id)->where('name', 'org_admin')->firstOrFail());

    $issued = $user->createToken('test');
    $issued->accessToken->active_organization_id = $organization->id;
    $issued->accessToken->save();

    return [$issued->plainTextToken, $membership];
}

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('manages expenses within the active organization and validates input', function () {
    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    [$token] = expenseTokenFor($organization);
    $this->withToken($token);

    $created = $this->postJson('/api/v1/expenses', [
        'property_id' => $property->id,
        'category' => 'utilities',
        'amount' => '1250.50',
        'spent_at' => now()->toDateString(),
        'vendor' => 'Utility Co',
    ])->assertCreated()->assertJsonPath('data.category', 'utilities');

    $id = $created->json('data.id');
    $this->getJson('/api/v1/expenses')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/expenses/{$id}")->assertOk()->assertJsonPath('data.vendor', 'Utility Co');
    $this->putJson("/api/v1/expenses/{$id}", ['amount' => '99.00'])->assertOk()
        ->assertJsonPath('data.amount', '99.00');
    $this->deleteJson("/api/v1/expenses/{$id}")->assertOk();

    expect(Expense::count())->toBe(0);

    $this->postJson('/api/v1/expenses', [
        'property_id' => $property->id,
        'category' => 'invalid',
        'amount' => -1,
        'spent_at' => 'not-a-date',
    ])->assertUnprocessable()->assertJsonValidationErrors(['category', 'amount', 'spent_at']);

    $foreignProperty = Property::factory()->for(Organization::factory()->create())->create();
    $this->postJson('/api/v1/expenses', [
        'property_id' => $foreignProperty->id,
        'category' => 'other',
        'amount' => '10.00',
        'spent_at' => now()->toDateString(),
    ])->assertNotFound();
});

it('returns 404 for another organization\'s expenses', function () {
    $owned = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $foreignProperty = Property::factory()->for($foreign)->create();
    $expense = Expense::factory()->for($foreignProperty)->for($foreign, 'organization')->create();

    [$token] = expenseTokenFor($owned);
    $this->withToken($token);

    $this->getJson("/api/v1/expenses/{$expense->id}")->assertNotFound();
    $this->putJson("/api/v1/expenses/{$expense->id}", ['amount' => '1.00'])->assertNotFound();
    $this->deleteJson("/api/v1/expenses/{$expense->id}")->assertNotFound();
    $this->postJson("/api/v1/expenses/{$expense->id}/receipt", [
        'file' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
    ])->assertNotFound();
    $this->getJson('/api/v1/expenses')->assertOk()->assertJsonCount(0, 'data');
});

it('serves a receipt only while the staff member still has access', function () {
    Storage::fake('local');

    $organization = Organization::factory()->create();
    $property = Property::factory()->for($organization)->create();
    $expense = Expense::factory()->for($property)->for($organization, 'organization')->create();
    [$token, $membership] = expenseTokenFor($organization);

    $this->withToken($token)->postJson("/api/v1/expenses/{$expense->id}/receipt", [
        'file' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
    ])->assertCreated();

    $url = $this->withToken($token)->getJson("/api/v1/expenses/{$expense->id}/receipt")
        ->assertOk()->json('data.url');

    $this->get($url)->assertOk();
    $membership->update(['is_active' => false]);
    $this->get($url)->assertNotFound();
});
