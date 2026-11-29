
<div class="grid grid-cols-1 md:grid-cols-2 gap-5">

    <div>
        <label class="block text-sm font-medium mb-1">Seller *</label>
        <select name="seller_id" required
            class="w-full border rounded-lg px-3 py-2">
            <option value="">Select Seller</option>
            @foreach($sellers as $seller)
                <option value="{{ $seller->id }}"
                    @selected(old('seller_id', $listing?->seller_id) == $seller->id)>
                    {{ $seller->name }} ({{ $seller->email }})
                </option>
            @endforeach
        </select>
        @error('seller_id') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Product Name *</label>
        <input type="text" name="name" required
            value="{{ old('name', $listing?->name) }}"
            class="w-full border rounded-lg px-3 py-2">
        @error('name') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Price (RM) *</label>
        <input type="number" name="price" step="0.01" min="0" required
            value="{{ old('price', $listing?->price) }}"
            class="w-full border rounded-lg px-3 py-2">
        @error('price') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Category</label>
        <input type="text" name="category"
            value="{{ old('category', $listing?->category) }}"
            class="w-full border rounded-lg px-3 py-2">
        @error('category') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Location</label>
        <input type="text" name="location"
            value="{{ old('location', $listing?->location) }}"
            class="w-full border rounded-lg px-3 py-2">
        @error('location') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Image URL</label>
        <input type="url" name="image_url"
            value="{{ old('image_url', $listing?->image_url) }}"
            placeholder="https://example.com/image.jpg"
            class="w-full border rounded-lg px-3 py-2">
        @error('image_url') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Status *</label>
        <select name="status" required
            class="w-full border rounded-lg px-3 py-2">
            @foreach(['available' => 'Available', 'sold' => 'Sold'] as $value => $label)
                <option value="{{ $value }}"
                    @selected(old('status', $listing?->status ?? 'available') == $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('status') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Deal Method *</label>
        <select name="deal_method" required
            class="w-full border rounded-lg px-3 py-2">
            @foreach(['meetup' => 'Meetup', 'delivery' => 'Delivery', 'cod' => 'Cash on Delivery'] as $value => $label)
                <option value="{{ $value }}"
                    @selected(old('deal_method', $listing?->deal_method ?? 'meetup') == $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('deal_method') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">COD Fee (RM)</label>
        <input type="number" name="cod_fee" step="0.01" min="0"
            value="{{ old('cod_fee', $listing?->cod_fee) }}"
            class="w-full border rounded-lg px-3 py-2">
        @error('cod_fee') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Pickup Name</label>
        <input type="text" name="pickup_name"
            value="{{ old('pickup_name', $listing?->pickup_name) }}"
            class="w-full border rounded-lg px-3 py-2">
        @error('pickup_name') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Pickup Latitude</label>
        <input type="number" name="pickup_lat" step="any"
            value="{{ old('pickup_lat', $listing?->pickup_lat) }}"
            class="w-full border rounded-lg px-3 py-2">
        @error('pickup_lat') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Pickup Longitude</label>
        <input type="number" name="pickup_lng" step="any"
            value="{{ old('pickup_lng', $listing?->pickup_lng) }}"
            class="w-full border rounded-lg px-3 py-2">
        @error('pickup_lng') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm font-medium mb-1">Description</label>
        <textarea name="description" rows="4"
            class="w-full border rounded-lg px-3 py-2">{{ old('description', $listing?->description) }}</textarea>
        @error('description') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm font-medium mb-1">Meetup Information</label>
        <textarea name="meetup_info" rows="3"
            class="w-full border rounded-lg px-3 py-2">{{ old('meetup_info', $listing?->meetup_info) }}</textarea>
        @error('meetup_info') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>

</div>
