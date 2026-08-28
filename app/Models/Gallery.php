<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    use HasFactory;

    protected $table = 'galleries';

    protected $fillable = [
        'album_id',
        'file_url',
        'caption',
    ];

    public function getFileUrlAttribute(?string $value): string
    {
        return \App\Services\ImageHelper::resolve($value);
    }

    public function setFileUrlAttribute(?string $value): void
    {
        $this->attributes['file_url'] = \App\Services\ImageHelper::resolve($value);
    }

    public function album()
    {
        return $this->belongsTo(Album::class, 'album_id');
    }
}
