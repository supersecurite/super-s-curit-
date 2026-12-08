<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'path',
    'locale',
    'seo_title',
    'seo_description',
    'primary_keyword',
    'related_keywords',
    'search_intent',
    'priority',
    'next_action',
    'metrics_source',
    'average_position',
    'impressions_last_28d',
    'clicks_last_28d',
    'metrics_checked_at',
])]
class SeoPageTarget extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'average_position' => 'decimal:2',
            'impressions_last_28d' => 'integer',
            'clicks_last_28d' => 'integer',
            'metrics_checked_at' => 'date:Y-m-d',
        ];
    }
}
