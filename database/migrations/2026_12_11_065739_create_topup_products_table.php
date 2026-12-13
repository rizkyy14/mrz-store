<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topup_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->string('sku_code', 50)->unique(); // contoh: MLBB-86, PUBG-60
            $table->string('name', 120); // contoh: 86 Diamonds (78 + 8 Bonus)
            $table->decimal('base_price', 15, 2); // harga modal
            $table->decimal('selling_price', 15, 2); // harga jual ke user
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topup_products');
    }
};