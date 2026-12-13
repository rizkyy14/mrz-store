<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escrow_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('trx_code', 35)->unique(); // contoh: MRZ-RB-2026121101
            $table->string('invite_token', 64)->unique(); // token tautan Private Rekber Room
            $table->foreignId('listing_id')->nullable()->constrained('account_listings')->nullOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('custom_title', 150)->nullable(); // dipakai jika Private Rekber Link
            $table->text('custom_notes')->nullable();
            $table->decimal('amount', 15, 2); // harga kesepakatan akun
            $table->decimal('admin_fee', 15, 2); // biaya admin rekber
            $table->decimal('total_paid', 15, 2); // amount + admin_fee
            $table->text('credentials_data')->nullable(); // data akun terenkripsi saat handover
            $table->text('dispute_reason')->nullable();
            $table->string('dispute_proof_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('handover_at')->nullable();
            $table->timestamp('cooling_ends_at')->nullable(); // masa aman anti-hackback (misal +3 hari)
            $table->timestamp('completed_at')->nullable();
            $table->enum('status', [
                'pending_payment',
                'funds_held',
                'handover',
                'cooling_period',
                'completed',
                'disputed',
                'refunded',
                'cancelled'
            ])->default('pending_payment');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escrow_transactions');
    }
};