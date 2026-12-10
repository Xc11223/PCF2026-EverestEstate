<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PropertyTour extends Model
{
    protected $fillable = ['property_id', 'external_url', 'floor_plan_image', 'initial_scene', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(PropertyTourScene::class, 'tour_id')->orderBy('position');
    }
}
