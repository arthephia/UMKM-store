{{-- Pilihan warna & ukuran. Dipakai di dalam komponen Alpine yang memakai pickerState (productPage / quickView). --}}
<div>
    <div x-show="colors.length" x-cloak class="mt-8">
        <p class="text-sm font-medium text-ink">Color <span class="font-normal text-ink/70" x-text="color ? '/ ' + color : ''"></span></p>
        <div class="mt-3 flex flex-wrap gap-3" role="radiogroup" aria-label="Warna">
            <template x-for="c in colors" :key="c">
                <button type="button" role="radio" @click="pick('warna', c)" :aria-checked="color === c"
                        :class="[color === c ? 'bg-surface ring-1 ring-ink' : 'bg-white hover:bg-surface', !available('warna', c) && 'text-ink/40 line-through']"
                        class="h-11 min-w-[110px] px-4 text-left text-xs text-ink transition">
                    <span x-text="color === c ? '●' : '○'" class="mr-2"></span><span x-text="c"></span>
                </button>
            </template>
        </div>
    </div>

    <div x-show="sizes.length" x-cloak class="mt-6">
        <p class="text-sm font-medium text-ink">Size <span class="font-normal text-ink/70" x-text="size ? '/ ' + size : ''"></span></p>
        <div class="mt-3 flex flex-wrap gap-3" role="radiogroup" aria-label="Ukuran">
            <template x-for="s in sizes" :key="s">
                <button type="button" role="radio" @click="pick('ukuran', s)" :aria-checked="size === s"
                        :class="[size === s ? 'bg-surface ring-1 ring-ink' : 'bg-white hover:bg-surface', !available('ukuran', s) && 'text-ink/40 line-through']"
                        class="h-11 min-w-[72px] px-4 text-left text-xs text-ink transition" x-text="s"></button>
            </template>
        </div>
    </div>
</div>
