<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class RoomImage extends Model
{
    protected $fillable = ['image_path', 'thumbnail_path'];

    public function url(bool $thumbnail = false): string
    {
        $path = $thumbnail ? $this->thumbnail_path : $this->image_path;
        $disk = config('filesystems.room_photos_disk');

        return $disk === 'public'
            ? asset('storage/'.$path)
            : Storage::disk($disk)->temporaryUrl($path, now()->addMinutes(30));
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
