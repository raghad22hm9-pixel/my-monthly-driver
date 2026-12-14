<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('type', ['sedan', 'suv', 'van'])->nullable();
            $table->string('model')->nullable();
            $table->string('model_ar')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('plate_number', 30)->nullable()->unique();
            $table->string('color', 50)->nullable();
            $table->string('color_ar', 50)->nullable();
            $table->unsignedTinyInteger('seats')->default(5);
            $table->string('photo_path')->nullable();
            $table->string('registration_path')->nullable();
            $table->timestamps();
        });

        foreach (DB::table('drivers')->orderBy('id')->cursor() as $driver) {
            DB::table('vehicles')->insert([
                'driver_id' => $driver->id,
                'type' => $driver->vehicle_type,
                'model' => $driver->vehicle_model,
                'model_ar' => $driver->vehicle_model_ar,
                'year' => $driver->vehicle_year,
                'plate_number' => $driver->plate_number,
                'color' => $driver->vehicle_color,
                'color_ar' => $driver->vehicle_color_ar,
                'seats' => $driver->vehicle_seats,
                'photo_path' => $driver->vehicle_photo_path,
                'registration_path' => $driver->vehicle_registration_path,
                'created_at' => $driver->created_at,
                'updated_at' => $driver->updated_at,
            ]);
        }

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropUnique(['plate_number']);
            $table->dropColumn([
                'vehicle_type', 'vehicle_model', 'vehicle_model_ar', 'vehicle_year',
                'plate_number', 'vehicle_color', 'vehicle_color_ar', 'vehicle_seats',
                'vehicle_photo_path', 'vehicle_registration_path',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->enum('vehicle_type', ['sedan', 'suv', 'van'])->nullable();
            $table->string('vehicle_model')->nullable();
            $table->string('vehicle_model_ar')->nullable();
            $table->unsignedSmallInteger('vehicle_year')->nullable();
            $table->string('plate_number', 30)->nullable()->unique();
            $table->string('vehicle_color', 50)->nullable();
            $table->string('vehicle_color_ar', 50)->nullable();
            $table->unsignedTinyInteger('vehicle_seats')->default(5);
            $table->string('vehicle_photo_path')->nullable();
            $table->string('vehicle_registration_path')->nullable();
        });

        foreach (DB::table('vehicles')->orderBy('id')->cursor() as $vehicle) {
            DB::table('drivers')->where('id', $vehicle->driver_id)->update([
                'vehicle_type' => $vehicle->type,
                'vehicle_model' => $vehicle->model,
                'vehicle_model_ar' => $vehicle->model_ar,
                'vehicle_year' => $vehicle->year,
                'plate_number' => $vehicle->plate_number,
                'vehicle_color' => $vehicle->color,
                'vehicle_color_ar' => $vehicle->color_ar,
                'vehicle_seats' => $vehicle->seats,
                'vehicle_photo_path' => $vehicle->photo_path,
                'vehicle_registration_path' => $vehicle->registration_path,
            ]);
        }
        Schema::dropIfExists('vehicles');
    }
};
