<?php

use App\Models\District;
use App\Models\Merchant;
use App\Models\Province;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->merchant = Merchant::factory()->create();
    Sanctum::actingAs($this->merchant, ['*'], 'merchant');
});

it('can fetch merchant profile', function () {
    $response = $this->getJson('/api/v1/profile');

    $response->assertStatus(200)
        ->assertJsonPath('data.phone', $this->merchant->phone);
});

it('can update merchant profile', function () {
    $response = $this->putJson('/api/v1/profile', [
        'name' => 'Updated Name',
        'email' => 'updated@example.com',
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('merchants', [
        'id' => $this->merchant->id,
        'name' => 'Updated Name',
        'email' => 'updated@example.com',
    ]);
});

it('can update merchant address', function () {
    $province = Province::factory()->create();
    $district = District::factory()->create(['province_id' => $province->id]);

    $response = $this->putJson('/api/v1/profile/address', [
        'province_id' => $province->id,
        'district_id' => $district->id,
        'address_details' => '123 Test St',
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('merchants', [
        'id' => $this->merchant->id,
        'province_id' => $province->id,
        'district_id' => $district->id,
        'address_details' => '123 Test St',
    ]);
});

it('cannot update address with district from another province', function () {
    $provinceA = Province::factory()->create();
    $provinceB = Province::factory()->create();

    // District belongs to Province B
    $districtB = District::factory()->create(['province_id' => $provinceB->id]);

    $response = $this->putJson('/api/v1/profile/address', [
        'province_id' => $provinceA->id,
        'district_id' => $districtB->id,
        'address_details' => '123 Test St',
    ]);

    $response->assertStatus(422)
        ->assertJsonStructure(['data' => ['district_id']]);
});
