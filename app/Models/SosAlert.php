<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SosAlert extends Model
{
    protected $table = 'sos_alerts';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;
    protected $fillable = ['resolved', 'resolved_at'];

    public function user()
    {
        return $this->belongsTo(Profile::class, 'triggered_by', 'id');
    }
}