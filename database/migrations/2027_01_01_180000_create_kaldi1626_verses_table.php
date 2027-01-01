<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kaldi1626_verses', function (Blueprint $table) {
            $table->id();
            $table->string('usx_code', 3);
            $table->unsignedInteger('chapter');
            $table->unsignedInteger('verse');
            $table->text('original');
            $table->text('normalized');
            $table->timestamps();
            $table->unique(['usx_code', 'chapter', 'verse']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kaldi1626_verses');
    }
};
