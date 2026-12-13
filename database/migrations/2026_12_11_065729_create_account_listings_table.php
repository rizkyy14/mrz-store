<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->string('code', 30)->unique(); // contoh: ACC-EF-001
            $table->string('title', 150);
            $table->text('description');
            $table->string('login_method', 80); // Konami ID, Moonton, VK, Google, dll.
            $table->decimal('price', 15, 2);
            $table->jsonb('specs')->nullable(); // rank, team_strength, skin_count, epic_players, dll.
            $table->jsonb('screenshots')->nullable(); // array URL gambar dari Supabase Storage
            $table->enum('status', ['available', 'in_escrow', 'sold', 'suspended'])->default('available');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_listings');
    }
};