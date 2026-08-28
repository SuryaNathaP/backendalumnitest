<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'username',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function alumni()
    {
        return $this->hasOne(Alumni::class, 'user_id');
    }

    public function albums()
    {
        return $this->hasMany(Album::class, 'user_id');
    }

    public function artikels()
    {
        return $this->hasMany(Artikel::class, 'user_id');
    }

    public function events()
    {
        return $this->hasMany(Event::class, 'user_id');
    }

    /**
     * Dapatkan URL foto profil yang sinkron dengan data alumni atau inisial nama user.
     */
    public function getProfilePhotoUrlAttribute(): string
    {
        if ($this->alumni && !empty($this->alumni->foto_profil)) {
            return $this->alumni->foto_profil;
        }

        $name = urlencode($this->username ?? 'User');
        return "https://ui-avatars.com/api/?name={$name}&background=6366f1&color=fff&bold=true";
    }

    /**
     * Dapatkan nama tampilan (nama lengkap alumni jika ada, atau username).
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->alumni->nama_lengkap ?? $this->username ?? 'Admin Alumni';
    }
}
