<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Artikel extends Model
{
    use HasFactory;

    protected $table = 'artikels';

    protected $fillable = [
        'user_id',
        'judul',
        'slug',
        'konten',
        'gambar_utama',
        'status',
    ];

    public function getGambarUtamaAttribute(?string $value): string
    {
        return \App\Services\ImageHelper::resolve($value);
    }

    public function setGambarUtamaAttribute(?string $value): void
    {
        $this->attributes['gambar_utama'] = \App\Services\ImageHelper::resolve($value);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
