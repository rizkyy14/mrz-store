<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\StoreSetting;
use App\Models\TopupProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminCmsController extends Controller
{
    public function update(Request $request)
    {
        $request->validate([
            'promo_text' => ['nullable', 'string', 'max:200'],
            'hero_title' => ['nullable', 'string', 'max:160'],
            'hero_subtitle' => ['nullable', 'string', 'max:320'],
            'game_cover_urls' => ['nullable', 'array'],
            'game_cover_urls.*' => ['nullable', 'string', 'max:1000'],
            'game_cover_files' => ['nullable', 'array'],
            'game_cover_files.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:512'],
            'reset_game_ids' => ['nullable', 'array'],
            'reset_game_ids.*' => ['integer'],
            'topup_products' => ['nullable', 'array'],
            'topup_products.*.name' => ['required_with:topup_products', 'string', 'max:120'],
            'topup_products.*.selling_price' => ['required_with:topup_products', 'numeric', 'min:0'],
            'topup_products.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'topup_products.*.is_active' => ['nullable'],
            'new_topup' => ['nullable', 'array'],
            'new_topup.game_id' => ['nullable', 'exists:games,id'],
            'new_topup.name' => ['nullable', 'string', 'max:120'],
            'new_topup.selling_price' => ['nullable', 'numeric', 'min:0'],
            'new_topup.cost_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach (['promo_text', 'hero_title', 'hero_subtitle'] as $field) {
            if ($request->has($field)) {
                StoreSetting::setValue($field, trim((string) $request->input($field)));
            }
        }

        $resetIds = array_map('intval', $request->input('reset_game_ids', []));
        $games = Game::query()->pluck('id');

        foreach ($games as $gameId) {
            $key = 'game_cover_' . $gameId;

            if (in_array((int) $gameId, $resetIds, true)) {
                StoreSetting::setValue($key, null);
                continue;
            }

            if ($request->hasFile("game_cover_files.{$gameId}")) {
                $file = $request->file("game_cover_files.{$gameId}");
                $mime = $file->getMimeType() ?: 'image/webp';
                $encoded = base64_encode(file_get_contents($file->getRealPath()));
                StoreSetting::setValue($key, "data:{$mime};base64,{$encoded}");
                continue;
            }

            if ($request->has("game_cover_urls.{$gameId}")) {
                $url = trim((string) $request->input("game_cover_urls.{$gameId}"));
                if ($url !== '' && (str_starts_with($url, 'https://') || str_starts_with($url, 'http://'))) {
                    StoreSetting::setValue($key, $url);
                }
            }
        }

        $hasCostColumn = Schema::hasColumn('topup_products', 'cost_price');
        $hasActiveColumn = Schema::hasColumn('topup_products', 'is_active');

        foreach ($request->input('topup_products', []) as $productId => $row) {
            $product = TopupProduct::query()->find($productId);
            if (! $product) {
                continue;
            }

            $product->name = trim((string) $row['name']);
            $product->selling_price = (float) $row['selling_price'];

            if ($hasCostColumn && isset($row['cost_price']) && $row['cost_price'] !== '') {
                $product->cost_price = (float) $row['cost_price'];
            }
            if ($hasActiveColumn) {
                $product->is_active = ! empty($row['is_active']);
            }

            $product->save();
        }

        $newTopup = $request->input('new_topup', []);
        if (
            ! empty($newTopup['game_id']) &&
            ! empty(trim((string) ($newTopup['name'] ?? ''))) &&
            isset($newTopup['selling_price']) &&
            $newTopup['selling_price'] !== ''
        ) {
            $payload = [
                'game_id' => (int) $newTopup['game_id'],
                'name' => trim((string) $newTopup['name']),
                'selling_price' => (float) $newTopup['selling_price'],
            ];

            if ($hasCostColumn) {
                $payload['cost_price'] = (float) ($newTopup['cost_price'] ?? 0);
            }
            if ($hasActiveColumn) {
                $payload['is_active'] = true;
            }

            TopupProduct::query()->create($payload);
        }

        return back()->with('success', 'Pengaturan CMS storefront, cover game, dan paket top-up berhasil disimpan.');
    }
}