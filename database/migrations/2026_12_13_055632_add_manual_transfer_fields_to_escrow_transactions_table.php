<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('escrow_transactions', function (Blueprint $table) {
            $table->string('payment_proof_url')->nullable()->after('total_paid');
            $table->string('refund_bank_info', 150)->nullable()->after('dispute_proof_url');
            $table->string('refund_proof_url')->nullable()->after('refund_bank_info');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->after('paid_at');
        });

        DB::statement('ALTER TABLE escrow_transactions DROP CONSTRAINT IF EXISTS escrow_transactions_status_check');
        DB::statement("
            ALTER TABLE escrow_transactions
            ADD CONSTRAINT escrow_transactions_status_check
            CHECK (status IN (
                'pending_payment',
                'awaiting_verification',
                'funds_held',
                'handover',
                'cooling_period',
                'completed',
                'disputed',
                'refunded',
                'cancelled'
            ))
        ");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE escrow_transactions DROP CONSTRAINT IF EXISTS escrow_transactions_status_check');
        DB::statement("
            ALTER TABLE escrow_transactions
            ADD CONSTRAINT escrow_transactions_status_check
            CHECK (status IN (
                'pending_payment',
                'funds_held',
                'handover',
                'cooling_period',
                'completed',
                'disputed',
                'refunded',
                'cancelled'
            ))
        ");

        Schema::table('escrow_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['payment_proof_url', 'refund_bank_info', 'refund_proof_url']);
        });
    }
};