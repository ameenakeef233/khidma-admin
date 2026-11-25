<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class TransportBooking extends Model
{
    protected $table = 'transport_bookings';
    protected $keyType = 'string';
    public $incrementing = false;
    public function driver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Profile::class, 'driver_id');
    }
    public function rider(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Profile::class, 'rider_id');
    }
}