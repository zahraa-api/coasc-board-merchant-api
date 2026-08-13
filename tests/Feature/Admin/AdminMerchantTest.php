<?php

use App\Models\District;
use App\Models\Employee;
use App\Models\Merchant;
use App\Models\MerchantLoginLog;
use App\Models\Province;
use App\Models\SystemAuditLog;
use Illuminate\Contracts\Auth\Factory;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->admin = Employee::factory()->create(['is_active' => true]);
    Sanctum::actingAs($this->admin, ['*'], 'admin');
});

it('can list merchants with pagination', function () {
    Merchant::factory(20)->create();

    $response = $this->getJson('/api/v1/admin/merchants?per_page=15');

    $response->assertStatus(200)
        ->assertJsonPath('data.pagination.per_page', 15)
        ->assertJsonCount(15, 'data.items');
});

it('can filter merchants by province', function () {
    $provinceA = Province::factory()->create();
    $provinceB = Province::factory()->create();

    Merchant::factory(3)->create(['province_id' => $provinceA->id]);
    Merchant::factory(2)->create(['province_id' => $provinceB->id]);

    $response = $this->getJson('/api/v1/admin/merchants?province_id='.$provinceA->id);

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data.items');
});

it('can filter merchants by district', function () {
    $districtA = District::factory()->create();
    $districtB = District::factory()->create();

    Merchant::factory(4)->create(['district_id' => $districtA->id]);
    Merchant::factory(1)->create(['district_id' => $districtB->id]);

    $response = $this->getJson('/api/v1/admin/merchants?district_id='.$districtA->id);

    $response->assertStatus(200)
        ->assertJsonCount(4, 'data.items');
});

it('can filter merchants by blocked status', function () {
    Merchant::factory(5)->create(['is_blocked' => false]);
    Merchant::factory(3)->blocked()->create();

    $response = $this->getJson('/api/v1/admin/merchants?is_blocked=1');

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data.items');
});

it('can search merchants by name, phone, email', function () {
    Merchant::factory()->create(['name' => 'John Doe', 'phone' => '7701111111', 'email' => 'john@test.com']);
    Merchant::factory()->create(['name' => 'Jane Smith', 'phone' => '7802222222', 'email' => 'jane@test.com']);

    $response = $this->getJson('/api/v1/admin/merchants?search=7701');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.name', 'John Doe');
});

it('caps per_page at 100', function () {
    Merchant::factory(105)->create();

    $response = $this->getJson('/api/v1/admin/merchants?per_page=500');

    $response->assertStatus(200)
        ->assertJsonCount(100, 'data.items');
});

it('can show merchant detail', function () {
    $province = Province::factory()->create();
    $district = District::factory()->create(['province_id' => $province->id]);
    $merchant = Merchant::factory()->create([
        'province_id' => $province->id,
        'district_id' => $district->id,
    ]);

    $response = $this->getJson('/api/v1/admin/merchants/'.$merchant->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $merchant->id)
        ->assertJsonPath('data.province.id', $province->id)
        ->assertJsonPath('data.district.id', $district->id);
});

it('can create a merchant', function () {
    $province = Province::factory()->create();
    $district = District::factory()->create(['province_id' => $province->id]);

    $response = $this->postJson('/api/v1/admin/merchants', [
        'name' => 'Test Company',
        'phone_prefix' => '+964',
        'phone' => '7709876543',
        'email' => 'test@company.com',
        'province_id' => $province->id,
        'district_id' => $district->id,
        'address_details' => 'Test Address',
        'is_active' => true,
    ]);

    $response->assertStatus(201);

    $this->assertDatabaseHas('merchants', [
        'phone' => '7709876543',
        'email' => 'test@company.com',
        'address_details' => 'Test Address',
    ]);
});

it('validates district belongs to province on create', function () {
    $provinceA = Province::factory()->create();
    $provinceB = Province::factory()->create();
    $districtB = District::factory()->create(['province_id' => $provinceB->id]);

    $response = $this->postJson('/api/v1/admin/merchants', [
        'name' => 'Test Company',
        'phone_prefix' => '+964',
        'phone' => '7709876543',
        'province_id' => $provinceA->id,
        'district_id' => $districtB->id, // invalid, belongs to B
    ]);

    $response->assertStatus(422)
        ->assertJsonStructure(['data' => ['district_id']]);
});

it('can update a merchant', function () {
    $merchant = Merchant::factory()->create(['name' => 'Old Name']);

    $response = $this->putJson('/api/v1/admin/merchants/'.$merchant->id, [
        'name' => 'New Name',
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('merchants', [
        'id' => $merchant->id,
        'name' => 'New Name',
    ]);
});

it('can soft-delete a merchant', function () {
    $merchant = Merchant::factory()->create();

    $response = $this->deleteJson('/api/v1/admin/merchants/'.$merchant->id);

    $response->assertStatus(200);
    $this->assertSoftDeleted('merchants', [
        'id' => $merchant->id,
    ]);
});

it('can fetch login locations', function () {
    $merchant = Merchant::factory()->create();

    MerchantLoginLog::create([
        'identifier' => '+9647701111111',
        'merchant_id' => $merchant->id,
        'is_success' => true,
        'latitude' => 33.3128,
        'longitude' => 44.3615,
        'ip_address' => '127.0.0.1',
        'created_at' => now(),
    ]);

    $response = $this->getJson("/api/v1/admin/merchants/{$merchant->id}/login-locations");

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.latitude', 33.3128);
});

it('can unblock a blocked merchant', function () {
    $merchant = Merchant::factory()->blocked()->create();

    $response = $this->postJson("/api/v1/admin/merchants/{$merchant->id}/unblock", [
        'unblock_reason' => 'Verified by phone call',
    ]);

    $response->assertStatus(200);

    $this->assertDatabaseHas('merchants', [
        'id' => $merchant->id,
        'is_blocked' => 0,
        'blocked_at' => null,
        'blocked_reason' => null,
        'unblocked_by_employee_id' => $this->admin->id,
    ]);
});

it('logs audit entries on merchant changes', function () {
    $merchant = Merchant::factory()->create(['name' => 'Audit Test']);

    $this->putJson('/api/v1/admin/merchants/'.$merchant->id, [
        'name' => 'Name Changed',
    ]);

    $this->assertDatabaseHas('system_audit_logs', [
        'auditable_type' => Merchant::class,
        'auditable_id' => $merchant->id,
        'action' => 'updated',
        'employee_id' => $this->admin->id,
    ]);

    $log = SystemAuditLog::where('auditable_id', $merchant->id)->where('action', 'updated')->first();
    expect($log->old_values['name'])->toBe('Audit Test')
        ->and($log->new_values['name'])->toBe('Name Changed');
});

it('rejects unauthenticated admin requests', function () {
    // Reset Sanctum actingAs
    $this->app->make(Factory::class)->forgetGuards();

    $response = $this->getJson('/api/v1/admin/merchants', [
        'Authorization' => 'Bearer invalid-token',
    ]);

    $response->assertStatus(401);
});
