<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketplaceListing extends Model
{
    protected $table = 'marketplace_listings';

    protected $primaryKey = 'id';

    protected $keyType = 'string';

    public $incrementing = false;

    const UPDATED_AT = null;

    protected $fillable = [
        'seller_id',
        'name',
        'description',
        'price',
        'location',
        'image_url',
        'status',
        'category',
        'deal_method',
        'cod_fee',
        'meetup_info',
        'pickup_name',
        'pickup_lat',
        'pickup_lng',
        'condition',
        'fulfillment_method',
        'radar_location_public',
        'image_urls',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'seller_id', 'id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(MarketplaceOrder::class, 'listing_id');
    }

    public function photoUrls(): array
    {
        $raw = $this->getRawOriginal('image_urls');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded)) {
            $decoded = is_string($raw) && str_starts_with($raw, '{') ? str_getcsv(substr($raw, 1, -1), ',', '"', '\\') : [];
        }

        return array_values(array_unique(array_filter(array_merge([$this->image_url], $decoded), static fn ($url): bool => is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true))));
    }
}
