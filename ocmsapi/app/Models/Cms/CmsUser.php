<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsUser extends Model
{
    use SoftDeletes;

    protected $table = 'cms_user';

    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'username',
        'real_name',
        'avatar',
        'gender',
        'birthday',
        'mobile',
        'email',
        'member_level',
        'points',
        'growth_value',
        'balance',
        'order_count',
        'total_amount',
        'register_source',
        'status',
        'is_verified',
        'last_login_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'user_id' => 'integer',
        'gender' => 'integer',
        'birthday' => 'date',
        'member_level' => 'integer',
        'points' => 'integer',
        'growth_value' => 'integer',
        'balance' => 'decimal:2',
        'order_count' => 'integer',
        'total_amount' => 'decimal:2',
        'status' => 'boolean',
        'is_verified' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function oauths(): HasMany
    {
        return $this->hasMany(UserOauth::class, 'user_id');
    }
}
