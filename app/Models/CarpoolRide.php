<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CarpoolRide extends Model
{
    protected $table = 'carpool_rides';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;
}