<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MarketplaceOrder extends Model
{
    protected $table = 'marketplace_orders';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;
}