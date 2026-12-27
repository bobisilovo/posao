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
        Schema::create('work_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('approval_status', 32)->default('pending');
            $table->string('activity_status', 32)->default('working');
            $table->timestamp('arrived_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('activity_changed_at')->nullable();
            $table->boolean('arrived_alone')->default(false);
            $table->string('arrived_with')->nullable();
            $table->decimal('detected_latitude', 10, 7)->nullable();
            $table->decimal('detected_longitude', 10, 7)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->float('location_accuracy')->nullable();
            $table->smallInteger('street_offset')->default(0);
            $table->smallInteger('number_offset')->default(0);
            $table->boolean('location_adjusted')->default(false);
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['institution_id', 'approval_status']);
            $table->index(['user_id', 'arrived_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_sessions');
    }
};
