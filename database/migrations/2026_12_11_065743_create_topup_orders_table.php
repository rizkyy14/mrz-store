<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topup_orders', function (Blueprint $table) {
            $table->id();
            $table->string('trx_code', 35)->unique(); // contoh: MRZ-TU-2026121101
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('product_id')->constrained('topup_products')->cascadeOnDelete();
            $table->string('target_user_id', 80); // UID / Player ID
            $table->string('target_server', 50)->nullable(); // Zone ID MLBB / Server Genshin
            $table->string('customer_whatsapp', 25)->nullable();
            $table->string('payment_method', 40)->default('QRIS'); // QRIS, VA, MRZ_BALANCE
            $table->decimal('total_paid', 15, 2);
            $table->decimal('profit', 15, 2); // selling_price - base_price
            $table->enum('status', ['unpaid', 'processing', 'success', 'failed'])->default('unpaid');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topup_orders');
    }
};