<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CarpoolRide extends Model
{
    protected $table = 'carpool_rides';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;
    public function driver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Profile::class, 'driver_id');
    }
    public function bookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CarpoolBooking::class, 'ride_id')->orderBy('created_at');
    }
}