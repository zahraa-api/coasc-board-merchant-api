<?php

use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\District;
use App\Models\Merchant;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('local');

    $this->merchant = Merchant::factory()->create();
    Sanctum::actingAs($this->merchant, ['*'], 'merchant');
});

it('lists only active non-archived companies for the authenticated merchant', function () {
    $district = District::factory()->create();

    // Active company (should appear)
    Company::factory()->create([
        'merchant_id' => $this->merchant->id,
        'district_id' => $district->id,
        'is_archived' => false,
    ]);

    // Archived company (should NOT appear)
    Company::factory()->archived()->create([
        'merchant_id' => $this->merchant->id,
        'district_id' => $district->id,
    ]);

    // Another merchant's company (should NOT appear)
    Company::factory()->create([
        'district_id' => $district->id,
    ]);

    $response = $this->getJson('/api/v1/companies');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data');
});

it('includes import license document in company listing', function () {
    $district = District::factory()->create();
    $company = Company::factory()->create([
        'merchant_id' => $this->merchant->id,
        'district_id' => $district->id,
    ]);

    CompanyDocument::factory()->create([
        'company_id' => $company->id,
        'document_type' => 'import_license',
    ]);

    $response = $this->getJson('/api/v1/companies');

    $response->assertStatus(200)
        ->assertJsonPath('data.0.import_license.document_type', 'import_license');
});

it('creates a new company with import license file', function () {
    $district = District::factory()->create();

    $response = $this->postJson('/api/v1/companies', [
        'company_name' => 'شركة القمة للتجارة المحدودة',
        'importer_code' => 'IQ-ASY-998234',
        'district_id' => $district->id,
        'import_license_file' => UploadedFile::fake()->create('license.pdf', 1024, 'application/pdf'),
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.is_verified', false)
        ->assertJsonPath('data.version', 1);

    $this->assertDatabaseHas('companies', [
        'merchant_id' => $this->merchant->id,
        'company_name' => 'شركة القمة للتجارة المحدودة',
        'importer_code' => 'IQ-ASY-998234',
        'is_verified' => false,
        'version' => 1,
        'is_archived' => false,
    ]);

    $this->assertDatabaseCount('company_documents', 1);
    Storage::disk('local')->assertExists(
        CompanyDocument::first()->file_path
    );
});

it('validates required fields on store', function () {
    $response = $this->postJson('/api/v1/companies', []);

    $response->assertStatus(422)
        ->assertJsonPath('status', false)
        ->assertJsonStructure(['data' => ['company_name', 'importer_code', 'district_id', 'import_license_file']]);
});

it('updates an unverified company in-place', function () {
    $district = District::factory()->create();
    $newDistrict = District::factory()->create();

    $company = Company::factory()->create([
        'merchant_id' => $this->merchant->id,
        'district_id' => $district->id,
        'is_verified' => false,
        'company_name' => 'Old Name',
    ]);

    $response = $this->putJson("/api/v1/companies/{$company->id}", [
        'company_name' => 'New Name',
        'district_id' => $newDistrict->id,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.company_name', 'New Name');

    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'company_name' => 'New Name',
        'district_id' => $newDistrict->id,
    ]);

    // No new revision created
    $this->assertDatabaseCount('companies', 1);
});

it('creates a new draft revision when updating a verified company', function () {
    $district = District::factory()->create();

    $company = Company::factory()->verified()->create([
        'merchant_id' => $this->merchant->id,
        'district_id' => $district->id,
        'company_name' => 'Original Name',
        'version' => 1,
    ]);

    CompanyDocument::factory()->create([
        'company_id' => $company->id,
        'document_type' => 'import_license',
    ]);

    $response = $this->putJson("/api/v1/companies/{$company->id}", [
        'company_name' => 'Updated Name',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.company_name', 'Updated Name')
        ->assertJsonPath('data.version', 2)
        ->assertJsonPath('data.is_verified', false);

    // Original company still exists untouched
    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'company_name' => 'Original Name',
        'is_verified' => true,
        'version' => 1,
    ]);

    // New draft revision created
    $newCompany = Company::where('parent_company_id', $company->id)->first();
    expect($newCompany)->not->toBeNull()
        ->and($newCompany->version)->toBe(2)
        ->and($newCompany->is_verified)->toBeFalse()
        ->and($newCompany->company_name)->toBe('Updated Name');

    // Document was copied to the new revision
    $this->assertDatabaseHas('company_documents', [
        'company_id' => $newCompany->id,
        'document_type' => 'import_license',
    ]);
});

it('soft-deletes a company with no attestation requests', function () {
    $district = District::factory()->create();
    $company = Company::factory()->create([
        'merchant_id' => $this->merchant->id,
        'district_id' => $district->id,
    ]);

    $response = $this->deleteJson("/api/v1/companies/{$company->id}");

    $response->assertStatus(200);
    $this->assertSoftDeleted('companies', ['id' => $company->id]);
});

it('prevents deleting another merchant company', function () {
    $district = District::factory()->create();
    $otherCompany = Company::factory()->create([
        'district_id' => $district->id,
    ]);

    $response = $this->deleteJson("/api/v1/companies/{$otherCompany->id}");

    $response->assertStatus(403);
});

it('prevents updating another merchant company', function () {
    $district = District::factory()->create();
    $otherCompany = Company::factory()->create([
        'district_id' => $district->id,
    ]);

    $response = $this->putJson("/api/v1/companies/{$otherCompany->id}", [
        'company_name' => 'Hacked Name',
    ]);

    $response->assertStatus(403);
});

it('logs audit entry when a company is created', function () {
    $district = District::factory()->create();

    $this->postJson('/api/v1/companies', [
        'company_name' => 'Audit Test Company',
        'importer_code' => 'IQ-AUD-111111',
        'district_id' => $district->id,
        'import_license_file' => UploadedFile::fake()->create('license.pdf', 1024, 'application/pdf'),
    ]);

    $company = Company::first();

    $this->assertDatabaseHas('system_audit_logs', [
        'auditable_type' => Company::class,
        'auditable_id' => $company->id,
        'action' => 'created',
    ]);
});

it('shows a single active company details', function () {
    $district = District::factory()->create();
    $company = Company::factory()->create([
        'merchant_id' => $this->merchant->id,
        'district_id' => $district->id,
    ]);

    CompanyDocument::factory()->create([
        'company_id' => $company->id,
        'document_type' => 'import_license',
    ]);

    $response = $this->getJson("/api/v1/companies/{$company->id}");

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $company->id)
        ->assertJsonPath('data.import_license.document_type', 'import_license');
});

it('prevents viewing another merchant company', function () {
    $district = District::factory()->create();
    $otherCompany = Company::factory()->create([
        'district_id' => $district->id,
    ]);

    $response = $this->getJson("/api/v1/companies/{$otherCompany->id}");

    $response->assertStatus(403);
});

it('rejects unauthenticated requests', function () {
    $this->app->make(Factory::class)->forgetGuards();

    $response = $this->getJson('/api/v1/companies', [
        'Authorization' => 'Bearer invalid-token',
    ]);

    $response->assertStatus(401);
});
