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
        Schema::table('merchants', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable()->after('is_blocked');
            $table->text('blocked_reason')->nullable()->after('blocked_at');
            $table->foreignId('unblocked_by_employee_id')->nullable()->after('blocked_reason')->constrained('employees')->nullOnDelete();

            $table->index(['province_id', 'district_id', 'is_blocked', 'deleted_at'], 'idx_merchant_geo_status');
        });

        Schema::table('merchant_login_logs', function (Blueprint $table) {
            $table->string('failure_reason')->nullable()->after('is_success');

            $table->index(['merchant_id', 'latitude'], 'idx_log_coordinates');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('merchant_login_logs', function (Blueprint $table) {
            $table->dropIndex('idx_log_coordinates');
            $table->dropColumn('failure_reason');
        });

        Schema::table('merchants', function (Blueprint $table) {
            $table->dropIndex('idx_merchant_geo_status');
            $table->dropForeign(['unblocked_by_employee_id']);
            $table->dropColumn(['blocked_at', 'blocked_reason', 'unblocked_by_employee_id']);
        });
    }
};
