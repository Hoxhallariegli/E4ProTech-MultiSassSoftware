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
        Schema::create('pdf_processor_configs', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active')->default(true);
            $table->dateTime('expires_at')->nullable();
            $table->text('blocked_message')->nullable();
            $table->string('footer_text')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('website')->nullable();
            $table->integer('header_height')->default(42);
            $table->integer('footer_height')->default(21);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pdf_processor_configs');
    }
};
