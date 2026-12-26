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
            if (!Schema::hasColumn('registrations', 'birth_date')) {
                $table->string('birth_date', 30)->nullable()->after('weight');
            }
            if (!Schema::hasColumn('registrations', 'fee_amount')) {
                $table->unsignedInteger('fee_amount')->default(0)->after('payment_proof');
            }
            if (!Schema::hasColumn('registrations', 'paid_amount')) {
                $table->unsignedInteger('paid_amount')->default(0)->after('fee_amount');
            }
            if (!Schema::hasColumn('registrations', 'payment_status')) {
                $table->string('payment_status', 30)->default('Belum Bayar')->index()->after('paid_amount');
            }
            if (!Schema::hasColumn('registrations', 'payment_note')) {
                $table->string('payment_note', 255)->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('registrations', 'documents_json')) {
                $table->text('documents_json')->nullable()->after('payment_note');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table) {
            foreach (['birth_date', 'fee_amount', 'paid_amount', 'payment_status', 'payment_note', 'documents_json'] as $col) {
                if (Schema::hasColumn('registrations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
