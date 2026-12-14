<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->unsignedTinyInteger('vehicle_seats')->default(5)->after('vehicle_color_ar');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('review_status', ['under_review', 'accepted', 'rejected'])->nullable()->after('status');
            $table->text('rejection_reason')->nullable()->after('receipt_path');
        });

        Schema::create('driver_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['driver_id', 'day_of_week']);
        });

        Schema::create('driver_unavailability_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->date('unavailable_date');
            $table->text('reason')->nullable();
            $table->enum('status', ['searching', 'backup_found', 'resolved'])->default('searching');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_unavailability_reports');
        Schema::dropIfExists('driver_availabilities');
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['review_status', 'rejection_reason']));
        Schema::table('drivers', fn (Blueprint $table) => $table->dropColumn('vehicle_seats'));
    }
};
