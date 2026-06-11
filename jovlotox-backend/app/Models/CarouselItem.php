<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarouselItem extends Model
{
    protected $fillable = [
        'headline', 'highlight_word', 'subtext', 'badge_text',
        'media_type', 'media_path', 'media_url',
        'display_order', 'is_active', 'created_by',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public static function reorder(array $orderedIds): void
    {
        foreach ($orderedIds as $position => $id) {
            static::where('id', $id)->update(['display_order' => $position + 1]);
        }
    }
}
