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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type'); // e.g., 'system', 'promotion', 'message'
            $table->text('body');
            $table->json('extra_data')->nullable(); // Object storage

            // Polymorphic relation for the resource triggering the notification (nullable)
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->string('resource_type')->nullable();

            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
