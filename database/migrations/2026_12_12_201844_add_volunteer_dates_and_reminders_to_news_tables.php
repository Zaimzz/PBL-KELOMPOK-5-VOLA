<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('news_articles', function (Blueprint $table) {
            $table->date('open_volunteer_date')->nullable()->index();
            $table->string('cover_path')->nullable();
        });

        DB::table('news_articles')->update(['open_volunteer_date' => DB::raw('activity_date')]);

        Schema::table('news_interests', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news_interests', function (Blueprint $table) {
            $table->dropColumn('reminder_sent_at');
        });

        Schema::table('news_articles', function (Blueprint $table) {
            $table->dropIndex(['open_volunteer_date']);
            $table->dropColumn(['open_volunteer_date', 'cover_path']);
        });
    }
};
