<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarpoolBooking extends Model
{
    protected $table = 'carpool_bookings';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'rider_id');
    }
}
