// Komponen Alpine untuk formulir pesanan multi-ukuran.
// Dimensi (cm) standar Indonesia / US-EU diambil dari MASTER_SIZES lewat endpoint JSON.
const blank = () => ({
    standar_ukuran: 'indo',
    ukuran: '',
    varian: 'Lengan Pendek',
    lingkar_dada: '',
    panjang_baju: '',
    panjang_lengan: '',
    jumlah_awal: '',
    options: [],
});

export default (cfg) => ({
    url: cfg.url,
    jenisProduk: cfg.jenisProduk ?? '',
    bahan: cfg.bahan ?? '',
    warnaUtama: cfg.warnaUtama ?? '',
    warnaKombinasi: cfg.warnaKombinasi ?? '',
    jenisPesanan: cfg.jenisPesanan ?? 'po_penuh',
    rows: (cfg.sizes && cfg.sizes.length ? cfg.sizes : [blank()]).map((r) => ({ ...blank(), ...r })),

    get total() {
        return this.rows.reduce((t, r) => t + (parseInt(r.jumlah_awal) || 0), 0);
    },

    async init() {
        for (const row of this.rows) {
            await this.loadOptions(row);
        }
    },

    add() {
        const row = blank();
        this.rows.push(row);
        this.loadOptions(row);
    },

    remove(index) {
        if (this.rows.length > 1) this.rows.splice(index, 1);
    },

    async loadOptions(row) {
        row.options = [];
        if (row.standar_ukuran === 'custom' || !this.jenisProduk) return;
        const query = new URLSearchParams({
            jenis_produk: this.jenisProduk,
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
        row.lingkar_dada = '';
        row.panjang_baju = '';
        row.panjang_lengan = '';
    },

    async changeStandar(row) {
        this.resetDims(row);
        row.ukuran = row.standar_ukuran === 'custom' ? 'Custom' : '';
        await this.loadOptions(row);
    },

    async changeProduk() {
        for (const row of this.rows) {
            if (row.standar_ukuran !== 'custom') {
                row.ukuran = '';
                this.resetDims(row);
            }
            await this.loadOptions(row);
        }
    },

    pick(row) {
        const o = row.options.find((x) => x.nama_ukuran === row.ukuran);
        if (!o) return this.resetDims(row);
        row.lingkar_dada = o.lingkar_dada ?? '';
        row.panjang_baju = o.panjang_baju ?? '';
        row.panjang_lengan = o.panjang_lengan ?? '';
    },
});