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
            $table->decimal('manual_hours', 5, 2)->nullable()->after('workplace_radius_meters');
            $table->text('manual_hours_note')->nullable()->after('manual_hours');
            $table->foreignId('hours_adjusted_by_id')
                ->nullable()
                ->after('manual_hours_note')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('hours_adjusted_at')->nullable()->after('hours_adjusted_by_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hours_adjusted_by_id');
            $table->dropColumn(['manual_hours', 'manual_hours_note', 'hours_adjusted_at']);
        });
    }
};
