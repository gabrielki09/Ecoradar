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
        Schema::create('collector_profile_opening_hours', function (Blueprint $table) {
            $table->id();

            $table->foreignId('collector_profile_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('opening_day');
            $table->time('scheduled_time_start')->nullable();
            $table->time('scheduled_time_end')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collector_profile_opening_hours');
    }
};
