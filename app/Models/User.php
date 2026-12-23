<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;


class User extends Authenticatable
{

    use HasApiTokens,HasFactory, Notifiable;
    
    protected $guarded = ['id'];
    
    protected $hidden = [
        'otp',
        'password',
        'remember_token',
    ];
    
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    
    protected static function booted()
    {
        static::creating(function ($user) {
            $role = $user->role ?: 'user';
    
            if (empty($user->scan_pay_code) && $role === 'user') {
                $user->scan_pay_code = self::newScanPayCode();
            }
        });
    }
    
    public static function newScanPayCode(): string
    {
        do {
            $code = 'zc_' . Str::random(48);
        } while (self::where('scan_pay_code', $code)->exists());
    
        return $code;
    }
    
    public function scanPayPayload(): string
    {
        return 'zapcash://pay?code=' . $this->scan_pay_code . '&v=1';
    }
    
}
