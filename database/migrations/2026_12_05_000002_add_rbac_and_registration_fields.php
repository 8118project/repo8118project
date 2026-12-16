<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('official')->index()->after('password'); // super_admin, event_admin, official
            $table->string('contingent')->nullable()->after('role');
            $table->string('phone')->nullable()->after('contingent');
            $table->string('assigned_event_slug')->nullable()->index()->after('phone');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->index()->after('id');
            $table->string('event_slug')->nullable()->index()->after('event_name');
            $table->string('gender')->default('Putra')->after('category');
            $table->string('jenjang')->default('Remaja')->after('gender');
            $table->string('weight')->nullable()->after('class_name');
            $table->string('school')->nullable()->after('weight');
            $table->string('payment_proof')->nullable()->after('school');
            $table->text('verifier_note')->nullable()->after('status');
            $table->string('verified_by')->nullable()->after('verifier_note');
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'contingent', 'phone', 'assigned_event_slug']);
        });
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['user_id', 'event_slug', 'gender', 'jenjang', 'weight', 'school', 'payment_proof', 'verifier_note', 'verified_by', 'verified_at']);
        });
    }
};
