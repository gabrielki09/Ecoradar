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
        Schema::create('mail_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('email_to')->nullable();
            $table->string('email_from')->nullable();
            $table->string('table_origem', 120)->nullable();
            $table->unsignedBigInteger('table_origem_id')->nullable();
            $table->text('last_error')->nullable();
            $table->text('contet');
            $table->enum('status', array_column(MailHistoryStatus::cases(), 'value'))->default(MailHistoryStatus::PENDING);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_histories');
    }
};
