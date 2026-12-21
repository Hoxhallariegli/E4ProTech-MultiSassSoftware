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
        Schema::create('pdf_histories', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->integer('pages')->nullable();
            $table->string('user_ip')->nullable();
            $table->string('session_id')->nullable();
            $table->timestamps();
        });

        Schema::create('pdf_processor_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('license_key')->unique();
            $table->dateTime('expires_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pdf_processor_subscriptions');
        Schema::dropIfExists('pdf_histories');
    }
};
