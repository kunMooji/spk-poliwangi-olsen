@props([
    // Nama unik tur; dipakai sebagai kunci "sudah dilihat" di localStorage.
    'id',
    // [['target' => selector CSS|null, 'title' => ..., 'body' => ..., 'cta' => ?, 'href' => ?, 'newTab' => ?], ...]
    // Langkah tanpa target tampil di tengah layar. Target yang tidak terlihat
    // (mis. kartu kemajuan yang disembunyikan di HP) dilewati otomatis.
    'steps' => [],
    // Ekspresi Alpine: tur baru dimulai saat ekspresi ini bernilai benar
    // (mis. "$store.wizard.step === 2" untuk langkah wizard tertentu).
    'when' => 'true',
])

{{--
    Panduan langkah demi langkah untuk calon mahasiswa yang belum pernah tes.
    Hanya dirender bila halaman memutuskan penggunanya "baru"; sisanya
    (sekali tampil, posisi, keyboard) diurus Alpine.data('guidedTour') di app.js.
--}}
@php
    // Karakter penghias kartu; yang filenya belum ada di public/images/tour dilewati.
    $mascots = collect(['senang', 'mikir', 'mikir-duduk', 'tertawa'])
        ->filter(fn ($name) => file_exists(public_path("images/tour/{$name}.png")))
        ->mapWithKeys(fn ($name) => [$name => asset("images/tour/{$name}.png")]);
@endphp

<div x-data="guidedTour(@js($id . ':' . auth()->id()), @js(array_values($steps)), @js((object) $mascots->all()))"
     x-effect="if ({{ $when }}) start()"
     @keydown.escape.window="active && finish()"
     @keydown.arrow-right.window="active && next()"
     @keydown.arrow-left.window="active && prev()"
     @resize.window.debounce.150ms="active && show()"
     @scroll.window.passive="active && place()">
    <template x-teleport="body">
        <div x-show="active" x-cloak class="guided-tour fixed inset-0 z-[60]">
            {{-- Lapisan penangkap klik: halaman tidak bisa disentuh selama tur berjalan. --}}
            <div class="absolute inset-0" :class="rect ? '' : 'bg-ink-950/70'" aria-hidden="true"></div>

            {{-- Sorotan: lubang di atas elemen yang sedang dijelaskan. --}}
            <div x-show="rect" class="guided-tour-spot pointer-events-none absolute rounded-2xl ring-2 ring-brand-300"
                 :style="rect && `top:${rect.top}px;left:${rect.left}px;width:${rect.width}px;height:${rect.height}px`"
                 aria-hidden="true"></div>

            <div x-ref="card" role="dialog" aria-modal="true" :aria-labelledby="`${uid}-title`" :aria-describedby="`${uid}-body`" tabindex="-1"
                 class="guided-tour-card absolute w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-black/5 bg-white p-5 shadow-2xl shadow-ink-950/25 focus:outline-none dark:border-white/10 dark:bg-ink-900"
                 :style="cardStyle">
                <div class="flex items-center justify-between gap-3">
                    <p class="font-mono text-xs font-bold tabular-nums text-brand-600 dark:text-brand-300" :class="queue.length > 1 || 'invisible'">
                        <span x-text="index + 1"></span>/<span x-text="queue.length"></span>
                    </p>
                    <button type="button" @click="finish()" class="rounded-lg px-2 py-1 text-xs font-semibold text-ink-500 transition hover:bg-ink-950/5 hover:text-ink-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-porcelain-300/80 dark:hover:bg-white/10 dark:hover:text-white">
                        Lewati panduan
                    </button>
                </div>

                <h2 :id="`${uid}-title`" class="mt-2 text-base font-bold leading-snug tracking-tight text-ink-900 text-balance dark:text-porcelain-50" x-text="current?.title"></h2>
                <p :id="`${uid}-body`" class="mt-1.5 text-sm leading-relaxed text-ink-600 dark:text-porcelain-200/80" x-text="current?.body"></p>

                <div class="mt-3 flex items-end justify-between gap-3">
                    {{-- Karakter kecil di pojok kiri bawah. multiply melebur latar putih
                         gambar ke kartu; di mode gelap diberi alas terang karena multiply
                         akan ikut menggelapkan karakternya. --}}
                    <span x-show="mascot" class="-mb-5 shrink-0 rounded-t-2xl dark:bg-porcelain-100">
                        <img :src="mascot" alt="" aria-hidden="true" draggable="false"
                             class="pointer-events-none block h-20 w-14 select-none object-contain object-bottom mix-blend-multiply">
                    </span>
                    <span class="flex-1"></span>
                    <div class="flex shrink-0 items-center gap-1.5 whitespace-nowrap">
                        <button type="button" x-show="index > 0" @click="prev()"
                                class="rounded-xl px-3 py-2 text-sm font-semibold text-ink-700 transition hover:bg-ink-950/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-porcelain-100 dark:hover:bg-white/10">
                            Kembali
                        </button>
                        <template x-if="isLast && current?.href">
                            <a :href="current.href" @click="finish()" :target="current.newTab ? '_blank' : null" :rel="current.newTab ? 'noopener noreferrer' : null"
                               class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2 text-sm font-bold text-white shadow-lg shadow-brand-600/20 transition hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-ink-900">
                                <span x-text="current.cta || 'Mulai'"></span>
                                <x-heroicon-o-arrow-right class="h-4 w-4" />
                            </a>
                        </template>
                        <button type="button" x-show="!(isLast && current?.href)" @click="next()"
                                class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-ink-900"
                                x-text="isLast ? (current?.cta || 'Mengerti') : 'Lanjut'"></button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
