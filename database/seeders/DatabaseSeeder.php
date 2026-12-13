<?php

namespace Database\Seeders;

use App\Models\AccountListing;
use App\Models\EscrowTransaction;
use App\Models\Game;
use App\Models\TopupOrder;
use App\Models\TopupProduct;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin & Member Simulasi
        $admin = User::create([
            'name' => 'Admin MRZ Store',
            'username' => 'admin_mrz',
            'email' => 'admin@mrzstore.id',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'balance' => 0,
        ]);

        $seller = User::create([
            'name' => 'Rizky Gamer',
            'username' => 'rizky_seller',
            'email' => 'seller@mrzstore.id',
            'phone' => '081298765432',
            'password' => Hash::make('password123'),
            'role' => 'member',
            'balance' => 350000,
            'bank_name' => 'BCA',
            'account_number' => '8290123456',
            'account_holder' => 'Muhammad Rizky Ramadhan',
        ]);

        $buyer = User::create([
            'name' => 'Zaky Esports',
            'username' => 'zaky_buyer',
            'email' => 'buyer@mrzstore.id',
            'phone' => '082155667788',
            'password' => Hash::make('password123'),
            'role' => 'member',
            'balance' => 1200000,
            'bank_name' => 'DANA',
            'account_number' => '082155667788',
            'account_holder' => 'Zaky Pratama',
        ]);

        // 2. Data 6 Game Utama (Jual Akun & Top-Up)
        $efootball = Game::create([
            'name' => 'eFootball 2026',
            'slug' => 'efootball',
            'category' => 'account',
            'requires_server' => false,
            'icon_url' => 'https://placehold.co/120x120/1e293b/38bdf8?text=eFootball',
        ]);

        $ff = Game::create([
            'name' => 'Free Fire',
            'slug' => 'free-fire',
            'category' => 'both',
            'requires_server' => false,
            'icon_url' => 'https://placehold.co/120x120/1e293b/fb923c?text=FF',
        ]);

        $mlbb = Game::create([
            'name' => 'Mobile Legends: Bang Bang',
            'slug' => 'mlbb',
            'category' => 'both',
            'requires_server' => true,
            'server_label' => 'Zone ID',
            'icon_url' => 'https://placehold.co/120x120/1e293b/a855f7?text=MLBB',
        ]);

        $pubg = Game::create([
            'name' => 'PUBG Mobile',
            'slug' => 'pubg-mobile',
            'category' => 'topup',
            'requires_server' => false,
            'icon_url' => 'https://placehold.co/120x120/1e293b/facc15?text=PUBG',
        ]);

        $genshin = Game::create([
            'name' => 'Genshin Impact',
            'slug' => 'genshin-impact',
            'category' => 'topup',
            'requires_server' => true,
            'server_label' => 'Server (Asia/America/Europe)',
            'icon_url' => 'https://placehold.co/120x120/1e293b/2dd4bf?text=Genshin',
        ]);

        $codm = Game::create([
            'name' => 'Call of Duty: Mobile',
            'slug' => 'codm',
            'category' => 'topup',
            'requires_server' => false,
            'icon_url' => 'https://placehold.co/120x120/1e293b/f87171?text=CODM',
        ]);

        // 3. Produk Top-Up (UC PUBG, DM FF, DM MLBB, Genshin Impact, CODM)
        $products = [
            // PUBG Mobile (UC)
            ['game_id' => $pubg->id, 'sku_code' => 'PUBG-60', 'name' => '60 UC', 'base_price' => 13500, 'selling_price' => 15000],
            ['game_id' => $pubg->id, 'sku_code' => 'PUBG-325', 'name' => '325 UC (300 + 25 Bonus)', 'base_price' => 68000, 'selling_price' => 74000],
            ['game_id' => $pubg->id, 'sku_code' => 'PUBG-660', 'name' => '660 UC (600 + 60 Bonus)', 'base_price' => 135000, 'selling_price' => 145000],

            // Free Fire (DM FF)
            ['game_id' => $ff->id, 'sku_code' => 'FF-70', 'name' => '70 Diamonds', 'base_price' => 9000, 'selling_price' => 10500],
            ['game_id' => $ff->id, 'sku_code' => 'FF-140', 'name' => '140 Diamonds', 'base_price' => 18000, 'selling_price' => 20500],
            ['game_id' => $ff->id, 'sku_code' => 'FF-355', 'name' => '355 Diamonds', 'base_price' => 45000, 'selling_price' => 50000],

            // Mobile Legends (DM MLBB)
            ['game_id' => $mlbb->id, 'sku_code' => 'ML-86', 'name' => '86 Diamonds (78 + 8 Bonus)', 'base_price' => 19500, 'selling_price' => 22000],
            ['game_id' => $mlbb->id, 'sku_code' => 'ML-172', 'name' => '172 Diamonds (156 + 16 Bonus)', 'base_price' => 39000, 'selling_price' => 43500],
            ['game_id' => $mlbb->id, 'sku_code' => 'ML-WDP', 'name' => 'Weekly Diamond Pass', 'base_price' => 26500, 'selling_price' => 29500],

            // Genshin Impact
            ['game_id' => $genshin->id, 'sku_code' => 'GI-WELKIN', 'name' => 'Blessing of the Welkin Moon', 'base_price' => 62000, 'selling_price' => 69000],
            ['game_id' => $genshin->id, 'sku_code' => 'GI-300', 'name' => '300 + 30 Genesis Crystals', 'base_price' => 62000, 'selling_price' => 69000],
            ['game_id' => $genshin->id, 'sku_code' => 'GI-980', 'name' => '980 + 110 Genesis Crystals', 'base_price' => 195000, 'selling_price' => 215000],

            // CODM
            ['game_id' => $codm->id, 'sku_code' => 'CODM-62', 'name' => '62 CP', 'base_price' => 9200, 'selling_price' => 10500],
            ['game_id' => $codm->id, 'sku_code' => 'CODM-127', 'name' => '127 CP', 'base_price' => 18500, 'selling_price' => 21000],
            ['game_id' => $codm->id, 'sku_code' => 'CODM-320', 'name' => '320 CP', 'base_price' => 46000, 'selling_price' => 51000],
        ];

        $createdProducts = [];
        foreach ($products as $item) {
            $createdProducts[] = TopupProduct::create($item);
        }

        // 4. Contoh Listing Akun Milik Member (eFootball, Free Fire, MLBB)
        $listing1 = AccountListing::create([
            'seller_id' => $seller->id,
            'game_id' => $efootball->id,
            'code' => 'ACC-EF-101',
            'title' => 'Akun eFootball Divisi 1 Full Booster Epic Messi + Gullit + Vieira',
            'description' => 'Akun pribadi rawatan dari awal. Login Konami ID single bind, email aktif bisa langsung ganti ke email pembeli. Bebas minus.',
            'login_method' => 'Konami ID (Single Bind)',
            'price' => 450000,
            'specs' => [
                'Team Strength' => '3185',
                'Divisi Tertinggi' => 'Division 1 (Rating 1980)',
                'Epic / Big Time' => '14 Pemain',
                'Status Bind' => 'Konami ID Only (No Game Center)',
            ],
            'screenshots' => [
                'https://placehold.co/800x450/0f172a/38bdf8?text=Squad+eFootball+3185',
            ],
            'status' => 'available',
        ]);

        $listing2 = AccountListing::create([
            'seller_id' => $seller->id,
            'game_id' => $mlbb->id,
            'code' => 'ACC-ML-202',
            'title' => 'Akun MLBB Ex-Mythical Glory 112 Skin Collector & Jujutsu Kaisen',
            'description' => 'Akun aman siap turnamen. All unbind kecuali Moonton sepaket dengan Gmail khusus game.',
            'login_method' => 'Moonton (Sepaket Gmail)',
            'price' => 650000,
            'specs' => [
                'Rank Saat Ini' => 'Mythic Honor ★32',
                'Total Hero / Skin' => '124 Hero / 112 Skin',
                'Skin Unggulan' => 'Julian Megumi, Ling Collector, Chou KOF',
                'Emblem' => 'Max All Emblem Lv.60',
            ],
            'screenshots' => [
                'https://placehold.co/800x450/0f172a/a855f7?text=Profile+MLBB+112+Skins',
            ],
            'status' => 'available',
        ]);

        $listing3 = AccountListing::create([
            'seller_id' => $buyer->id,
            'game_id' => $ff->id,
            'code' => 'ACC-FF-303',
            'title' => 'Akun Free Fire Old SG2 Rapper Underworld + Bundle Cobra',
            'description' => 'Akun old terawat, vault ramai, senjata lobby banyak. Login VK/Google siap pindah data.',
            'login_method' => 'Google Account',
            'price' => 280000,
            'specs' => [
                'Level Akun' => 'Lv. 68',
                'Evo Gun' => 'AK47 Blue Flame Draco Lv.6, MP40 Cobra Lv.5',
                'Vault / Bundle' => '240+ Set Bundle',
                'Status Bind' => 'Google Only',
            ],
            'screenshots' => [
                'https://placehold.co/800x450/0f172a/fb923c?text=Vault+Free+Fire+Old',
            ],
            'status' => 'in_escrow',
        ]);

        // 5. Simulasi 1 Transaksi Rekber Aktif (Cooling Period) & 1 Order Top-Up
        $amount = 280000;
        $fee = EscrowTransaction::calculateAdminFee($amount);

        EscrowTransaction::create([
            'trx_code' => 'MRZ-RB-2026121101',
            'invite_token' => Str::random(32),
            'listing_id' => $listing3->id,
            'seller_id' => $buyer->id,
            'buyer_id' => $seller->id,
            'amount' => $amount,
            'admin_fee' => $fee,
            'total_paid' => $amount + $fee,
            'credentials_data' => "Email: ff.old.mrz@gmail.com\nPass: AmankanSekarang#2026\nBackup Code: 882190",
            'paid_at' => now()->subHours(5),
            'handover_at' => now()->subHours(3),
            'cooling_ends_at' => now()->addHours(69), // sisa masa aman 69 jam dari 72 jam
            'status' => 'cooling_period',
        ]);

        TopupOrder::create([
            'trx_code' => 'MRZ-TU-2026121101',
            'user_id' => $buyer->id,
            'product_id' => $createdProducts[6]->id, // 86 Diamonds MLBB
            'target_user_id' => '192837465',
            'target_server' => '2091',
            'customer_whatsapp' => '082155667788',
            'payment_method' => 'MRZ_BALANCE',
            'total_paid' => 22000,
            'profit' => 2500,
            'status' => 'success',
        ]);
    }
}