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
        Schema::create('margin_notes', function (Blueprint $table) {
            $table->id();
            $table->string('usx_code', 3);
            $table->unsignedSmallInteger('chapter');
            $table->unsignedSmallInteger('verse');
            $table->string('phrase');
            $table->string('side', 10);
            $table->unsignedTinyInteger('priority');
            $table->unsignedSmallInteger('position');
            $table->string('title');
            $table->string('caption')->nullable();
            $table->text('body')->nullable();
            $table->string('source', 500)->nullable();
            $table->string('reference', 100)->nullable();
            $table->unsignedSmallInteger('catechism')->nullable();
            $table->text('excerpt')->nullable();
            $table->foreignId('picture_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['usx_code', 'chapter']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('margin_notes');
    }
};
