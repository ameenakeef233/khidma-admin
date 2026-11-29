<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceListing;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class MarketplaceListingController extends Controller
{
    public function index()
    {
        $listings = MarketplaceListing::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.marketplace-listings.index', compact('listings'));
    }

    public function create()
    {
        $sellers = Profile::orderBy('name')->get(['id', 'name']);

        return view('admin.marketplace-listings.create', compact('sellers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'seller_id' => 'required|uuid|exists:profiles,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'location' => 'nullable|string|max:255',
            'image_url' => 'nullable|url|max:2048',
            'status' => 'required|in:available,sold',
            'category' => 'nullable|string|max:255',
            'deal_method' => 'required|in:meetup,delivery,cod',
            'cod_fee' => 'nullable|numeric|min:0',
            'meetup_info' => 'nullable|string',
            'pickup_name' => 'nullable|string|max:255',
            'pickup_lat' => 'nullable|numeric|between:-90,90',
            'pickup_lng' => 'nullable|numeric|between:-180,180',
        ]);

        $listing = new MarketplaceListing();
        $listing->id = (string) Str::uuid();
        $listing->fill($validated);
        $listing->save();
    
        return redirect()
            ->route('marketplace-listings.show', $listing)
            ->with('success', 'Marketplace listing berjaya ditambah.');
    }

    public function show(MarketplaceListing $marketplaceListing)
    {
        return view('admin.marketplace-listings.show', compact('marketplaceListing'));
    }

    public function edit(MarketplaceListing $marketplaceListing)
    {
        $sellers = Profile::orderBy('name')->get(['id', 'name']);

        return view('admin.marketplace-listings.edit', compact(
            'marketplaceListing',
            'sellers'
        ));
    }

    public function update(Request $request, MarketplaceListing $marketplaceListing)
    {
        $validated = $request->validate([
            'seller_id' => 'required|uuid|exists:profiles,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'location' => 'nullable|string|max:255',
            'image_url' => 'nullable|url|max:2048',
            'status' => 'required|in:available,sold',
            'category' => 'nullable|string|max:255',
            'deal_method' => 'required|in:meetup,delivery,cod',
            'cod_fee' => 'nullable|numeric|min:0',
            'meetup_info' => 'nullable|string',
            'pickup_name' => 'nullable|string|max:255',
            'pickup_lat' => 'nullable|numeric|between:-90,90',
            'pickup_lng' => 'nullable|numeric|between:-180,180',
        ]);

        $marketplaceListing->fill($validated);
        $marketplaceListing->save();

        return redirect()
            ->route('marketplace-listings.show', $marketplaceListing)
            ->with('success', 'Marketplace listing berjaya dikemaskini.');
    }

    public function destroy(MarketplaceListing $marketplaceListing)
    {
        try {
            $marketplaceListing->delete();
        } catch (QueryException $error) {
            $foreignKeyViolation = $error->getCode() === '23503'
                || ($error->getCode() === '23000'
                    && str_contains($error->getMessage(), 'FOREIGN KEY constraint failed'));
            if (! $foreignKeyViolation) {
                throw $error;
            }

            return redirect()->route('marketplace-listings.show', $marketplaceListing)
                ->withErrors(['listing' => 'This listing has order history and cannot be deleted. Mark it as sold instead.']);
        }

        return redirect()
            ->route('marketplace-listings.index')
            ->with('success', 'Marketplace listing berjaya dipadam.');
    }
}
