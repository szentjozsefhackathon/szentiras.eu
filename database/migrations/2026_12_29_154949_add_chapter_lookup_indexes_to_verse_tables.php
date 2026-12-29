<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every text page looks up verses by chapter, which scanned the whole table without these.
     */
    public function up(): void
    {
        Schema::table('tdverse', function (Blueprint $table) {
            $table->index(['book_id', 'chapter', 'numv', 'id']);
            $table->index(['trans', 'usx_code', 'chapter', 'numv']);
        });

        Schema::table('greek_verses', function (Blueprint $table) {
            $table->index(['usx_code', 'chapter', 'verse']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('greek_verses', function (Blueprint $table) {
            $table->dropIndex(['usx_code', 'chapter', 'verse']);
        });

        Schema::table('tdverse', function (Blueprint $table) {
            $table->dropIndex(['trans', 'usx_code', 'chapter', 'numv']);
            $table->dropIndex(['book_id', 'chapter', 'numv', 'id']);
        });
    }
};
