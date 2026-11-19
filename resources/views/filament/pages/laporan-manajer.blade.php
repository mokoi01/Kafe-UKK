<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section heading="Filter Periode">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                <label class="grid gap-1 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Dari tanggal
                    <input
                        type="date"
                        wire:model="dariTanggal"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                    >
                    @error('dariTanggal')
                        <span class="text-sm text-danger-600">{{ $message }}</span>
                    @enderror
                </label>

                <label class="grid gap-1 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Sampai tanggal
                    <input
                        type="date"
                        wire:model="sampaiTanggal"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                    >
                    @error('sampaiTanggal')
                        <span class="text-sm text-danger-600">{{ $message }}</span>
                    @enderror
                </label>

                <x-filament::button wire:click="applyFilters">
                    Terapkan Filter
                </x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section heading="Penjualan per Menu">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="px-3 py-2 font-semibold">Menu</th>
                            <th class="px-3 py-2 font-semibold">Porsi terjual</th>
                            <th class="px-3 py-2 font-semibold">Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penjualanPerMenu as $penjualan)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-3 py-2">{{ $penjualan->menu?->nama_menu ?? 'Menu dihapus' }}</td>
                                <td class="px-3 py-2">{{ number_format((int) $penjualan->jumlah_terjual, 0, ',', '.') }}</td>
                                <td class="px-3 py-2">Rp {{ number_format((float) $penjualan->total_omzet, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-3 py-4 text-center text-gray-500">Belum ada penjualan selesai pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="Bahan Menipis">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="px-3 py-2 font-semibold">Bahan</th>
                            <th class="px-3 py-2 font-semibold">Stok saat ini</th>
                            <th class="px-3 py-2 font-semibold">Batas minimum</th>
                            <th class="px-3 py-2 font-semibold">Satuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($bahanMenipis as $bahan)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-3 py-2">{{ $bahan->nama_bahan }}</td>
                                <td class="px-3 py-2">{{ number_format((float) $bahan->stok_saat_ini, 4, ',', '.') }}</td>
                                <td class="px-3 py-2">{{ number_format((float) $bahan->batas_minimum, 4, ',', '.') }}</td>
                                <td class="px-3 py-2">{{ $bahan->satuan_dasar }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-4 text-center text-gray-500">Tidak ada bahan yang menipis.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="HPP dan Margin Menu Aktif">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="px-3 py-2 font-semibold">Menu</th>
                            <th class="px-3 py-2 font-semibold">Harga jual</th>
                            <th class="px-3 py-2 font-semibold">HPP terkini</th>
                            <th class="px-3 py-2 font-semibold">Margin</th>
                            <th class="px-3 py-2 font-semibold">Margin (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($hppMarginMenu as $menu)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-3 py-2">{{ $menu->nama_menu }}</td>
                                <td class="px-3 py-2">Rp {{ number_format((float) $menu->harga_jual, 2, ',', '.') }}</td>
                                <td class="px-3 py-2">Rp {{ number_format($menu->hpp, 2, ',', '.') }}</td>
                                <td class="px-3 py-2">Rp {{ number_format($menu->margin_rp, 2, ',', '.') }}</td>
                                <td class="px-3 py-2">{{ number_format($menu->margin_persen, 2, ',', '.') }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada menu aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
