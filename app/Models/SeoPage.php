<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;

class SeoPage extends Model
{
    protected $fillable = [
        'page_key',
        'label',
        'title',
        'description',
        'canonical_url',
        'og_image',
        'is_indexable',
    ];

    protected function casts(): array
    {
        return ['is_indexable' => 'boolean'];
    }
}
