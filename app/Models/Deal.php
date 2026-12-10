<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Deal extends Model
{
    protected $fillable = [
        'property_id', 'original_price', 'asking_price', 'deal_type',
        'description', 'expires_at', 'is_featured', 'is_published',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'is_featured' => 'boolean', 'is_published' => 'boolean'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_deals')->withTimestamps();
    }
}
