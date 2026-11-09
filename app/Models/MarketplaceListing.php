<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MarketplaceListing extends Model
{
    protected $table = 'marketplace_listings';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;
}