<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DeliveryRequest extends Model
{
    protected $table = 'delivery_requests';
    protected $keyType = 'string';
    public $incrementing = false;
}