<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $table = 'profiles';

    protected $keyType = 'string';

    public $incrementing = false;

    const UPDATED_AT = null;

    protected $fillable = ['role', 'is_active'];

    protected function casts(): array
    {
        return ['role' => 'integer', 'is_active' => 'boolean'];
    }
}
