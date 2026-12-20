<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawalRequest extends Model
{
    protected $table = 'withdrawal_requests';

    protected $keyType = 'string';

    public $incrementing = false;

    const UPDATED_AT = null;

    protected $fillable = ['status', 'processed_at', 'approved_at', 'reviewed_at', 'reviewed_by', 'review_note', 'payout_reference'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'created_at' => 'datetime', 'approved_at' => 'datetime', 'processed_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function driver()
    {
        return $this->belongsTo(Profile::class, 'driver_id', 'id');
    }
}
