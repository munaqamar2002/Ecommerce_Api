<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل التهجير (Run the migrations).
     */
    public function up(): void
    {
        Schema::create('langs', function (Blueprint $table) {
            // `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT
            $table->id();

            // `locale` varchar(25) NOT NULL
            $table->string('locale', 25);

            // `name` varchar(25) NOT NULL
            $table->string('name', 25);

            // `direction` varchar(25) NOT NULL
            $table->string('direction', 25);

            // `is_active` tinyint(1) unsigned NOT NULL DEFAULT 1
            $table->boolean('is_active')->default(true);

            // `created_at` & `updated_at` timestamp NULL DEFAULT NULL
            $table->timestamps();

            // `created_by` bigint(20) unsigned DEFAULT NULL
            $table->unsignedBigInteger('created_by')->nullable();

            // `updated_by` bigint(20) unsigned DEFAULT NULL
            $table->unsignedBigInteger('updated_by')->nullable();
        });
    }

    /**
     * تراجع عن التهجير (Reverse the migrations).
     */
    public function down(): void
    {
        Schema::dropIfExists('langs');
    }
};
