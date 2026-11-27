<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rsvp_links', function (Blueprint $table) {
            $table->string('dress_code', 160)
                ->default('Any pastel color except pink')
                ->after('venue_map_url');
            $table->char('dress_code_color', 7)
                ->default('#D9C8F1')
                ->after('dress_code');
        });
    }

    public function down(): void
    {
        Schema::table('rsvp_links', function (Blueprint $table) {
            $table->dropColumn(['dress_code', 'dress_code_color']);
        });
    }
};
