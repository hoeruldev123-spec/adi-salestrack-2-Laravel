<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forecast_runs', function (Blueprint $table) {
            if (! Schema::hasColumn('forecast_runs', 'use_trend')) {
                // true = Monte Carlo historis dengan penyesuaian tren pertumbuhan.
                $table->boolean('use_trend')->default(false)->after('forecast_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('forecast_runs', function (Blueprint $table) {
            if (Schema::hasColumn('forecast_runs', 'use_trend')) {
                $table->dropColumn('use_trend');
            }
        });
    }
};
