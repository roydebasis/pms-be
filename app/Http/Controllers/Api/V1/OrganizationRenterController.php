<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrganizationRenterRequest;
use App\Http\Requests\Api\V1\UpdateOrganizationRenterRequest;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Shared\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class OrganizationRenterController extends Controller
{
    public function index(Organization $organization): JsonResponse
    {
        $this->assertOrganization($organization);
        $this->authorize('viewAny', [OrganizationRenter::class, $organization]);

        $renters = OrganizationRenter::where('organization_id', $organization->id)
            ->with('tenant:id,name,email')
            ->orderByDesc('id')
            ->paginate(20);

        return ApiResponse::paginated($renters);
    }

    public function store(StoreOrganizationRenterRequest $request, Organization $organization): JsonResponse
    {
        $this->assertOrganization($organization);
        $this->authorize('create', [OrganizationRenter::class, $organization]);

        $data = $request->validated();

        try {
            $renter = OrganizationRenter::create([
                'organization_id' => $organization->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'emergency_contact' => $data['emergency_contact'] ?? null,
            ]);
        } catch (QueryException $exception) {
            if ($this->isDuplicateEmail($exception)) {
                throw ValidationException::withMessages([
                    'email' => 'A renter with this email already exists in this organization.',
                ]);
            }

            throw $exception;
        }

        return ApiResponse::success($renter, 'Renter profile created.', 201);
    }

    public function show(Organization $organization, OrganizationRenter $renter): JsonResponse
    {
        $this->authorize('view', $renter);
        $this->assertWithinOrganization($organization, $renter);

        return ApiResponse::success($renter->load('tenant:id,name,email'));
    }

    public function update(
        UpdateOrganizationRenterRequest $request,
        Organization $organization,
        OrganizationRenter $renter,
    ): JsonResponse {
        $this->authorize('update', $renter);
        $this->assertWithinOrganization($organization, $renter);

        try {
            $renter->update($request->validated());
        } catch (QueryException $exception) {
            if ($this->isDuplicateEmail($exception)) {
                throw ValidationException::withMessages([
                    'email' => 'A renter with this email already exists in this organization.',
                ]);
            }

            throw $exception;
        }

        return ApiResponse::success($renter->fresh(), 'Renter profile updated.');
    }

    public function destroy(Organization $organization, OrganizationRenter $renter): JsonResponse
    {
        $this->authorize('delete', $renter);
        $this->assertWithinOrganization($organization, $renter);

        $renter->delete();

        return ApiResponse::success([], 'Renter profile deleted.');
    }

    private function assertOrganization(Organization $organization): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->memberships()->active()
            ->where('organization_id', $organization->id)->exists(), 404);
    }

    private function assertWithinOrganization(Organization $organization, OrganizationRenter $renter): void
    {
        abort_unless($renter->organization_id === $organization->id, 404);
    }

    private function isDuplicateEmail(QueryException $exception): bool
    {
        $message = (string) $exception->getMessage();

        return str_contains($message, 'organization_renters.organization_id, organization_renters.email_normalized')
            || str_contains($message, 'organization_renters_organization_id_email_normalized_unique')
            || str_contains($message, 'Duplicate entry');
    }
}
