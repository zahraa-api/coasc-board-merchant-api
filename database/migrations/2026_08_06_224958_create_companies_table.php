<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('company_name');
            $table->string('importer_code', 50)->index();
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->boolean('is_verified')->default(false)->index();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_archived')->default(false)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['merchant_id', 'is_archived', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
