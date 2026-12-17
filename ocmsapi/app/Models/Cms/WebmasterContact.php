<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

class WebmasterContact extends Model
{
    protected $table = 'cms_webmaster_contact';

    /** @var array<int, string> */
    protected $fillable = [
        'contact_type',
        'contact_value',
        'label',
        'qrcode',
        'sort',
        'is_show',
        'status',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'sort' => 'integer',
        'is_show' => 'boolean',
        'status' => 'boolean',
    ];
}
