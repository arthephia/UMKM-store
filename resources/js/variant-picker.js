/*
 | Logika pemilihan varian (warna/ukuran -> SKU & stok) yang dipakai halaman produk dan modal Quick View.
 | Stok di sini hanya untuk tampilan; validasi final selalu dilakukan server (CartService).
 */

/** Gabungkan dua objek sambil mempertahankan getter (spread akan mengeksekusi getter). */
function extend(base, extra) {
    const target = {};
    Object.defineProperties(target, Object.getOwnPropertyDescriptors(base));
    Object.defineProperties(target, Object.getOwnPropertyDescriptors(extra));
    return target;
}

export function pickerState(variants = []) {
    return {
        variants,
        color: null,
        size: null,

        selectFirst() {
            const first = this.variants.find((v) => v.stok > 0) || this.variants[0];
            this.color = first ? first.warna : null;
            this.size = first ? first.ukuran : null;
        },

        get colors() {
            return [...new Set(this.variants.map((v) => v.warna).filter(Boolean))];
        },
        get sizes() {
            return [...new Set(this.variants.map((v) => v.ukuran).filter(Boolean))];
        },
        get current() {
            return this.variants.find((v) => v.warna === this.color && v.ukuran === this.size) || null;
        },
        get status() {
            const v = this.current;
            if (!v || v.stok <= 0) return 'out';
            return v.stok <= v.alert ? 'low' : 'in';
        },
        get canAdd() {
            return !!this.current && this.current.stok > 0;
        },

        /** Opsi tersedia bila ada varian ber-stok dengan nilai itu (dikombinasikan dengan pilihan lain saat ini). */
        available(field, value) {
            return this.variants.some(
                (v) =>
                    v.stok > 0 &&
                    v[field] === value &&
                    (field === 'warna' ? v.ukuran === this.size : v.warna === this.color),
            );
        },

        pick(field, value) {
            if (field === 'warna') this.color = value;
            else this.size = value;

            // Kombinasi tidak ada: pindah ke varian terdekat yang memiliki nilai yang baru dipilih.
            if (!this.current) {
                const alt =
                    this.variants.find((v) => v[field] === value && v.stok > 0) ||
                    this.variants.find((v) => v[field] === value);
                if (alt) {
                    this.color = alt.warna;
                    this.size = alt.ukuran;
                }
            }
        },
    };
}

/** Pesan WhatsApp otomatis: nama produk + varian terpilih (+ SKU). */
export function buildWhatsappUrl(base, storeName, productName, variant) {
    if (!base) return null;
    let message = `Halo ${storeName}, saya ingin bertanya tentang ${productName}`;
    if (variant) {
        const label = [variant.warna, variant.ukuran].filter(Boolean).join(' / ');
        message += label ? ` (varian: ${label}, SKU: ${variant.sku})` : ` (SKU: ${variant.sku})`;
    }
    return base + encodeURIComponent(message + '.');
}

/** Halaman detail produk: galeri + varian + video. */
export function productPage(cfg) {
    return extend(pickerState(cfg.variants), {
        images: cfg.images,
        active: 0,
        video: false,
        storeName: cfg.storeName,
        productName: cfg.productName,
        waBase: cfg.waBase,
        init() {
            this.selectFirst();
        },
        get waUrl() {
            return buildWhatsappUrl(this.waBase, this.storeName, this.productName, this.current);
        },
    });
}

/** Modal Quick View (satu instance per halaman, dibuka lewat event `quick-view`). */
export function quickView(cfg) {
    return extend(pickerState([]), {
        open: false,
        product: null,
        storeName: cfg.storeName,
        waBase: cfg.waBase,
        show(product) {
            this.product = product;
            this.variants = product.variants;
            this.selectFirst();
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
        },
        get waUrl() {
            return this.product
                ? buildWhatsappUrl(this.waBase, this.storeName, this.product.name, this.current)
                : null;
        },
    });
}
