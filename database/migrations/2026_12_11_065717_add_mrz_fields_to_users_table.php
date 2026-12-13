<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->after('name');
            $table->string('phone', 20)->nullable()->after('email');
            $table->enum('role', ['admin', 'member'])->default('member')->after('password');
            $table->decimal('balance', 15, 2)->default(0)->after('role');
            $table->string('bank_name', 50)->nullable()->after('balance');
            $table->string('account_number', 50)->nullable()->after('bank_name');
            $table->string('account_holder', 100)->nullable()->after('account_number');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'phone',
                'role',
                'balance',
                'bank_name',
                'account_number',
                'account_holder',
            ]);
        });
    }
};