<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DriverApplication extends Model
{
    protected $table = 'driver_applications';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;
    protected $fillable = ['status'];

    public function profile()
    {
        return $this->belongsTo(Profile::class, 'user_id', 'id');
    }
}