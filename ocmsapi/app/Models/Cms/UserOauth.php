<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserOauth extends Model
{
    protected $table = 'cms_user_oauth';

    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'provider',
        'openid',
        'unionid',
        'nickname',
        'avatar',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'scope',
        'status',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'user_id' => 'integer',
        'token_expires_at' => 'datetime',
        'status' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(CmsUser::class, 'user_id');
    }
}
