<?php

namespace App\Http\Controllers;

use App\Models\AccountListing;
use App\Models\Game;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $topupGames = Game::whereIn('category', ['topup', 'both'])
            ->where('is_active', true)
            ->with(['topupProducts' => fn ($q) => $q->where('is_active', true)->orderBy('selling_price')])
            ->get();

        $accountGames = Game::whereIn('category', ['account', 'both'])
            ->where('is_active', true)
            ->get();

        $listingsQuery = AccountListing::with(['game', 'seller'])
            ->whereIn('status', ['available', 'in_escrow'])
            ->latest();

        if ($request->filled('game')) {
            $listingsQuery->whereHas('game', fn ($q) => $q->where('slug', $request->game));
        }

        if ($request->filled('q')) {
            $listingsQuery->where('title', 'ilike', '%' . $request->q . '%');
        }

        $listings = $listingsQuery->get();

        return view('home', compact('topupGames', 'accountGames', 'listings'));
    }
}