<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $table = 'events';

    protected $fillable = [
        'user_id',
        'nama_event',
        'deskripsi',
        'tanggal_mulai',
        'tanggal_selesai',
        'lokasi',
        'banner_image',
    ];

    protected $casts = [
        'tanggal_mulai' => 'datetime',
        'tanggal_selesai' => 'datetime',
    ];

    public function getBannerImageAttribute(?string $value): string
    {
        return \App\Services\ImageHelper::resolve($value);
    }

    public function setBannerImageAttribute(?string $value): void
    {
        $this->attributes['banner_image'] = \App\Services\ImageHelper::resolve($value);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
