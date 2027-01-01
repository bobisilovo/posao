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
            $table->foreignId('work_site_id')->nullable()->after('institution_id')
                ->constrained('work_sites')->nullOnDelete();
            $table->string('work_site_name')->nullable()->after('work_site_id');
            $table->foreignId('source_work_session_id')->nullable()->after('work_site_name')
                ->constrained('work_sessions')->nullOnDelete();
            $table->foreignId('copied_by_id')->nullable()->after('source_work_session_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_site_id');
            $table->dropColumn('work_site_name');
            $table->dropConstrainedForeignId('source_work_session_id');
            $table->dropConstrainedForeignId('copied_by_id');
        });
    }
};
