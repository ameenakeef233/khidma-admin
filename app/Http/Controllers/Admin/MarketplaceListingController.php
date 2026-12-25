<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\AdminRecords;
use App\Http\Controllers\Controller;
use App\Models\MarketplaceListing;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MarketplaceListingController extends Controller
{
    public function index(Request $request, AdminRecords $records): View
    {
        return $records->index($request, 'marketplace-listings');
    }

    public function create(): View
    {
        return view('admin.marketplace-listings.create', $this->formData());
    }

    public function show(MarketplaceListing $marketplaceListing): View
    {
        $marketplaceListing->load('user');
        $orders = $marketplaceListing->orders()->with(['buyer', 'seller', 'delivery'])->latest('created_at')->paginate(10);

        return view('admin.marketplace-listings.show', compact('marketplaceListing', 'orders'));
    }

    public function edit(MarketplaceListing $marketplaceListing): View
    {
        return view('admin.marketplace-listings.edit', ['marketplaceListing' => $marketplaceListing] + $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateListing($request);
        $listing = DB::transaction(function () use ($request, $validated): MarketplaceListing {
            $listing = new MarketplaceListing;
            $listing->id = (string) Str::uuid();
            $listing->fill($validated)->save();
            AdminActions::record($request, 'marketplace-listings', $listing->id, 'created', [], ['status' => $listing->status]);

            return $listing;
        });

        return redirect()->route('marketplace-listings.show', $listing)->with('success', 'Listing created. It is now available in the app.');
    }

    public function update(Request $request, MarketplaceListing $marketplaceListing): RedirectResponse
    {
        $validated = $this->validateListing($request, $marketplaceListing);
        DB::transaction(function () use ($request, $marketplaceListing, $validated): void {
            $locked = MarketplaceListing::whereKey($marketplaceListing->id)->lockForUpdate()->firstOrFail();
            if ($request->filled('expected_status') && $request->input('expected_status') !== $locked->status) {
                throw ValidationException::withMessages(['listing' => 'This listing changed while you were editing. Reload it before saving.']);
            }
            $orders = $locked->orders()->lockForUpdate()->get();
            if ($orders->contains(fn ($order) => $order->status !== 'cancelled')) {
                foreach (['seller_id', 'price', 'deal_method', 'fulfillment_method', 'pickup_name', 'pickup_lat', 'pickup_lng'] as $field) {
                    if (array_key_exists($field, $validated) && ! $this->sameValue($field, $validated[$field], $locked->getAttribute($field))) {
                        throw ValidationException::withMessages(['listing' => 'This listing has purchase history. Its seller, agreed price, location and shipping method cannot change.']);
                    }
                }
                if ($orders->contains(fn ($order) => $order->payment_status === 'paid' || $order->status === 'completed') && $validated['status'] !== 'sold') {
                    throw ValidationException::withMessages(['status' => 'A paid or completed item must stay sold. Create a separate listing for another item.']);
                }
            }
            $before = ['status' => $locked->status];
            $locked->fill($validated)->save();
            AdminActions::record($request, 'marketplace-listings', $locked->id, 'updated', $before, ['status' => $locked->status]);
        }, 3);

        return redirect()->route('marketplace-listings.show', $marketplaceListing)->with('success', 'Listing updated. The app uses these same details.');
    }

    public function destroy(Request $request, MarketplaceListing $marketplaceListing): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $marketplaceListing): void {
                $locked = MarketplaceListing::whereKey($marketplaceListing->id)->lockForUpdate()->firstOrFail();
                if ($locked->orders()->exists()) {
                    throw ValidationException::withMessages(['listing' => 'This listing has order history and cannot be deleted. Mark it as sold instead.']);
                }
                $locked->delete();
                AdminActions::record($request, 'marketplace-listings', $marketplaceListing->id, 'deleted', ['status' => $locked->status], []);
            }, 3);
        } catch (QueryException $error) {
            if (! in_array((string) $error->getCode(), ['23503', '23000'], true)) {
                throw $error;
            }

            return redirect()->route('marketplace-listings.show', $marketplaceListing)->withErrors(['listing' => 'This listing has order history and cannot be deleted. Mark it as sold instead.']);
        } catch (ValidationException $error) {
            return redirect()->route('marketplace-listings.show', $marketplaceListing)->withErrors($error->errors());
        }

        return redirect()->route('marketplace-listings.index')->with('success', 'Unused listing deleted.');
    }

    private function sameValue(string $field, mixed $left, mixed $right): bool
    {
        if (in_array($field, ['price', 'pickup_lat', 'pickup_lng'], true) && is_numeric($left) && is_numeric($right)) {
            return abs((float) $left - (float) $right) < 0.0000001;
        }

        return (string) $left === (string) $right;
    }

    private function formData(): array
    {
        return [
            'sellers' => Profile::orderBy('name')->get(['id', 'name']),
            'places' => Schema::hasTable('campus_radar_places') ? DB::table('campus_radar_places')->where('active', true)->orderBy('name')->get(['name', 'lat', 'lng']) : collect(),
        ];
    }

    private function validateListing(Request $request, ?MarketplaceListing $listing = null): array
    {
        if (is_string($request->input('image_urls'))) {
            $request->merge(['image_urls' => array_values(array_filter(array_map('trim', preg_split('/\\r?\\n/', $request->input('image_urls')))))]);
        }
        $legacy = $listing?->deal_method === 'cod' && $request->input('deal_method') === 'cod';
        $rules = [
            'seller_id' => ['required', 'uuid', 'exists:profiles,id'], 'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'], 'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'status' => ['required', Rule::in(['available', 'sold'])], 'category' => ['nullable', Rule::in(['electronics', 'books', 'fashion', 'furniture', 'sports', 'others'])],
            'deal_method' => ['required', Rule::in($legacy ? ['cod'] : ['meetup', 'delivery'])],
            'condition' => [$legacy ? 'nullable' : 'required', Rule::in(['brand_new', 'like_new', 'lightly_used', 'well_used', 'heavily_used'])],
            'pickup_name' => [$legacy ? 'nullable' : 'required', 'string', 'max:255'],
            'pickup_lat' => [$legacy ? 'nullable' : 'required', 'numeric', 'between:-90,90'],
            'pickup_lng' => [$legacy ? 'nullable' : 'required', 'numeric', 'between:-180,180'],
            'fulfillment_method' => ['nullable', Rule::in(['khidma', 'seller'])],
            'location' => ['nullable', 'string', 'max:255'], 'meetup_info' => ['nullable', 'string', 'max:2000'],
            'image_url' => ['nullable', 'url:http,https', 'max:2048'], 'image_urls' => ['nullable', 'array', 'max:5'],
            'image_urls.*' => ['required', 'url:https', 'starts_with:https://', 'max:2048'],
            'radar_location_public' => ['sometimes', 'boolean'], 'cod_fee' => ['nullable', 'numeric', 'min:0'],
        ];
        $data = $request->validate($rules);
        if (! $legacy && (float) $data['pickup_lat'] === 0.0 && (float) $data['pickup_lng'] === 0.0) {
            throw ValidationException::withMessages(['pickup_lat' => 'Select the actual item location. Coordinates 0, 0 are not a campus location.']);
        }
        if ($legacy) {
            foreach (['name', 'description', 'price', 'seller_id', 'pickup_name', 'pickup_lat', 'pickup_lng'] as $field) {
                if (array_key_exists($field, $data) && ! $this->sameValue($field, $data[$field], $listing->getAttribute($field))) {
                    throw ValidationException::withMessages(['deal_method' => 'Convert this legacy listing to Delivery and select its condition and location before editing its details.']);
                }
            }
        } else {
            $data['fulfillment_method'] = $data['deal_method'] === 'delivery' ? ($data['fulfillment_method'] ?? $listing?->fulfillment_method) : null;
            $data['location'] = $data['pickup_name'];
            $data['cod_fee'] = null;
            $data['radar_location_public'] = $request->boolean('radar_location_public');
        }
        if (array_key_exists('image_urls', $data)) {
            $photos = $data['image_urls'] ?? [];
            $data['image_url'] = $photos[0] ?? ($data['image_url'] ?? null);
            $data['image_urls'] = DB::getDriverName() === 'pgsql'
                ? '{'.implode(',', array_map(fn ($url) => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $url).'"', $photos)).'}'
                : json_encode($photos, JSON_THROW_ON_ERROR);
        }

        return $data;
    }
}
