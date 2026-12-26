<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('athlete_profiles')) {
            Schema::create('athlete_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('nik', 32)->unique();
                $table->string('name', 140);
                $table->string('birth_date', 30)->nullable();
                $table->string('gender', 20)->default('Putra');
                $table->string('school', 140)->nullable();
                $table->string('default_contingent', 140)->nullable()->index();
                $table->text('permanent_docs')->nullable();
                $table->unsignedBigInteger('created_by_user_id')->nullable()->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('registrations')) {
            Schema::table('registrations', function (Blueprint $table) {
                if (!Schema::hasColumn('registrations', 'nik')) {
                    $table->string('nik', 32)->nullable()->index()->after('user_id');
                }
                if (!Schema::hasColumn('registrations', 'athlete_profile_id')) {
                    $table->unsignedBigInteger('athlete_profile_id')->nullable()->index()->after('nik');
                }
                if (!Schema::hasColumn('registrations', 'custom_fields_json')) {
                    $table->text('custom_fields_json')->nullable()->after('documents_json');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('registrations')) {
            Schema::table('registrations', function (Blueprint $table) {
                foreach (['nik', 'athlete_profile_id', 'custom_fields_json'] as $col) {
                    if (Schema::hasColumn('registrations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        Schema::dropIfExists('athlete_profiles');
    }
};
