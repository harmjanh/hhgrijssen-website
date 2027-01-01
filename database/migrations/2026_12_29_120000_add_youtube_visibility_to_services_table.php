<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            // Handmatige keuze; null is automatisch
            $table->string('youtube_visibility')->nullable()->after('youtube_url');
            // Laatst door de site ingestelde zichtbaarheid
            $table->string('youtube_visibility_applied')->nullable()->after('youtube_visibility');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['youtube_visibility', 'youtube_visibility_applied']);
        });
    }
};
