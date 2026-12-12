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
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('demo_key')->nullable()->unique();
            $table->string('title', 180);
            $table->string('summary', 400);
            $table->text('body');
            $table->date('activity_date')->index();
            $table->text('cover_url')->nullable();
            $table->timestamp('published_at')->index();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('news_rotation_settings', function (Blueprint $table) {
            $table->id();
            $table->date('simulated_date')->nullable();
            $table->unsignedInteger('cycle')->default(1);
        });
        DB::table('news_rotation_settings')->insert(['id' => 1, 'cycle' => 1]);
        Schema::create('news_editions', function (Blueprint $table) {
            $table->id();
            $table->date('display_date')->unique();
        });
        Schema::create('news_edition_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('news_article_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('cycle');
            $table->unsignedSmallInteger('position');
            $table->unique(['news_edition_id', 'news_article_id']);
            $table->unique(['news_edition_id', 'position']);
            $table->unique(['cycle', 'news_article_id']);
        });
        Schema::create('news_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at');
            $table->unique(['news_article_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_interests');
        Schema::dropIfExists('news_edition_items');
        Schema::dropIfExists('news_editions');
        Schema::dropIfExists('news_rotation_settings');
        Schema::dropIfExists('news_articles');
    }
};
