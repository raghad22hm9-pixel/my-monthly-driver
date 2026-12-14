<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name_ar')->nullable()->after('name');
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->string('service_area_ar')->nullable()->after('service_area');
            $table->string('vehicle_model_ar')->nullable()->after('vehicle_model');
            $table->string('vehicle_color_ar', 50)->nullable()->after('vehicle_color');
            $table->string('photo_url')->nullable()->after('driver_photo_path');
            $table->decimal('rating', 2, 1)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->decimal('ai_recommended_price', 8, 2)->nullable();
            $table->boolean('is_available')->default(true);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('pickup_location');
            $table->string('dropoff_location');
            $table->decimal('distance_km', 6, 2);
            $table->decimal('monthly_price', 8, 2);
            $table->enum('status', ['pending', 'accepted', 'active', 'completed', 'cancelled', 'rejected'])->default('pending');
            $table->enum('payment_method', ['cash', 'bank_transfer']);
            $table->timestamps();
        });

        Schema::create('subscription_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('pickup_time');
            $table->time('return_time');
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
            $table->unique(['subscription_id', 'day_of_week']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 8, 2);
            $table->enum('method', ['cash', 'bank_transfer']);
            $table->enum('status', ['pending', 'paid', 'unpaid'])->default('pending');
            $table->string('reference')->nullable();
            $table->string('receipt_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('title_ar');
            $table->text('body');
            $table->text('body_ar');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscription_schedules');
        Schema::dropIfExists('subscriptions');
        Schema::table('drivers', fn (Blueprint $table) => $table->dropColumn(['service_area_ar','vehicle_model_ar','vehicle_color_ar','photo_url','rating','reviews_count','ai_recommended_price','is_available']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('name_ar'));
    }
};
