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
        Schema::table('work_sessions', function (Blueprint $table) {
            $table->string('detected_address')->nullable()->after('detected_longitude');
            $table->string('selected_address')->nullable()->after('manual_house_number');
            $table->decimal('selected_latitude', 10, 7)->nullable()->after('selected_address');
            $table->decimal('selected_longitude', 10, 7)->nullable()->after('selected_latitude');
            $table->float('distance_meters')->nullable()->after('location_adjusted');
            $table->float('selected_distance_meters')->nullable()->after('distance_meters');
            $table->unsignedSmallInteger('workplace_radius_meters')->nullable()->after('selected_distance_meters');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'detected_address',
                'selected_address',
                'selected_latitude',
                'selected_longitude',
                'distance_meters',
                'selected_distance_meters',
                'workplace_radius_meters',
            ]);
        });
    }
};
