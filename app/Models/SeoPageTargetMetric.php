<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'seo_page_target_id',
    'source',
    'checked_at',
    'average_position',
    'impressions_last_28d',
    'clicks_last_28d',
])]
class SeoPageTargetMetric extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'checked_at' => 'date:Y-m-d',
            'average_position' => 'decimal:2',
            'impressions_last_28d' => 'integer',
            'clicks_last_28d' => 'integer',
        ];
    }
}
