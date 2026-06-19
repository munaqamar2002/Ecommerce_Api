<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // أعمدة المصادقة الثنائية (2FA)
            if (!Schema::hasColumn('users', 'two_fa_enabled')) {
                $table->boolean('two_fa_enabled')->default(false)->after('password');
                $table->string('two_fa_type')->nullable()->after('two_fa_enabled'); // 'email' or 'totp'
                $table->string('two_fa_secret')->nullable()->after('two_fa_type');
                $table->string('two_fa_email_code')->nullable()->after('two_fa_secret');
                $table->timestamp('two_fa_email_expires_at')->nullable()->after('two_fa_email_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_fa_enabled',
                'two_fa_type',
                'two_fa_secret',
                'two_fa_email_code',
                'two_fa_email_expires_at'
            ]);
        });
    }
};
