<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class TransportBooking extends Model
{
    protected $table = 'transport_bookings';
    protected $keyType = 'string';
    public $incrementing = false;
}