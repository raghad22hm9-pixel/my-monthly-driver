<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->string('service_area')->nullable();
            $table->decimal('monthly_price', 8, 2)->nullable();
            $table->enum('availability', ['morning_afternoon', 'morning', 'afternoon'])->nullable();
            $table->text('service_description')->nullable();
            $table->enum('vehicle_type', ['sedan', 'suv', 'van'])->nullable();
            $table->string('vehicle_model')->nullable();
            $table->unsignedSmallInteger('vehicle_year')->nullable();
            $table->string('plate_number', 30)->nullable()->unique();
            $table->string('vehicle_color', 50)->nullable();
            $table->string('driver_photo_path')->nullable();
            $table->string('vehicle_photo_path')->nullable();
            $table->string('id_document_path')->nullable();
            $table->string('vehicle_registration_path')->nullable();
            $table->string('driving_license_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropUnique(['plate_number']);
            $table->dropColumn([
                'service_area', 'monthly_price', 'availability', 'service_description',
                'vehicle_type', 'vehicle_model', 'vehicle_year', 'plate_number',
                'vehicle_color', 'driver_photo_path', 'vehicle_photo_path',
                'id_document_path', 'vehicle_registration_path', 'driving_license_path',
            ]);
        });
    }
};
