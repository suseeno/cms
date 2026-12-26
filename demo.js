/* Pengganti server untuk demo statis: keranjang, checkout, dan kasir berjalan di browser saja. */
(() => {
    const D = window.DEMO || {}, B = D.dasar || '/cms', ONGKIR = D.ongkir || 0, PRODUK = window.DEMO_PRODUK || [], URL_ASLI = location.pathname.replace(/\/(index\.html)?$/, '').slice(B.length) || '/';
    const simpan = (k, v) => { k = B + k; try { v === undefined ? sessionStorage.removeItem(k) : sessionStorage.setItem(k, JSON.stringify(v)); } catch { /* mode privat */ } };
    const baca = (k, c) => { k = B + k; try { return JSON.parse(sessionStorage.getItem(k)) ?? c; } catch { return c; } };
    const rp = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(n);
    const e = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt()};`);
    const harga = (p, n) => (p.grosir && p.min && n >= p.min ? p.grosir : p.harga);
    const stok = () => { const jual = baca('demo-terjual', {}); return PRODUK.map((p) => ({ ...p, stok: Math.max(0, p.stok - (jual[p.produk] || 0)) })); };
    const kurangi = (isi) => { const j = baca('demo-terjual', {}); isi.forEach((i) => { const p = PRODUK.find((x) => x.id === String(i.id)); j[p.produk] = (j[p.produk] || 0) + i.jumlah * p.isi; }); simpan('demo-terjual', j); };
    let jeda, sentuh = 0;
    ['pointerdown', 'keydown'].forEach((n) => addEventListener(n, () => { sentuh = Date.now(); }, true));
    function kabar(t) {
        let k = document.getElementById('demo-kabar');
        if (!k) { k = document.createElement('p'); k.id = 'demo-kabar'; k.setAttribute('role', 'status'); document.body.append(k); }
        k.textContent = t; k.hidden = false; clearTimeout(jeda); jeda = setTimeout(() => { k.hidden = true; }, 4500);
    }
    const PESAN = 'Ini demo, jadi perubahan tidak disimpan. Di CMS yang terpasang, tombol ini berfungsi.';
    const jawab = (isi, status = 200) => new Response(JSON.stringify(isi), { status, headers: { 'Content-Type': 'application/json' } });

    const ambilAsli = window.fetch.bind(window);
    window.fetch = async (u, o = {}) => {
        const url = String(u?.url || u);
        if (url.includes('/livewire')) {
            if (!/\/update$/.test(url)) return ambilAsli(u, o);
            const isi = JSON.parse(o.body || '{}'), k = isi.components || [];
            if (Date.now() - sentuh < 3000 && k.some((c) => (c.calls || []).some((x) => !['$refresh', '$commit', '__lazyLoad', '$set'].includes(x.method)))) kabar(PESAN);
            return jawab({ components: k.map((c) => ({ snapshot: c.snapshot, effects: { returns: (c.calls || []).map(() => null) } })), assets: {} });
        }
        if (url === '/kasir/produk') return jawab(stok());
        if (url === '/kasir/riwayat') return jawab(baca('demo-kasir', []));
        if (url === '/kasir/bayar') {
            const d = JSON.parse(o.body), s = stok(), r = baca('demo-kasir', []);
            const kurang = d.item.map((i) => s.find((p) => p.id === i.id)).find((p, n) => p.stok < d.item[n].jumlah * p.isi);
            if (kurang) return jawab({ message: `Stok ${kurang.nama} tersisa ${kurang.stok}.` }, 422);
            const t = { id: Date.now(), nomor: 'DEMO-' + String(r.length + 1).padStart(5, '0'), jam: new Date().toTimeString().slice(0, 5), metode: { tunai: 'Tunai', qris: 'QRIS', debit: 'Kartu debit', transfer: 'Transfer bank', tempo: 'Tempo' }[d.metode], total: d.total, dibayar: d.dibayar, kembalian: d.dibayar - d.total, diskon: d.diskon, item: d.item.map((i) => ({ ...s.find((p) => p.id === i.id), jumlah: i.jumlah })) };
            kurangi(d.item); simpan('demo-kasir', [t, ...r]);
            return jawab(t);
        }
        return ambilAsli(u, o);
    };

    const bukaAsli = window.open.bind(window);
    window.open = (u, ...x) => {
        const m = String(u).match(/^\/struk\/(\d+)/);
        if (!m) return bukaAsli(u, ...x);
        const t = baca('demo-kasir', []).find((r) => String(r.id) === m[1]), w = bukaAsli('', ...x);
        if (!t || !w) return w;
        const b = (a, c) => `<p><span>${e(a)}</span><span>${e(c)}</span></p>`;
        w.document.write(`<!DOCTYPE html><title>Struk ${t.nomor}</title><style>@page{size:58mm auto;margin:0}body{font:12px/1.5 monospace;width:58mm;margin:12px auto;padding:3mm}p{display:flex;justify-content:space-between;gap:8px;margin:0}h1{font-size:15px;text-align:center;margin:0}hr{border:0;border-top:1px dashed}</style><h1>${e(D.nama)}</h1><hr>${b(t.nomor, t.jam)}<hr>${t.item.map((i) => b(`${i.jumlah} ${i.satuan} ${i.nama}`, rp(harga(i, i.jumlah) * i.jumlah))).join('')}<hr>${t.diskon ? b('Diskon', '-' + rp(t.diskon)) : ''}${b('TOTAL', rp(t.total))}${b(t.metode, rp(t.dibayar))}${b('Kembali', rp(t.kembalian))}<hr><h1 style="font-size:12px">Struk demo</h1>`);
        w.document.close(); setTimeout(() => w.print(), 300);
        return w;
    };

    const keranjang = () => baca('demo-keranjang', []);
    const jumlah = (sub, ongkir) => `<dl class="grid gap-2"><div class="flex justify-between gap-4"><dt class="text-redup">Subtotal</dt><dd class="tabular-nums">${rp(sub)}</dd></div><div class="flex justify-between gap-4"><dt class="text-redup">Ongkos kirim</dt><dd class="tabular-nums">${rp(ongkir)}</dd></div><div class="mt-1 flex justify-between gap-4 border-t border-garis pt-3 text-lg font-semibold"><dt>Total</dt><dd class="tabular-nums">${rp(sub + ongkir)}</dd></div></dl>`;
    function isiKeranjang() { const s = stok(); return keranjang().map((i) => ({ p: s.find((p) => p.id === i.id), jumlah: i.jumlah })).filter((i) => i.p); }
    function ubah(id, n, tambah) {
        let k = keranjang(); const p = stok().find((x) => x.id === id), ada = k.find((x) => x.id === id);
        n = Math.max(0, Math.min((tambah ? ada?.jumlah || 0 : 0) + n, Math.floor(p.stok / p.isi)));
        k = k.filter((x) => x.id !== id); if (n) k.push({ id, jumlah: n });
        simpan('demo-keranjang', k);
    }
    function gambarKeranjang() {
        const w = document.querySelector('main .bagian'), isi = isiKeranjang(), sub = isi.reduce((n, i) => n + harga(i.p, i.jumlah) * i.jumlah, 0);
        w.innerHTML = '<h1 class="judul">Keranjang</h1>' + (!isi.length ? `<p class="mt-6 text-redup">Keranjang masih kosong.</p><a href="${B}/toko/" class="tombol mt-6">Lihat produk</a>` :
            `<div class="mt-8 grid gap-12 lg:grid-cols-[2fr_1fr]"><ul class="border-t border-garis">${isi.map((i) => `<li class="flex gap-4 border-b border-garis py-5"><img src="${e(i.p.foto)}" alt="" class="foto size-20 shrink-0"><div class="min-w-0 flex-1"><b class="font-medium">${e(i.p.nama)}</b><p class="text-redup">${rp(harga(i.p, i.jumlah))} / ${e(i.p.satuan)}</p><input type="number" min="0" value="${i.jumlah}" data-ubah="${i.p.id}" aria-label="Jumlah ${e(i.p.nama)}" class="isian mt-2 w-20"></div><p class="font-semibold tabular-nums">${rp(harga(i.p, i.jumlah) * i.jumlah)}</p></li>`).join('')}</ul><div>${jumlah(sub, ONGKIR)}<a href="${B}/checkout/" class="tombol mt-6 w-full">Lanjut ke pemesanan</a><a href="${B}/toko/" class="tombol-garis mt-3 w-full">Tambah produk lain</a></div></div>`);
    }
    function gambarCheckout() {
        const isi = isiKeranjang(), f = document.querySelector('form[action*="/checkout"]');
        if (!isi.length || !f) { location.replace(B + '/keranjang/'); return; }
        const k = f.querySelector('ul'); k.innerHTML = isi.map((i) => `<li class="flex justify-between gap-4"><span>${i.jumlah} ${e(i.p.satuan)} ${e(i.p.nama)}</span><span class="tabular-nums">${rp(harga(i.p, i.jumlah) * i.jumlah)}</span></li>`).join('');
        k.nextElementSibling.outerHTML = jumlah(isi.reduce((n, i) => n + harga(i.p, i.jumlah) * i.jumlah, 0), ONGKIR);
    }
    function saringToko() {
        const q = new URLSearchParams(location.search), kat = q.get('kategori'), cari = (q.get('cari') || '').toLowerCase(), urut = q.get('urut');
        const kisi = [...document.querySelectorAll('main .grid')].find((g) => g.querySelector('a[href*="/toko/"] img')); if (!kisi) return;
        const kartu = [...kisi.children].map((el) => ({ el, p: PRODUK.find((p) => el.getAttribute('href')?.includes('/toko/' + p.slug + '/')) }));
        kartu.forEach(({ el, p }) => { el.style.display = p && (!kat || p.kategori_slug === kat) && (!cari || p.nama.toLowerCase().includes(cari)) ? '' : 'none'; });
        if (urut) kartu.sort((a, b) => (a.p.harga - b.p.harga) * (urut === 'mahal' ? -1 : 1)).forEach(({ el }) => kisi.append(el));
        if (cari) document.getElementById('cari').value = q.get('cari');
        if (urut) document.getElementById('urut').value = urut;
        document.querySelectorAll('nav[aria-label="Kategori"] a').forEach((a) => { const aktif = (new URL(a.href).searchParams.get('kategori') || null) === kat; a.className = 'py-2 ' + (aktif ? 'font-semibold text-tua' : 'text-redup'); });
    }

    document.addEventListener('submit', (ev) => {
        const f = ev.target, a = (f.getAttribute('action') || '').replace(B, '').replace(/#.*/, '').replace(/\/$/, '');
        if (f.method.toLowerCase() === 'get' && ['/toko', '/blog'].includes(a)) return;
        if (!a) return;
        ev.preventDefault(); ev.stopImmediatePropagation();
        const d = new FormData(f);
        if (a === '/keranjang') { ubah(d.get('produk'), +d.get('jumlah') || 0, d.get('tambah')); location.href = B + '/keranjang/'; }
        else if (a === '/checkout') {
            const isi = isiKeranjang(); kurangi(isi.map((i) => ({ id: i.p.id, jumlah: i.jumlah }))); simpan('demo-keranjang');
            document.querySelector('main .bagian').innerHTML = `<div class="mx-auto max-w-2xl"><h1 class="judul">Pesanan demo selesai</h1><p class="mt-3 text-redup">Tidak ada data yang dikirim atau disimpan. Di website sungguhan, pembeli melihat petunjuk bayar dan bisa mengunggah bukti di halaman ini.</p><ul class="mt-8 grid gap-2">${isi.map((i) => `<li class="flex justify-between gap-4"><span>${i.jumlah} ${e(i.p.satuan)} ${e(i.p.nama)}</span><span>${rp(harga(i.p, i.jumlah) * i.jumlah)}</span></li>`).join('')}</ul><a class="tombol mt-8" href="${B}/toko/">Kembali ke toko</a></div>`; scrollTo(0, 0);
        } else if (a.startsWith('/formulir/')) { document.querySelector('main .bagian').innerHTML = `<div class="mx-auto max-w-2xl"><h1 class="judul">Formulir demo terkirim</h1><p class="mt-3 text-redup">Tidak ada data yang dikirim atau disimpan. Di website sungguhan, pengirim mendapat nomor dan bisa mengecek statusnya sendiri.</p><a class="tombol mt-8" href="${B}/">Kembali ke beranda</a></div>`; scrollTo(0, 0); }
        else if (a === '/cek-status') kabar('Ini demo, jadi belum ada nomor yang bisa dicek.');
        else if (a === '/kirim-pesan') { f.reset(); kabar('Ini demo, jadi pesan tidak dikirim.'); }
        else if (a.endsWith('/logout')) location.href = B + '/';
        else { f.closest('dialog')?.close(); kabar(PESAN); }
    }, true);
    document.addEventListener('change', (ev) => { const id = ev.target.dataset?.ubah; if (id) { ubah(id, Math.floor(+ev.target.value) || 0); gambarKeranjang(); lencana(); } });
    document.addEventListener('click', (ev) => {
        const a = ev.target.closest('a[href]'); if (!a) return;
        const h = a.getAttribute('href');
        if (/\/(laporan\.csv|struk|bukti|berkas|kiriman-)/.test(h)) { ev.preventDefault(); kabar(PESAN); }
    }, true);
    function lencana() {
        const a = document.querySelector('header a[aria-label^="Keranjang"]'); if (!a) return;
        const n = keranjang().reduce((x, i) => x + i.jumlah, 0); a.querySelector('span')?.remove(); a.setAttribute('aria-label', `Keranjang, ${n} barang`);
        if (n) a.insertAdjacentHTML('beforeend', `<span class="rounded-full bg-utama px-2 text-sm font-semibold text-di-utama">${n}</span>`);
    }
    document.addEventListener('DOMContentLoaded', () => {
        const gaya = document.createElement('style');
        gaya.textContent = '#demo-bilah{position:fixed;right:12px;bottom:12px;z-index:60;display:flex;align-items:center;gap:2px;padding:4px;border-radius:12px;background:#16181d;color:#fff;font:500 14px/1.2 system-ui,sans-serif;box-shadow:0 6px 24px #0005}#demo-bilah b{padding:0 8px;font-weight:600}#demo-bilah a{color:#fff;padding:12px 11px;border-radius:9px;text-decoration:none}#demo-bilah a:hover,#demo-bilah a[aria-current]{background:#ffffff26}#demo-kabar{position:fixed;left:50%;top:16px;transform:translateX(-50%);z-index:70;width:max-content;max-width:calc(100vw - 32px);margin:0;padding:12px 16px;border-radius:10px;background:#16181d;color:#fff;font:15px/1.45 system-ui,sans-serif;box-shadow:0 6px 24px #0005}#demo-kabar[hidden]{display:none}@media(max-width:1023px){#demo-bilah .lain{display:none}#demo-bilah{right:50%;transform:translateX(50%)}body{padding-bottom:64px}.di-kasir #demo-bilah{bottom:auto;top:4px;display:none}}@media(min-width:1024px){.di-kasir #demo-bilah{right:auto;left:12px}}@media print{#demo-bilah,#demo-kabar{display:none}}';
        document.head.append(gaya);
        const di = URL_ASLI.startsWith('/admin') ? 'admin' : URL_ASLI.startsWith('/kasir') ? 'kasir' : 'situs';
        document.body.classList.add('di-' + di);
        document.body.insertAdjacentHTML('beforeend', `<nav id="demo-bilah" aria-label="Demo"><b>Demo</b>${[['situs', 'Website', '/'], ['admin', 'Admin', '/admin/'], ['kasir', 'Kasir', '/kasir/']].map(([k, l, u]) => `<a href="${B}${u}"${k === di ? ' aria-current="page"' : ''}>${l}</a>`).join('')}<a class="lain" href="${B === '/cms' ? '/cms/bangunan/' : '/cms/'}">${B === '/cms' ? 'Contoh toko bangunan' : 'Contoh kafe'}</a></nav>`);
        if (URL_ASLI === '/keranjang') gambarKeranjang();
        if (URL_ASLI === '/checkout') gambarCheckout();
        if (URL_ASLI === '/toko') saringToko();
        lencana();
    });
})();
