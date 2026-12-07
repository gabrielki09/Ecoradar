<?php

use App\Enum\MailHistoryStatus;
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
        Schema::table('mail_histories', function (Blueprint $table) {
            $table->string('table_origem', 120)->nullable()->change();
            $table->unsignedBigInteger('table_origem_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mail_histories', function (Blueprint $table) {
            $table->string('table_origem', 120)->nullable(false)->change();
            $table->unsignedBigInteger('table_origem_id')->nullable(false)->change();
        });
    }
};
