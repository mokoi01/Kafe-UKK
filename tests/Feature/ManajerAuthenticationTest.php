<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\ManajerProfile;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ManajerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_log_in_using_a_phone_number(): void
    {
        $user = $this->createUser('manajer', '081234567890');

        Livewire::test(Login::class)
            ->fillForm([
                'nomor_hp' => '081234567890',
                'password' => 'password-manager',
            ])
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_manager_can_open_profile_to_change_password(): void
    {
        $user = $this->createUser('manajer', '081234567891');

        $this->actingAs($user)
            ->get('/manajer/profile')
            ->assertOk();

        Livewire::test(ManajerProfile::class)
            ->fillForm([
                'currentPassword' => 'password-manager',
                'password' => 'password-manager-new',
                'passwordConfirmation' => 'password-manager-new',
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('password-manager-new', $user->fresh()->password));
    }

    public function test_only_managers_can_access_the_manager_panel(): void
    {
        $manager = $this->createUser('manajer', '081234567892');
        $cashier = $this->createUser('kasir', '081234567893');
        $customer = $this->createUser('pelanggan', '081234567894');

        $this->actingAs($manager)->get('/manajer')->assertOk();
        $this->actingAs($cashier)->get('/manajer')->assertForbidden();
        $this->actingAs($customer)->get('/manajer')->assertForbidden();
    }

    public function test_manager_cannot_create_or_update_orders(): void
    {
        $manager = $this->createUser('manajer', '081234567895');
        $pesanan = Pesanan::create([
            'nomor_pesanan' => 'PSN-TEST-001',
            'nomor_meja' => 1,
            'status' => 'Baru',
            'metode_bayar' => 'Tunai',
            'subtotal' => 10000,
            'service_charge' => 500,
            'pajak' => 1050,
            'total_akhir' => 11550,
        ]);

        $this->actingAs($manager)->get('/kasir/pesanan/buat')->assertForbidden();
        $this->post('/kasir/pesanan', [])->assertForbidden();
        $this->patch("/kasir/pesanan/{$pesanan->id}/status", ['status' => 'Diproses'])->assertForbidden();

        $this->assertSame('Baru', $pesanan->fresh()->status);
        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_manager_login_page_uses_phone_instead_of_email(): void
    {
        $this->get('/manajer/login')
            ->assertOk()
            ->assertSee('Nomor HP')
            ->assertDontSee('Email');
    }

    private function createUser(string $role, string $phoneNumber): User
    {
        return User::create([
            'nama' => ucfirst($role),
            'nomor_hp' => $phoneNumber,
            'password' => 'password-manager',
            'role' => $role,
        ]);
    }
}
