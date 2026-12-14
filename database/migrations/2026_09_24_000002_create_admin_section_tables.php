<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->text('verification_note')->nullable();
            $table->timestamp('verified_at')->nullable();
        });
        Schema::table('subscriptions', fn (Blueprint $table) => $table->timestamp('responded_at')->nullable());
        Schema::table('driver_unavailability_reports', function (Blueprint $table) {
            $table->foreignId('backup_driver_id')->nullable()->constrained('drivers')->nullOnDelete();
        });
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->text('issue');
            $table->enum('status', ['pending', 'under_review', 'resolved'])->default('pending');
            $table->text('admin_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('responded_at'));
        Schema::table('driver_unavailability_reports', fn (Blueprint $table) => $table->dropConstrainedForeignId('backup_driver_id'));
        Schema::table('drivers', fn (Blueprint $table) => $table->dropColumn(['verification_note', 'verified_at']));
    }
};
