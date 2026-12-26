"""Mengubah CMS yang sedang berjalan (berisi data demo) menjadi berkas statis di docs/ untuk GitHub Pages.

Pakai: python3 demo/buat.py <folder aplikasi> <email> <kata sandi> [alamat dasar, bawaan /cms]   (aplikasi berjalan di 127.0.0.1:8123)
"""
import html
import http.cookiejar
import json
import re
import shutil
import sys
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ASAL, DASAR = 'http://127.0.0.1:8123', (sys.argv[4] if len(sys.argv) > 4 else '/cms')
AKAR = Path(__file__).resolve().parent.parent
APP, EMAIL, SANDI = Path(sys.argv[1]), sys.argv[2], sys.argv[3]
KELUAR = AKAR / 'docs' / DASAR.removeprefix('/cms').strip('/')
buka = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))


def ambil(u, data=None, kepala=None):
    r = buka.open(urllib.request.Request(ASAL + u, data=data, headers=kepala or {}))
    return r.read(), r.geturl().replace(ASAL, '') or '/', r.headers.get_content_type()


def tempat(u):
    """Alamat aplikasi -> alamat di situs statis. ?tipe=N menjadi folder tersendiri."""
    p = urllib.parse.urlsplit(u)
    t = urllib.parse.parse_qs(p.query).get('tipe')
    jalur = p.path.rstrip('/') + (f'/tipe-{t[0]}' if t and p.path.startswith('/admin/entri') else '')
    return jalur, '' if t else (f'?{p.query}' if p.query else ''), f'#{p.fragment}' if p.fragment else ''


def tulis_ulang(s):
    s = s.replace(ASAL.replace('/', '\\/') + '\\/', DASAR.replace('/', '\\/') + '\\/').replace(ASAL.replace('/', '\\/'), DASAR.replace('/', '\\/'))

    def tautan(m):
        u = html.unescape(m[2])
        if u.startswith(ASAL):
            u = u[len(ASAL):] or '/'
        if not u.startswith('/') or u.startswith('//'):
            return m[0]
        jalur, q, f = tempat(u)
        berkas = re.search(r'\.\w{2,5}$', jalur)
        return f'{m[1]}="{html.escape(DASAR + jalur + ("" if berkas else "/") + q + f)}"'

    s = re.sub(r'\b(href|src|action)="([^"]*)"', tautan, s)
    s = s.replace(ASAL, DASAR)
    # Alamat foto di dalam data JavaScript, dengan garis miring yang mungkin di-escape.
    return re.sub(r'(?<!' + DASAR + r')(\\*)/media(\\*)/demo', lambda m: ''.join(f'{m[1]}/{x}' for x in DASAR.strip('/').split('/')) + f'{m[1]}/media{m[2]}/demo', s)


# Masuk lewat formulir kasir/admin memakai jalur login biasa.
t = ambil('/admin/login')[0].decode()
snaps = [html.unescape(x) for x in re.findall(r'wire:snapshot="([^"]*)"', t)]
snap = next(x for x in snaps if '"email"' in x)
csrf = re.search(r'data-csrf="([^"]+)"', t)[1]
upd = re.search(r'data-update-uri="([^"]+)"', t)[1].replace(ASAL, '')
badan = {'_token': csrf, 'components': [{'snapshot': snap, 'updates': {'data.email': EMAIL, 'data.password': SANDI}, 'calls': [{'method': 'authenticate', 'params': [], 'metadata': {}}]}]}
ambil(upd, json.dumps(badan).encode(), {'Content-Type': 'application/json', 'X-Livewire': '1', 'X-CSRF-TOKEN': csrf})

produk = json.loads(ambil('/kasir/produk')[0])
kategori = {}
slug = {}
for h in re.findall(r'href="(?:' + re.escape(ASAL) + r')?/toko/([a-z0-9-]+)"', ambil('/toko')[0].decode()):
    d = ambil('/toko/' + h)[0].decode()
    i = int(re.search(r'name="produk"(?: value="|[^>]*><option value=")(\d+)"', d)[1])
    slug[i] = h
    k = re.search(r'/toko\?kategori=([a-z0-9-]+)"', d)
    kategori[i] = k[1] if k else None
# Satu barang di keranjang supaya halaman checkout ikut terbentuk.
tk = re.search(r'name="_token" value="([^"]+)"', d)[1]
ambil('/keranjang', urllib.parse.urlencode({'_token': tk, 'produk': i, 'jumlah': 1}).encode())
for p in produk:
    p.update(slug=slug.get(p['produk']), kategori_slug=kategori.get(p['produk']), foto=p['foto'] and DASAR + p['foto'])

NAMA = html.unescape(re.search(r'<title>(?:Toko|Menu)? ?\|? ?([^<|]+)', ambil('/toko')[0].decode())[1]).strip()
o = re.search(r'Ongkos kirim</dt><dd[^>]*>Rp([\d.]+)', ambil('/checkout')[0].decode())
ONGKIR = int(o[1].replace('.', '')) if o else 0

shutil.rmtree(KELUAR, ignore_errors=True)
KELUAR.mkdir(parents=True)
antre, sudah, aset = ['/', '/toko', '/blog', '/keranjang', '/checkout', '/kasir', '/admin'], set(), set()
while antre:
    u = antre.pop(0)
    kunci = tempat(u)[0]
    if kunci in sudah:
        continue
    sudah.add(kunci)
    try:
        b, akhir, _ = ambil(u)
    except urllib.error.HTTPError as x:
        if u == '/blog' and x.code == 404:  # modul blog tidak dipakai
            continue
        raise
    s = b.decode()
    for x in re.findall(r'\b(?:href|x-load-src|src)="([^"]+)"', s) + [y.replace('\\/', '/') for y in re.findall(re.escape(ASAL.replace('/', '\\/')) + r'[^"\']+?\.(?:js|css)[^"\']*', s)]:
        x = html.unescape(x).split('#')[0]
        x = x[len(ASAL):] if x.startswith(ASAL) else x
        if not x.startswith('/') or x.startswith('//'):
            continue
        p = urllib.parse.urlsplit(x)
        if re.search(r'\.\w{2,5}$', p.path):
            aset.add(x)
        elif re.match(r'/(struk|bukti|berkas|kiriman|admin/login|admin/logout|media)', p.path):
            continue
        elif not p.query or 'tipe=' in p.query:
            antre.append(x)
    s = tulis_ulang(s)
    s = re.sub(r'(<meta name="csrf-token" content=|name="_token" value=|data-csrf=)"[^"]*"', r'\1"demo"', s).replace(csrf, 'demo')
    kepala = f'<meta name="robots" content="noindex"><script>window.DEMO={json.dumps(dict(dasar=DASAR, nama=NAMA, ongkir=ONGKIR))};window.DEMO_PRODUK={json.dumps(produk, ensure_ascii=False).replace("<", chr(92) + "u003c")}</script><script src="{DASAR}/demo.js"></script>'
    s = re.sub(r'<head[^>]*>', lambda m: m[0] + kepala, s, count=1)
    f = KELUAR / kunci.strip('/') / 'index.html'
    f.parent.mkdir(parents=True, exist_ok=True)
    f.write_text(s)

for folder in ('build', 'media/demo', 'fonts', 'css', 'js'):
    if (APP / 'public' / folder).exists():
        shutil.copytree(APP / 'public' / folder, KELUAR / folder, dirs_exist_ok=True)
for x in aset:
    f = KELUAR / urllib.parse.urlsplit(x).path.strip('/')
    if not f.exists() and not x.endswith('.csv') and '.csv' not in x:
        f.parent.mkdir(parents=True, exist_ok=True)
        f.write_bytes(ambil(x)[0])
for f in [*KELUAR.rglob('*.css')]:
    f.write_text(re.sub(r'url\((["\']?)/(?!/|cms/)', rf'url(\1{DASAR}/', f.read_text()))
shutil.copy(Path(__file__).parent / 'demo.js', KELUAR / 'demo.js')
(KELUAR / '.nojekyll').touch()
(KELUAR / '404.html').write_text(f'<!DOCTYPE html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Tidak ada di demo</title><body style="font:17px/1.6 system-ui;max-width:32rem;margin:18vh auto;padding:0 24px"><h1>Halaman ini tidak ada di demo</h1><p>Demo hanya memuat sebagian halaman CMS.</p><a href="{DASAR}/">Kembali ke website demo</a>')
print(len(sudah), 'halaman,', len(aset), 'aset')
