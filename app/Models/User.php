<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nama', 'nomor_hp', 'password', 'role', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Hanya kasir & manajer yang boleh masuk dashboard admin (pelanggan ditolak)
        return in_array($this->role, ['kasir', 'manajer']);
    }

    public function getFilamentName(): string
    {
        return (string) ($this->nama ?? $this->nomor_hp ?? 'User');
    }

    public function isKasir(): bool { return $this->role === 'kasir'; }
    public function isManajer(): bool { return $this->role === 'manajer'; }
    public function isPelanggan(): bool { return $this->role === 'pelanggan'; }
}