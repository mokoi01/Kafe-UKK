<x-filament-widgets::widget>
    <div class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-stone-950 via-amber-950 to-neutral-900 px-6 py-7 text-white shadow-lg ring-1 ring-amber-900/30 sm:px-8 sm:py-9">
        <div aria-hidden="true" class="absolute -right-12 -top-20 -z-10 size-64 rounded-full bg-amber-400/15 blur-2xl"></div>
        <div aria-hidden="true" class="absolute -bottom-28 right-1/3 -z-10 size-56 rounded-full bg-orange-500/10 blur-2xl"></div>

        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl space-y-3">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-amber-300">
                    Kedai Kopi Senja
                </p>
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
                    Dashboard
                </h1>
                <p class="max-w-xl text-sm leading-6 text-stone-300 sm:text-base">
                    Penjualan, pesanan, dan persediaan kedai hari ini dalam satu tampilan.
                </p>
            </div>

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