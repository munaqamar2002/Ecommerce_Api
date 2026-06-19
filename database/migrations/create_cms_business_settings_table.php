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
        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();

            // Type of setting (like company_name, facebook_link)
            $table->string('type', 255)->index();

            // Value of setting (we used longText to fit long text or HTML)
            $table->longText('value');

            // Additional numeric field (sometimes used for sorting or logical values)
            $table->unsignedInteger('number')->default(0);

            // We used timestamps() by default from Laravel
            // But to make it exactly match the SQL you created from Default:
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_settings');
    }
};
