<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('registrations', 'age')) {
                $table->string('age', 30)->nullable()->after('birth_date');
            }
            if (!Schema::hasColumn('registrations', 'height')) {
                $table->string('height', 30)->nullable()->after('age');
            }
            if (!Schema::hasColumn('registrations', 'competition_type')) {
                $table->string('competition_type', 40)->default('PEMASALAN')->index()->after('class_name');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table) {
            foreach (['age', 'height', 'competition_type'] as $col) {
                if (Schema::hasColumn('registrations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
