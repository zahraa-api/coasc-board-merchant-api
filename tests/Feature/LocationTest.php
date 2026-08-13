<?php

use App\Models\District;
use App\Models\Province;

it('returns active provinces', function () {
    $province = Province::factory()->create(['name_en' => 'Test', 'is_active' => true]);

    $response = $this->getJson('/api/v1/locations/provinces');

    $response->assertStatus(200)
        ->assertJsonPath('data.0.name_en', 'Test');
});

it('returns active districts for a province', function () {
    $province = Province::factory()->create(['is_active' => true]);
    $district = District::factory()->create(['province_id' => $province->id, 'name_en' => 'Test Dist', 'is_active' => true]);

    $response = $this->getJson('/api/v1/locations/districts?province_id='.$province->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.0.name_en', 'Test Dist');
});

it('validates missing province id for districts', function () {
    $response = $this->getJson('/api/v1/locations/districts');

    $response->assertStatus(422);
});
