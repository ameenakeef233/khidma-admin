<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryRequest extends Model
{
    protected $table = 'delivery_requests';

    protected $keyType = 'string';

    public $incrementing = false;

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'rider_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'driver_id');
    }
}
