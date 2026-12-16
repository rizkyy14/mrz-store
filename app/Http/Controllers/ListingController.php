<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Listing;
use App\Services\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ListingController extends Controller
{
    public function index()
    {
        $listings = Listing::with(['game', 'seller'])
            ->whereIn('status', ['available', 'in_escrow'])
            ->latest()
            ->get();

        return view('listings.show', compact('listings'));
    }

    public function show(Listing $listing)
    {
        $listing->load(['game', 'seller']);

        $listings = Listing::with(['game', 'seller'])
            ->where('status', 'available')
            ->latest()
            ->get();

        return view('listings.show', compact('listing', 'listings'));
    }

    public function create()
    {
        $games = Game::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('listings.create', compact('games'));
    }

    public function store(Request $request, SupabaseStorageService $storage)
    {
        $validated = $request->validate([
            'game_id' => ['required', 'exists:games,id'],
            'title' => ['required', 'string', 'max:140'],
            'price' => ['required', 'numeric', 'min:10000'],
            'description' => ['required', 'string'],
            'screenshots' => ['nullable', 'array', 'max:8'],
            'screenshots.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $paths = [];
        if ($request->hasFile('screenshots')) {
            foreach ($request->file('screenshots') as $file) {
                if ($file && $file->isValid()) {
                    $paths[] = $storage->uploadProof($file, 'listings/screenshots');
                }
            }
        }

        $payload = [
            'game_id' => $validated['game_id'],
            'seller_id' => auth()->id(),
            'code' => 'ACC-' . strtoupper(Str::random(6)),
            'title' => $validated['title'],
            'price' => $validated['price'],
            'description' => $validated['description'],
            'status' => 'available',
        ];

        if (Schema::hasColumn('account_listings', 'screenshots')) {
            $payload['screenshots'] = $paths;
        }

        $listing = Listing::create($payload);

        return redirect()
            ->route('listings.show', $listing->code)
            ->with('success', 'Listing akun berhasil diterbitkan ke etalase.');
    }
    public function notifySeller(\App\Models\AccountListing $listing)
    {
        $user = auth()->user();

        if ($listing->status !== 'available') {
            return back()->with('error', 'Akun ini sudah terjual atau sedang dalam proses rekber.');
        }

        if ((int) $listing->seller_id === (int) $user->id) {
            return back()->with('error', 'Ini adalah iklan akun milik Anda sendiri.');
        }

        \App\Models\ListingInquiry::updateOrCreate(
            [
                'listing_id' => $listing->id,
                'buyer_id' => $user->id,
                'status' => 'new',
            ],
            [
                'seller_id' => $listing->seller_id,
                'buyer_whatsapp' => $user->phone,
            ]
        );

        return back()->with('success', 'Penjual telah diberitahu! Silakan tunggu penjual menghubungi WhatsApp Anda untuk pembuatan Room Rekber.');
    }
}