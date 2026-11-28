<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_opening_hours', function (Blueprint $table) {
            $table->dropUnique('un_company_opening_hours_opening_day');
        });

        Schema::table('collector_profile_opening_hours', function (Blueprint $table) {
            $table->dropUnique('un_collector_profile_opening_hours_opening_day');
        });
    }

    public function down(): void
    {
        Schema::table('company_opening_hours', function (Blueprint $table) {
            $table->dropUnique('un_company_opening_hours_opening_day');
        });

        Schema::table('collector_profile_opening_hours', function (Blueprint $table) {
            $table->dropUnique('un_collector_profile_opening_hours_opening_day');
        });
    }
};
