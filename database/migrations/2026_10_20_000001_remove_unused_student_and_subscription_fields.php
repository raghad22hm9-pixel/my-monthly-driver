<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve existing values outside the web root before removing columns.
        $backup = [];
        foreach (['students' => 'college', 'subscriptions' => 'rejection_reason'] as $table => $column) {
            if (Schema::hasColumn($table, $column)) {
                $backup[$table] = DB::table($table)->select('id', $column)->get()->all();
            }
        }
        if ($backup !== []) {
            $directory = storage_path('app/private/schema-backups');
            File::ensureDirectoryExists($directory);
            $database = preg_replace('/[^A-Za-z0-9_-]/', '_', DB::connection()->getDatabaseName());
            $path = $directory.'/'.$database.'-removed-fields-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.json';
            $contents = json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (File::put($path, $contents) === false) {
                throw new RuntimeException('Could not back up removed fields. Schema was not changed.');
            }
        }
        foreach (['students' => 'college', 'subscriptions' => 'rejection_reason'] as $table => $column) {
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($column));
            }
        }
    }

    public function down(): void
    {
        // Historical values remain in the private backup; rollback recreates empty columns.
        Schema::table('students', fn (Blueprint $table) => $table->string('college')->nullable());
        Schema::table('subscriptions', fn (Blueprint $table) => $table->string('rejection_reason', 500)->nullable());
    }
};
