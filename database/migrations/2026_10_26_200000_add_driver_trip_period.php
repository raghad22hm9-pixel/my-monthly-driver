<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('drivers',function(Blueprint $table){
            $table->date('trip_start_date')->nullable();
            $table->date('trip_end_date')->nullable();
        });
    }
    public function down(): void {
        Schema::table('drivers',fn(Blueprint $table)=>$table->dropColumn(['trip_start_date','trip_end_date']));
    }
};
