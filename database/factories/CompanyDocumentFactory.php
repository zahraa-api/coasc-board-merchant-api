<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompanyDocument;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CompanyDocument>
 */
class CompanyDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => Str::uuid7(),
            'company_id' => Company::factory(),
            'document_type' => 'import_license',
            'file_path' => 'documents/companies/'.fake()->uuid().'.pdf',
        ];
    }
}
