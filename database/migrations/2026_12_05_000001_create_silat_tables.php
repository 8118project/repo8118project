<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('organizer');
            $table->string('level')->default('Nasional');
            $table->string('status')->default('open'); // open, live, finished
            $table->string('status_label');
            $table->string('date_display');
            $table->string('reg_deadline');
            $table->string('reg_deadline_display');
            $table->string('tm_date');
            $table->string('venue');
            $table->string('city');
            $table->integer('athletes_count')->default(0);
            $table->integer('contingents_count')->default(0);
            $table->integer('arenas')->default(4);
            $table->string('rules');
            $table->integer('fee_tanding')->default(250000);
            $table->integer('fee_seni')->default(275000);
            $table->integer('fee_kontingen')->default(300000);
            $table->string('bank_name');
            $table->string('bank_acc');
            $table->string('bank_holder');
            $table->string('poster_accent');
            $table->text('excerpt');
            $table->text('description');
            $table->json('documents')->nullable();
            $table->json('requirements')->nullable();
            $table->timestamps();
        });

        Schema::create('athletes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contingent');
            $table->string('school')->nullable();
            $table->string('category')->default('tanding'); // tanding, seni
            $table->integer('gold')->default(0);
            $table->integer('silver')->default(0);
            $table->integer('bronze')->default(0);
            $table->integer('events_count')->default(0);
            $table->integer('points')->default(0);
            $table->json('history')->nullable();
            $table->timestamps();
        });

        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category');
            $table->string('date_label');
            $table->string('read_time')->default('3 menit membaca');
            $table->string('author')->default('Tim 818project');
            $table->string('accent');
            $table->text('excerpt');
            $table->json('content');
            $table->timestamps();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('qr_code')->unique();
            $table->string('name');
            $table->string('contingent');
            $table->string('event_name');
            $table->string('category')->default('Tanding');
            $table->string('class_name');
            $table->string('status')->default('Terverifikasi');
            $table->timestamps();
        });

        Schema::create('live_matches', function (Blueprint $table) {
            $table->id();
            $table->string('event_slug')->index()->default('piala-panglima-nusantara-cup-2026');
            $table->string('match_key')->unique();
            $table->string('arena'); // Arena A, Arena B, Arena C, Arena D
            $table->string('match_number'); // 024, 019, etc.
            $table->string('category')->default('Tanding'); // Tanding, Seni
            $table->string('class_name');
            $table->string('stage')->default('Final');
            $table->integer('round')->default(1);
            $table->string('status')->default('scheduled'); // live, next, scheduled, finished
            $table->string('blue_name');
            $table->string('blue_contingent');
            $table->string('blue_score')->default('0');
            $table->string('red_name');
            $table->string('red_contingent');
            $table->string('red_score')->default('0');
            $table->string('timer_display')->default('02:00');
            $table->string('winner_corner')->nullable(); // blue, red, null
            $table->string('source_app')->default('tanding_2027_1');
            $table->timestamps();
        });

        Schema::create('var_logs', function (Blueprint $table) {
            $table->id();
            $table->string('logged_time');
            $table->string('arena');
            $table->string('cam');
            $table->string('incident');
            $table->string('decision');
            $table->string('status')->default('valid'); // valid, invalid, penalty
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('whatsapp');
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('var_logs');
        Schema::dropIfExists('live_matches');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('news_articles');
        Schema::dropIfExists('athletes');
        Schema::dropIfExists('events');
    }
};
