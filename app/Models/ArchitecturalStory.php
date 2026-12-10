<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchitecturalStory extends Model
{
    protected $fillable = [
        'property_id', 'title', 'slug', 'eyebrow', 'excerpt', 'body',
        'cover_image', 'architect', 'is_published',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
