<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('famous_passages', function (Blueprint $table) {
            $table->boolean('is_famous')->default(true);
            $table->boolean('is_illustrated')->default(false);
            $table->string('occasion')->nullable();
        });

        Schema::create('pictures', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->uuid('uuid')->unique();
            $table->string('title');
            $table->string('creator')->nullable();
            $table->string('date', 100)->nullable();
            $table->string('holder')->nullable();
            $table->string('alt', 500);
            $table->string('license', 100);
            $table->string('license_url', 500)->nullable();
            $table->string('attribution')->nullable();
            $table->string('source_url', 1000)->nullable();
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedTinyInteger('focus_x')->default(50);
            $table->unsignedTinyInteger('focus_y')->default(50);
            $table->timestamps();
        });

        Schema::create('passage_scenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('famous_passage_id')->constrained()->cascadeOnDelete();
            $table->foreignId('picture_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('placement', 20);
            $table->string('text_side', 20);
            $table->string('heading')->nullable();
            $table->text('body')->nullable();
            $table->string('reference', 100)->nullable();
            $table->text('excerpt')->nullable();
            $table->timestamps();
        });

        Schema::create('passage_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('famous_passage_id')->constrained()->cascadeOnDelete();
            $table->foreignId('picture_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('kind', 20);
            $table->unsignedSmallInteger('chapter')->nullable();
            $table->unsignedSmallInteger('verse')->nullable();
            $table->string('phrase')->nullable();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('source', 500)->nullable();
            $table->string('reference', 100)->nullable();
            $table->text('excerpt')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('passage_notes');
        Schema::dropIfExists('passage_scenes');
        Schema::dropIfExists('pictures');
        Schema::table('famous_passages', function (Blueprint $table) {
            $table->dropColumn(['is_famous', 'is_illustrated', 'occasion']);
        });
    }
};
