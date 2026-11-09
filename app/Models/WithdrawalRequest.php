<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WithdrawalRequest extends Model
{
    protected $table = 'withdrawal_requests';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;
    protected $fillable = ['status', 'processed_at'];

    public function driver()
    {
        return $this->belongsTo(Profile::class, 'driver_id', 'id');
    }
}