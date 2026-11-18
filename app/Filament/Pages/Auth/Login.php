<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('nomor_hp')
            ->label('Nomor HP')
            ->tel()
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'nomor_hp' => $data['nomor_hp'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.nomor_hp' => 'Nomor HP atau password salah.',
        ]);
    }

    public function getTitle(): string
    {
        return 'Login Manajer';
    }

    public function getHeading(): string
    {
        return 'Login Manajer';
    }
}
