<?php
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {
    public function up(): void { app(\App\Support\DepartureDeadlineUpgrade::class)->run(); }
    public function down(): void { /* Never restore expired policy or overwrite subsequent driver responses. */ }
};
