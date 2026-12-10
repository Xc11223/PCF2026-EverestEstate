<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyTourScene extends Model
{
    protected $fillable = ['tour_id', 'name', 'image', 'yaw', 'pitch', 'hfov', 'position'];

    protected function casts(): array
    {
        return ['yaw' => 'float', 'pitch' => 'float', 'hfov' => 'integer'];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(PropertyTour::class, 'tour_id');
    }
}
