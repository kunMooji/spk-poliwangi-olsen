{{--
    Dropdown dengan kolom cari, pengganti <select> yang daftarnya panjang.
    Kolom cari baru muncul bila pilihan lebih dari 4.

    options     : ekspresi JS berisi array { value, label, group? } (dibaca dari scope induk).
                  Bila ada `group`, pilihan tampil sebagai akordeon per kelompok;
                  pencarian juga mencocokkan nama kelompok dan membuka semua yang cocok.
    placeholder : ekspresi JS untuk teks saat kosong
    disabled    : ekspresi JS
    name        : bila diisi, nilai ikut terkirim lewat input tersembunyi
    reset       : kosongkan lagi setelah memilih (dipakai sebagai tombol "tambah")
    Memancarkan event `picked` berisi { value, label } yang dipilih.
--}}
@props(['id', 'options', 'name' => null, 'placeholder' => "'— Pilih —'", 'disabled' => 'false', 'reset' => false])

<div x-data="{ open: false, query: '', value: '', items: [], expanded: [],
              get matches() {
                  const q = this.query.trim().toLowerCase();
                  return q ? this.items.filter((item) => (item.label + ' ' + (item.group ?? '')).toLowerCase().includes(q)) : this.items;
              },
              get grouped() {
                  return this.items.some((item) => item.group);
              },
              get sections() {
                  const sections = [];
                  this.matches.forEach((item) => {
                      const last = sections[sections.length - 1];
                      last?.name === item.group ? last.items.push(item) : sections.push({ name: item.group, items: [item] });
                  });
                  return sections;
              },
              isExpanded(name) {
                  return this.query.trim() !== '' || this.expanded.includes(name);
              },
              toggle(name) {
                  this.expanded = this.expanded.includes(name) ? this.expanded.filter((n) => n !== name) : [...this.expanded, name];
              },
              revealSelected() {
                  const group = this.items.find((item) => String(item.value) === String(this.value))?.group;
                  this.expanded = group ? [group] : [];
              },
              get selectedLabel() {
                  return this.items.find((item) => String(item.value) === String(this.value))?.label ?? '';
              },
              choose(item) {
                  this.value = {{ $reset ? "''" : 'item.value' }};
                  this.open = false;
                  this.query = '';
                  this.$dispatch('picked', item);
                  this.$nextTick(() => this.$refs.trigger.focus());
              } }"
     x-modelable="value"
     x-effect="items = ({{ $options }})"
     @click.outside="open = false"
     @keydown.escape.stop="open = false"
     {{ $attributes->merge(['class' => 'relative']) }}>
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value">
    @endif

    <button type="button" id="{{ $id }}" x-ref="trigger"
            @click="open = ! open; if (open) { revealSelected(); $nextTick(() => $refs.search?.focus()) }"
            :disabled="{{ $disabled }}"
            :aria-expanded="open"
            class="flex w-full items-center justify-between gap-3 rounded-lg border border-black/10 bg-white px-3 py-2 text-left text-sm shadow-sm transition focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 dark:border-white/15 dark:bg-ink-900 dark:text-porcelain-100 dark:disabled:bg-gray-800">
        <span class="truncate" :class="selectedLabel ? 'text-gray-900 dark:text-gray-100' : 'text-gray-500'"
              x-text="selectedLabel || ({{ $placeholder }})"></span>
        <x-heroicon-o-chevron-down class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200" ::class="open && 'rotate-180'" />
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="absolute inset-x-0 z-30 mt-1 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg shadow-ink-950/10 dark:border-white/10 dark:bg-ink-900">
        <template x-if="items.length > 4">
            <div class="border-b border-gray-100 p-2 dark:border-white/10">
                <input type="search" x-ref="search" x-model="query" placeholder="Cari…" aria-label="Cari pilihan"
                       @keydown.enter.prevent="matches[0] && choose(matches[0])"
                       class="block w-full rounded-lg border-black/10 text-sm focus:border-brand-500 focus:ring-brand-500 dark:border-white/15 dark:bg-ink-950 dark:text-porcelain-100">
            </div>
        </template>

        <ul x-show="! grouped" class="max-h-60 space-y-0.5 overflow-y-auto p-1.5">
            <template x-for="item in matches" :key="item.value">
                <li>
                    <button type="button" @click="choose(item)"
                            class="w-full rounded-lg px-3 py-2 text-left text-sm transition"
                            :class="String(item.value) === String(value)
                                ? 'bg-brand-600 font-medium text-white'
                                : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/10'"
                            x-text="item.label"></button>
                </li>
            </template>
            <li x-show="matches.length === 0" class="px-3 py-2 text-sm text-gray-400">Tidak ditemukan.</li>
        </ul>

        <div x-show="grouped" class="max-h-80 overflow-y-auto overscroll-contain p-1.5">
            <template x-for="section in sections" :key="section.name">
                <div>
                    <button type="button" @click="toggle(section.name)" :aria-expanded="isExpanded(section.name)"
                            class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-semibold text-gray-900 transition hover:bg-gray-50 dark:text-gray-100 dark:hover:bg-white/10">
                        <span x-text="section.name"></span>
                        <span class="flex shrink-0 items-center gap-2 text-xs font-medium tabular-nums text-gray-400">
                            <span x-text="section.items.length"></span>
                            <x-heroicon-o-chevron-down class="h-4 w-4 transition-transform duration-200" ::class="isExpanded(section.name) && 'rotate-180'" />
                        </span>
                    </button>
                    <ul x-show="isExpanded(section.name)" class="mb-1 ml-3 space-y-0.5 border-l border-gray-100 pl-2 dark:border-white/10">
                        <template x-for="item in section.items" :key="item.value">
                            <li>
                                <button type="button" @click="choose(item)"
                                        class="w-full rounded-lg px-3 py-2 text-left text-sm transition"
                                        :class="String(item.value) === String(value)
                                            ? 'bg-brand-600 font-medium text-white'
                                            : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/10'"
                                        x-text="item.label"></button>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>
            <p x-show="matches.length === 0" class="px-3 py-2 text-sm text-gray-400">Tidak ditemukan.</p>
        </div>
    </div>
</div>
