// Komponen Alpine untuk formulir pesanan multi-ukuran.
// Tiap baris punya kategori produk (Atasan / Bawahan / Terusan) + model pakaian sendiri,
// sehingga kolom dimensi (cm) menyesuaikan kategori. Setelan = baris Atasan + baris Bawahan.
// Model pakaian & varian: pilih dari daftar atau "Lainnya" lalu ketik manual.
// Model manual wajib memakai standar ukuran Custom (tidak ada data standar di MASTER_SIZES).
// Dimensi standar Indonesia / US-EU diambil dari MASTER_SIZES lewat endpoint JSON.
const KOLOM = ['lingkar_dada', 'panjang_baju', 'panjang_lengan', 'lingkar_pinggang', 'lingkar_pinggul', 'panjang_bawahan'];
const MANUAL = '__manual';

const blank = () => ({
    kategori_produk: 'atasan',
    model_pakaian: '',
    model_sel: '',
    standar_ukuran: 'indo',
    ukuran: '',
    varian: '',
    varian_sel: '',
    lingkar_dada: '',
    panjang_baju: '',
    panjang_lengan: '',
    lingkar_pinggang: '',
    lingkar_pinggul: '',
    panjang_bawahan: '',
    jumlah_awal: '',
    options: [],
});

export default (cfg) => {
    const models = cfg.models ?? {};
    const varianCfg = cfg.varian ?? {};
    const defaultVarian = (kategori) => (varianCfg[kategori] ?? [])[0] ?? '';

    /** Selaraskan pilihan dropdown (model_sel / varian_sel) dengan nilai tersimpan; nilai di luar daftar => "Lainnya". */
    const normalize = (r) => {
        const row = { ...blank(), ...r };
        const daftarModel = models[row.kategori_produk] ?? [];
        const daftarVarian = varianCfg[row.kategori_produk] ?? [];
        row.model_sel = row.model_pakaian ? (daftarModel.includes(row.model_pakaian) ? row.model_pakaian : MANUAL) : '';
        row.varian_sel = row.varian ? (daftarVarian.includes(row.varian) ? row.varian : MANUAL) : '';
        return row;
    };

    const baruRow = (kategori) => normalize({ kategori_produk: kategori, varian: defaultVarian(kategori) });

    return {
        url: cfg.url,
        dimensi: cfg.dimensi ?? {},
        models,
        varianCfg,
        bahan: cfg.bahan ?? '',
        warnaUtama: cfg.warnaUtama ?? '',
        warnaKombinasi: cfg.warnaKombinasi ?? '',
        jenisPesanan: cfg.jenisPesanan ?? 'po_penuh',
        rows: (cfg.sizes && cfg.sizes.length ? cfg.sizes.map(normalize) : [baruRow('atasan')]),

        get total() {
            return this.rows.reduce((t, r) => t + (parseInt(r.jumlah_awal) || 0), 0);
        },

        /** Kolom dimensi yang tampil untuk kategori baris ini. */
        fields(row) {
            const meta = this.dimensi[row.kategori_produk] ?? {};
            return Object.keys(meta).map((kolom) => ({ kolom, label: meta[kolom].label, wajib: meta[kolom].wajib }));
        },

        modelList(row) {
            return this.models[row.kategori_produk] ?? [];
        },

        varianList(row) {
            return this.varianCfg[row.kategori_produk] ?? [];
        },

        isManualModel(row) {
            return row.model_sel === MANUAL;
        },

        async init() {
            for (const row of this.rows) {
                await this.loadOptions(row);
            }
        },

        add() {
            this.rows.push(baruRow('atasan'));
        },

        /** Menambah baris Bawahan untuk pesanan Setelan (Atasan + Bawahan dalam satu pesanan). */
        addBawahan() {
            this.rows.push(baruRow('bawahan'));
        },

        remove(index) {
            if (this.rows.length > 1) this.rows.splice(index, 1);
        },

        async loadOptions(row) {
            row.options = [];
            if (row.standar_ukuran === 'custom' || !row.model_pakaian) return;
            const query = new URLSearchParams({
                kategori_produk: row.kategori_produk,
                jenis_produk: row.model_pakaian,
                standar_ukuran: row.standar_ukuran,
            });
            try {
                const res = await fetch(`${this.url}?${query}`, { headers: { Accept: 'application/json' } });
                row.options = res.ok ? await res.json() : [];
            } catch (e) {
                row.options = [];
            }
        },

        resetDims(row) {
            KOLOM.forEach((k) => (row[k] = ''));
        },

        async changeKategori(row) {
            row.model_pakaian = '';
            row.model_sel = '';
            row.varian = defaultVarian(row.kategori_produk);
            row.varian_sel = row.varian;
            row.ukuran = row.standar_ukuran === 'custom' ? 'Custom' : '';
            this.resetDims(row);
            row.options = [];
        },

        /** Dropdown model berubah: "Lainnya" => ketik manual + standar ukuran dikunci ke Custom. */
        async onModel(row) {
            if (row.model_sel === MANUAL) {
                row.model_pakaian = '';
                row.standar_ukuran = 'custom';
                row.ukuran = 'Custom';
                this.resetDims(row);
                row.options = [];
                return;
            }
            row.model_pakaian = row.model_sel;
            await this.changeModel(row);
        },

        /** Dropdown varian berubah: "Lainnya" => ketik manual. */
        onVarian(row) {
            row.varian = row.varian_sel === MANUAL ? '' : row.varian_sel;
        },

        async changeModel(row) {
            if (row.standar_ukuran !== 'custom') {
                row.ukuran = '';
                this.resetDims(row);
            }
            await this.loadOptions(row);
        },

        async changeStandar(row) {
            if (this.isManualModel(row)) row.standar_ukuran = 'custom'; // model manual tidak punya ukuran standar
            this.resetDims(row);
            row.ukuran = row.standar_ukuran === 'custom' ? 'Custom' : '';
            await this.loadOptions(row);
        },

        pick(row) {
            const o = row.options.find((x) => x.nama_ukuran === row.ukuran);
            if (!o) return this.resetDims(row);
            KOLOM.forEach((k) => (row[k] = o[k] ?? ''));
        },
    };
};