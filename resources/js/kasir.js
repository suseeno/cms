import Alpine from 'alpinejs';

const rp = new Intl.NumberFormat('id-ID');

Alpine.data('kasir', (awal) => ({
    produk: awal.produk, pajakPersen: awal.pajak, cari: '', kategori: null, item: [], diskon: 0, metode: 'tunai', dibayar: 0, nama: '', telepon: '', tempo: '',
    bayar: false, kirim: false, pesan: '', kunci: null, hasil: null, riwayat: null, keranjangBuka: false,

    init() {
        try { this.item = (JSON.parse(localStorage.getItem('kasir')) || []).filter((i) => this.ambil(i.id)); } catch { this.item = []; }
        this.$watch('item', (v) => { try { localStorage.setItem('kasir', JSON.stringify(v)); } catch { /* penyimpanan penuh */ } });
    },
    rupiah: (n) => (n < 0 ? '-' : '') + 'Rp' + rp.format(Math.abs(n)),
    /** Harga satuan, termasuk harga grosir bila jumlahnya cukup. */
    harga: (p, n) => (p.grosir && p.min && n >= p.min ? p.grosir : p.harga),
    /** Sisa stok untuk satuan ini setelah dikurangi satuan lain dari produk yang sama di keranjang. */
    sisa(p) {
        if (p.stok === null) return Infinity;
        const lain = this.baris.filter((i) => i.p.produk === p.produk && i.id !== p.id).reduce((n, i) => n + i.jumlah * i.p.isi, 0);
        return Math.max(0, Math.floor((p.stok - lain) / p.isi));
    },
    habis(p) { this.kabar(`Stok ${p.nama} tidak cukup. Tersisa ${p.stok} ${p.dasar}.`); },
    ambil(id) { return this.produk.find((p) => p.id === id); },
    get tampil() {
        const c = this.cari.trim().toLowerCase();
        return this.produk.filter((p) => (!this.kategori || p.kategori === this.kategori) && (!c || p.nama.toLowerCase().includes(c) || (p.sku || '').toLowerCase().includes(c))).slice(0, 120);
    },
    get baris() { return this.item.map((i) => ({ ...i, p: this.ambil(i.id) })).filter((i) => i.p); },
    get banyak() { return this.item.reduce((n, i) => n + i.jumlah, 0); },
    get subtotal() { return this.baris.reduce((n, i) => n + this.harga(i.p, i.jumlah) * i.jumlah, 0); },
    get potongan() { return Math.max(0, Math.min(Math.floor(+this.diskon) || 0, this.subtotal)); },
    get pajak() { return Math.round((this.subtotal - this.potongan) * this.pajakPersen / 100); },
    get total() { return this.subtotal - this.potongan + this.pajak; },
    get pecahan() { return [...new Set([this.total, ...[10000, 20000, 50000, 100000].map((k) => Math.ceil(this.total / k) * k)])].slice(0, 5); },
    get cukup() { return this.metode === 'tempo' ? !!this.nama.trim() : this.metode !== 'tunai' || (+this.dibayar || 0) >= this.total; },
    tambah(p) {
        const i = this.item.find((x) => x.id === p.id), n = (i?.jumlah || 0) + 1;
        if (n > this.sisa(p)) { this.habis(p); return; }
        i ? i.jumlah = n : this.item.push({ id: p.id, jumlah: 1 });
        this.pesan = '';
    },
    ubah(id, n) {
        const p = this.ambil(id), i = this.item.find((x) => x.id === id);
        n = Math.max(0, Math.floor(+n) || 0);
        if (n > this.sisa(p)) { this.habis(p); n = this.sisa(p); }
        if (n === 0) this.item = this.item.filter((x) => x.id !== id); else i.jumlah = n;
    },
    /** Pemindai barcode mengetik kode lalu menekan Enter. */
    pindai() {
        const c = this.cari.trim().toLowerCase();
        if (!c) return;
        const p = this.produk.find((x) => (x.sku || '').toLowerCase() === c) || (this.tampil.length === 1 ? this.tampil[0] : null);
        if (p) { this.tambah(p); this.cari = ''; } else if (!this.tampil.length) this.kabar('Produk tidak ditemukan.');
    },
    kabar(t) { this.pesan = t; clearTimeout(this.jeda); this.jeda = setTimeout(() => { this.pesan = ''; }, 5000); },
    kosongkan() { this.item = []; this.diskon = 0; this.nama = ''; this.telepon = ''; this.tempo = ''; this.keranjangBuka = false; },
    bukaBayar() { this.metode = awal.metode[0]; this.dibayar = 0; this.pesan = ''; this.kunci = Date.now().toString(36) + Math.random().toString(36).slice(2, 12); this.bayar = true; this.$nextTick(() => this.$refs.uang?.focus()); },
    async minta(url, isi) {
        const r = await fetch(url, { method: isi ? 'POST' : 'GET', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': awal.csrf }, body: isi && JSON.stringify(isi) });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) throw Object.assign(new Error(r.status === 401 || r.status === 419 ? 'Sesi habis. Muat ulang halaman lalu masuk lagi.' : Object.values(j.errors || {})[0]?.[0] || j.message || 'Terjadi kesalahan di server.'), { server: true });
        return j;
    },
    async selesai() {
        if (this.kirim || !this.cukup) return;
        this.kirim = true; this.pesan = '';
        try {
            this.hasil = await this.minta('/kasir/bayar', { kunci: this.kunci, item: this.item.map(({ id, jumlah }) => ({ id, jumlah })), metode: this.metode, diskon: this.potongan, dibayar: this.metode === 'tunai' ? Math.floor(+this.dibayar) : this.total, total: this.total, nama: this.nama || null, telepon: this.telepon || null, jatuh_tempo: this.metode === 'tempo' ? this.tempo || null : null });
            this.bayar = false; this.kosongkan();
            this.segarkan();
        } catch (x) {
            this.pesan = x.server ? x.message : 'Koneksi terputus. Tekan Selesaikan lagi, transaksi tidak akan tercatat dua kali.';
            if (x.server) this.segarkan();
        } finally { this.kirim = false; }
    },
    async segarkan() { try { this.produk = await this.minta('/kasir/produk'); } catch { /* dicoba lagi nanti */ } },
    async lihatRiwayat() { this.riwayat = []; try { this.riwayat = await this.minta('/kasir/riwayat'); } catch (x) { this.riwayat = null; this.kabar(x.message); } },
    cetak(id) { window.open('/struk/' + id + '?cetak=1', 'struk', 'width=420,height=720'); },
}));

Alpine.start();
