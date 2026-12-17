<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

class SystemConfig extends Model
{
    protected $table = 'cms_system_config';

    /** @var array<int, string> */
    protected $fillable = [
        'config_group',
        'config_key',
        'config_value',
        'config_type',
        'description',
        'is_system',
        'sort',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_system' => 'boolean',
        'sort' => 'integer',
    ];
}
