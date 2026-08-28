<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Album extends Model
{
    use HasFactory;

    protected $table = 'albums';

    protected $fillable = [
        'user_id',
        'nama_album',
        'deskripsi',
        'cover_image',
    ];

    public function getCoverImageAttribute(?string $value): string
    {
        return \App\Services\ImageHelper::resolve($value);
    }

    public function setCoverImageAttribute(?string $value): void
    {
        $this->attributes['cover_image'] = \App\Services\ImageHelper::resolve($value);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function galleries()
    {
        return $this->hasMany(Gallery::class, 'album_id');
    }
}
