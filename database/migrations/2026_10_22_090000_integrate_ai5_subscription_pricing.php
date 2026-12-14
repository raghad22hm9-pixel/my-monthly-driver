<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('vehicles','pricing_profile_id')) Schema::table('vehicles',function(Blueprint $table){
            $table->string('pricing_profile_id',50)->nullable();
            $table->string('type',20)->nullable()->change();
        });
        if (!Schema::hasColumn('subscriptions','pricing_snapshot')) Schema::table('subscriptions',function(Blueprint $table){
            $table->json('pricing_snapshot')->nullable();
            $table->string('pricing_service_key',64)->nullable()->index();
            $table->timestamp('priced_at')->nullable();
            $table->decimal('period_amount',12,2)->nullable();
        });
        // Historical subscription prices and payment rows are deliberately untouched.
        foreach (['monthly_price','ai_recommended_price'] as $column) {
            if (Schema::hasColumn('drivers',$column)) Schema::table('drivers',fn(Blueprint $table)=>$table->dropColumn($column));
        }
    }
    public function down(): void
    {
        // Additive rollback retains AI audit/contract data. Restore old driver values only from backup.
        foreach (['monthly_price','ai_recommended_price'] as $column) {
            if (!Schema::hasColumn('drivers',$column)) Schema::table('drivers',fn(Blueprint $table)=>$table->decimal($column,10,2)->nullable());
        }
    }
};
