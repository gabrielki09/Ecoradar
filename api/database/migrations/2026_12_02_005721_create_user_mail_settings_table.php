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
        Schema::create('user_mail_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('email')->index('idx_email_user_mail_settings');
            $table->unique(['user_id', 'email'], 'un_user_id_email_user_mail_settings');
            $table->string('app_password')->nullable();
            $table->string('smpt', 120)->nullable();
            $table->string('port', 14)->nullable();
            $table->boolean('auto_tls')->default(true)->nullable();
            $table->boolean('enable_ssl')->default(false)->nullable();
            $table->text('custom_content')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_mail_settings');
    }
};
