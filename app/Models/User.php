<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'role',
        'active',
        'avatar_path',
        'ui_color',
        'ui_color_2',
        'ui_grad_deg',
        'ui_font',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    /** Admin UI fonts (legacy UserModel::ALLOWED_FONTS), loaded from Google Fonts. '' = default font. */
    public const ALLOWED_FONTS = [
        'Poppins', 'Montserrat', 'Inter', 'Roboto', 'Lato',
        'Nunito', 'Open Sans', 'Raleway', 'DM Sans', 'Bebas Neue',
    ];

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr((string) ($this->name ?: $this->username), 0, 1));
    }

    /** Topbar/table gradient from the user's theme (legacy header.php), or null for the default look. */
    public function themeGradient(): ?string
    {
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $this->ui_color)) {
            return null;
        }
        $color2 = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $this->ui_color_2) ? $this->ui_color_2 : '#1a1a2e';
        $deg = max(0, min(360, (int) ($this->ui_grad_deg ?? 135)));

        return "linear-gradient({$deg}deg,{$this->ui_color} 0%,{$color2} 100%)";
    }

    public function themeFont(): ?string
    {
        return in_array($this->ui_font, self::ALLOWED_FONTS, true) ? $this->ui_font : null;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\AdminResetPassword($token));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
