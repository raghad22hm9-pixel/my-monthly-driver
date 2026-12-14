<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('driver_unavailability_reports', function (Blueprint $table) {
            $table->string('status', 30)->default('searching')->change();
            $table->json('trip_snapshot')->nullable();
            $table->json('offer_history')->nullable();
            $table->timestamp('offer_expires_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->decimal('credit_amount', 12, 2)->nullable();
            $table->string('credit_status', 30)->nullable();
            $table->text('credit_note')->nullable();
            $table->timestamp('credit_settled_at')->nullable();
            $table->unique(['subscription_id', 'unavailable_date'], 'emergency_subscription_day_unique');
            $table->index(['backup_driver_id', 'unavailable_date', 'status'], 'emergency_backup_day_index');
        });
        Schema::table('notifications', fn (Blueprint $table) => $table->json('translations')->nullable());
    }

    public function down(): void
    {
        // Keep existing emergency and financial audit data on rollback.
    }
};
