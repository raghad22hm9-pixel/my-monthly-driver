<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('driver_unavailability_reports', fn(Blueprint $table)=>$table->uuid('batch_id')->nullable()->index());
        // Null keeps historical, individually processed cases unchanged.
    }
    public function down(): void { /* Keep group and financial audit links. */ }
};
