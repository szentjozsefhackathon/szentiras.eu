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
        Schema::create('chapter_pictures', function (Blueprint $table) {
            $table->id();
            $table->string('usx_code', 3);
            $table->unsignedSmallInteger('chapter');
            $table->foreignId('picture_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['usx_code', 'chapter']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chapter_pictures');
    }
};
