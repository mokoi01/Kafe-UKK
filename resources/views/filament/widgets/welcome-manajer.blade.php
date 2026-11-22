<x-filament-widgets::widget>
            <div class="flex flex-wrap gap-3">
                <a
                    href="{{ route('filament.manajer.pages.laporan-manajer') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-semibold text-stone-950 shadow-sm transition hover:bg-amber-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                >
                    Lihat laporan
                </a>
                <a
                    href="{{ route('filament.manajer.resources.bahans.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-white/20 bg-white/5 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                >
                    Kelola persediaan
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>