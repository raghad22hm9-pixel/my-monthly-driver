<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach ([
            ['users', 'name', 'name_ar'],
            ['drivers', 'service_area', 'service_area_ar'],
            ['vehicles', 'model', 'model_ar'],
            ['vehicles', 'color', 'color_ar'],
            ['notifications', 'title', 'title_ar'],
            ['notifications', 'body', 'body_ar'],
        ] as [$table, $field, $arabicField]) {
            foreach (DB::table($table)->where(fn ($query) => $query->whereNull($field)->orWhere($field, ''))->whereNotNull($arabicField)->cursor() as $row) {
                DB::table($table)->where('id', $row->id)->update([$field => $row->{$arabicField}]);
            }
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('name_ar'));
        Schema::table('drivers', fn (Blueprint $table) => $table->dropColumn('service_area_ar'));
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn(['model_ar', 'color_ar']));
        Schema::table('notifications', fn (Blueprint $table) => $table->dropColumn(['title_ar', 'body_ar']));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('name_ar')->nullable()->after('name'));
        Schema::table('drivers', fn (Blueprint $table) => $table->string('service_area_ar')->nullable()->after('service_area'));
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('model_ar')->nullable()->after('model');
            $table->string('color_ar', 50)->nullable()->after('color');
        });
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('title_ar')->nullable()->after('title');
            $table->text('body_ar')->nullable()->after('body');
        });
    }
};
