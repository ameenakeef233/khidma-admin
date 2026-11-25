<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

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
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'seller_id', 'id');
    }
}
