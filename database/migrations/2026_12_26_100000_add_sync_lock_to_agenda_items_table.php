<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda_items', function (Blueprint $table) {
            $table->boolean('sync_locked')->default(false);
            // Start date in the feed, filled only when start_date was changed afterwards
            $table->dateTime('feed_start_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agenda_items', function (Blueprint $table) {
            $table->dropColumn(['sync_locked', 'feed_start_date']);
        });
    }
};
