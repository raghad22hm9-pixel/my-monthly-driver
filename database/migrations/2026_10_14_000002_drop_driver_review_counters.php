<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('drivers', fn (Blueprint $table) => $table->dropColumn(['rating', 'reviews_count']));
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->decimal('rating', 2, 1)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
        });
    }
};
