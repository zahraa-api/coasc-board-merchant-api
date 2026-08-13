<?php

use Illuminate\Contracts\Auth\Factory;

it('returns the standard success envelope', function () {
    $this->getJson('/api/ping')
        ->assertSuccessful()
        ->assertExactJson([
            'status' => true,
            'code' => 200,
            'msg' => 'API is operational.',
            'data' => [],
        ]);
});

it('returns validation errors in the standard envelope', function () {
    $this->getJson('/api/v1/locations/districts')
        ->assertUnprocessable()
        ->assertJsonPath('status', false)
        ->assertJsonPath('code', 422)
        ->assertJsonPath('msg', 'Validation failed.')
        ->assertJsonStructure(['data' => ['province_id']]);
});

it('returns authentication errors in the standard envelope', function () {
    $this->app->make(Factory::class)->forgetGuards();

    $this->getJson('/api/v1/profile', ['Authorization' => 'Bearer invalid-token'])
        ->assertUnauthorized()
        ->assertExactJson([
            'status' => false,
            'code' => 401,
            'msg' => 'Unauthenticated.',
            'data' => null,
        ]);
});

it('returns not found errors in the standard envelope', function () {
    $this->getJson('/api/v1/unknown-endpoint')
        ->assertNotFound()
        ->assertJsonPath('status', false)
        ->assertJsonPath('code', 404)
        ->assertJsonPath('data', null);
});
