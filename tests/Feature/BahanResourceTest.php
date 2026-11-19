<?php

namespace Tests\Feature;

use App\Filament\Resources\Bahans\Pages\CreateBahan;
use App\Filament\Resources\Bahans\Pages\EditBahan;
use App\Filament\Resources\Bahans\Pages\ListBahans;
use App\Models\Bahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BahanResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_an_ingredient_with_initial_stock(): void
    {
        $this->actingAs($this->createManager());

        Livewire::test(CreateBahan::class)
            ->fillForm([
                'kode' => 'BH-001',
                'nama_bahan' => 'Biji kopi',
                'satuan_dasar' => 'g',
                'stok_saat_ini' => 100,
                'batas_minimum' => 20,
                'harga_terbaru' => 12.5,
                'tanggal_update_harga' => '2026-11-18 10:00:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('bahan', [
            'kode' => 'BH-001',
            'nama_bahan' => 'Biji kopi',
            'stok_saat_ini' => 100,
        ]);
    }

    public function test_ingredient_stock_is_unchanged_when_edit_form_submits_a_stock_value(): void
    {
        $this->actingAs($this->createManager());
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu UHT',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 300,
            'batas_minimum' => 50,
            'harga_terbaru' => 2.5,
        ]);

        Livewire::test(EditBahan::class, ['record' => $bahan->getKey()])
            ->fillForm([
                'nama_bahan' => 'Susu UHT Premium',
                'stok_saat_ini' => 0,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('bahan', [
            'id' => $bahan->getKey(),
            'nama_bahan' => 'Susu UHT Premium',
            'stok_saat_ini' => 300,
        ]);
    }

    public function test_ingredient_table_marks_at_minimum_stock_as_thinning(): void
    {
        $this->actingAs($this->createManager());
        $menipis = Bahan::create([
            'nama_bahan' => 'Gula',
            'satuan_dasar' => 'g',
            'stok_saat_ini' => 10,
            'batas_minimum' => 10,
            'harga_terbaru' => 1,
        ]);
        $aman = Bahan::create([
            'nama_bahan' => 'Garam',
            'satuan_dasar' => 'g',
            'stok_saat_ini' => 11,
            'batas_minimum' => 10,
            'harga_terbaru' => 1,
        ]);

        Livewire::test(ListBahans::class)
            ->assertTableColumnStateSet('status_stok', 'Menipis', record: $menipis)
            ->assertTableColumnStateSet('status_stok', 'Aman', record: $aman);
    }

    private function createManager(): User
    {
        return User::create([
            'nama' => 'Manajer',
            'nomor_hp' => '081234567899',
            'password' => 'password-manager',
            'role' => 'manajer',
        ]);
    }
}
