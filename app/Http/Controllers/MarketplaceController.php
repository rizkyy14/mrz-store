<?php

namespace App\Http\Controllers;

use App\Models\AccountListing;
use App\Models\Game;
use App\Services\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MarketplaceController extends Controller
{
    public function show(AccountListing $listing)
    {
        $listing->load(['game', 'seller']);
        return view('listings.show', compact('listing'));
    }

    public function create()
    {
        $games = Game::whereIn('category', ['account', 'both'])
            ->where('is_active', true)
            ->get();

        return view('listings.create', compact('games'));
    }

    public function store(Request $request, SupabaseStorageService $storage)
    {
        $data = $request->validate([
            'game_id' => ['required', 'exists:games,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
            'login_method' => ['required', 'string', 'max:80'],
            'price' => ['required', 'numeric', 'min:10000'],
            'spec_keys' => ['nullable', 'array'],
            'spec_values' => ['nullable', 'array'],
            'screenshot_url' => ['nullable', 'url'],
            'screenshots' => ['nullable', 'array', 'max:15'],
            'screenshots.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $specs = [];
        if (!empty($data['spec_keys'])) {
            foreach ($data['spec_keys'] as $idx => $key) {
                $val = $data['spec_values'][$idx] ?? null;
                if (!empty(trim((string) $key)) && !empty(trim((string) $val))) {
                    $specs[trim($key)] = trim($val);
                }
            }
        }

        $screenshots = [];
        if ($request->hasFile('screenshots')) {
            foreach ($request->file('screenshots') as $file) {
                if ($file && $file->isValid()) {
                    $screenshots[] = $storage->uploadProof($file, 'listings');
                }
            }
        }

        if (!empty($data['screenshot_url'])) {
            $screenshots[] = $data['screenshot_url'];
        }

        $game = Game::findOrFail($data['game_id']);
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $game->slug), 0, 2));

        if (empty($screenshots)) {
            $screenshots[] = 'https://placehold.co/800x450/0f172a/38bdf8?text=' . urlencode($game->name);
        }

        $listing = AccountListing::create([
            'seller_id' => Auth::id(),
            'game_id' => $game->id,
            'code' => 'ACC-' . $prefix . '-' . rand(100, 999) . strtoupper(Str::random(2)),
            'title' => $data['title'],
            'description' => $data['description'],
            'login_method' => $data['login_method'],
            'price' => $data['price'],
            'specs' => $specs,
            'screenshots' => $screenshots,
            'status' => 'available',
        ]);

        return redirect()->route('listings.show', $listing->code)
            ->with('success', 'Iklan akun berhasil dipublikasikan ke etalase MRZ Store!');
    }
}