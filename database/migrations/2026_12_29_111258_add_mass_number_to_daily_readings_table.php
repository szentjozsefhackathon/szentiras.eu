<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A feast can have several masses on one day, each with its own readings.
     */
    public function up(): void
    {
        Schema::table('daily_readings', function (Blueprint $table) {
            $table->unsignedSmallInteger('mass_number')->default(0);
            $table->dropUnique(['date']);
            $table->unique(['date', 'mass_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('daily_readings')->where('mass_number', '>', 0)->delete();

        Schema::table('daily_readings', function (Blueprint $table) {
            $table->dropUnique(['date', 'mass_number']);
            $table->dropColumn('mass_number');
            $table->unique('date');
        });
    }
};
