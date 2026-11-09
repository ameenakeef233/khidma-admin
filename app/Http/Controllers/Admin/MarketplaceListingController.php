<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceListing;

class MarketplaceListingController extends Controller
{
    public function index()
    {
        $listings = MarketplaceListing::orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.marketplace-listings.index', compact('listings'));
    }

    public function show(MarketplaceListing $marketplaceListing)
    {
        return view('admin.marketplace-listings.show', compact('marketplaceListing'));
    }

    public function destroy(MarketplaceListing $marketplaceListing)
    {
        $marketplaceListing->delete();

        return redirect()
            ->route('marketplace-listings.index')
            ->with('success', 'Rekod dipadam.');
    }
}