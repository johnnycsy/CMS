<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImageCompressConfig extends Model
{
    use SoftDeletes;

    protected $table = 'cms_image_compress_config';

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'driver',
        'api_key',
        'api_secret',
        'is_lossless',
        'compression_level',
        'max_width',
        'max_height',
        'output_format',
        'convert_webp',
        'preserve_metadata',
        'status',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_lossless' => 'boolean',
        'compression_level' => 'integer',
        'max_width' => 'integer',
        'max_height' => 'integer',
        'convert_webp' => 'boolean',
        'preserve_metadata' => 'boolean',
        'status' => 'boolean',
    ];
}
