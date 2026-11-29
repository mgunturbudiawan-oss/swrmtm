"""Builds the 4 SuaraMaritim infographics (1080x1920 PNG): python build.py  ->  out/*.png (needs Chrome or Edge)."""
import pathlib, subprocess, shutil
from lib import page, foot, ic, svg, ICONS, FERRY, write, D

# ----------------------------------------------------------------------------- 1. Keselamatan Pelayaran
def info1():
    tips = [
        ('vest', '#e11d48', 'Kenali pelampung', 'Cari lokasi pelampung dan rakit penolong begitu Anda naik.'),
        ('exit', '#f97316', 'Hafal jalur evakuasi', 'Lihat denah kapal dan titik kumpul (muster station).'),
        ('ear', '#1e7fe0', 'Dengarkan pengumuman', 'Simak instruksi keselamatan dari awak kapal.'),
        ('cloud', '#0891b2', 'Cek cuaca', 'Pantau peringatan cuaca BMKG sebelum berangkat.'),
        ('ticket', '#7c3aed', 'Naik secara resmi', 'Beli tiket resmi agar tercatat di manifest penumpang.'),
        ('nosmoke', '#16a34a', 'Patuhi larangan', 'Jangan merokok atau membuat api di area terlarang.'),
    ]
    cards = ''.join(
        f'<div class="card glass">{ic(i, c, size=84)}<div><h3>{t}</h3><p>{d}</p></div><span class="n">{n+1:02d}</span></div>'
        for n, (i, c, t, d) in enumerate(tips))
    gear = [('vest', 'Pelampung'), ('raft', 'Rakit penolong'), ('buoy', 'Cincin penolong'), ('bell', 'Alarm umum'), ('fire', 'Pemadam api')]
    gear_html = ''.join(f'<div class="gear">{svg(ICONS[i], "#fcb700", w=1.6)}<span>{t}</span></div>' for i, t in gear)
    css = '''
    .hero{position:relative;margin:34px 56px 0;height:470px;border-radius:36px;overflow:hidden;background:linear-gradient(180deg,#0e4a94 0%,#2a8fe0 55%,#7fd3ff 100%);box-shadow:0 22px 50px rgba(0,0,0,.35)}
    .hero .sun{position:absolute;right:90px;top:46px;width:120px;height:120px;border-radius:50%;background:radial-gradient(circle,#fff6c9,#fcb700 60%,rgba(252,183,0,0) 72%)}
    .hero .ferry{position:absolute;left:50%;bottom:-6px;width:1000px;transform:translateX(-50%)}
    .hero .badge{position:absolute;left:28px;top:26px;display:flex;align-items:center;gap:12px;padding:12px 22px;border-radius:99px;background:rgba(6,26,58,.55);font-weight:800;font-size:23px;backdrop-filter:blur(6px)}
    .hero .badge svg{width:28px;height:28px}
    .cards{position:relative;display:grid;grid-template-columns:1fr 1fr;gap:20px;margin:30px 56px 0}
    .card{position:relative;display:flex;gap:20px;align-items:flex-start;padding:26px 24px;min-height:190px}
    .card h3{font-size:30px;font-weight:800;line-height:1.15;margin:4px 0 8px}
    .card p{font-size:23px;line-height:1.35;color:#c7d6ee}
    .card .n{position:absolute;right:20px;top:14px;font-size:22px;font-weight:900;color:rgba(255,255,255,.22)}
    .band{position:relative;margin:30px 56px 0;padding:28px 30px 30px}
    .band h2{font-size:28px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--yellow);margin-bottom:22px}
    .gears{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
    .gear{display:flex;flex-direction:column;align-items:center;gap:12px;padding:20px 8px;border-radius:22px;background:rgba(255,255,255,.07);text-align:center;font-size:21px;font-weight:700;line-height:1.2}
    .gear svg{width:58px;height:58px}
    '''
    body = f'''
    <h1>Keselamatan <em>Pelayaran</em></h1>
    <p class="lead">Enam kebiasaan sederhana yang bisa menyelamatkan nyawa sejak Anda melangkah naik ke kapal.</p>
    <div class="hero"><div class="sun"></div><div class="badge">{svg(ICONS["shield"], "#fcb700")} Selamat sampai tujuan</div>{FERRY}</div>
    <div class="cards">{cards}</div>
    <div class="band glass"><h2>Alat keselamatan di kapal</h2><div class="gears">{gear_html}</div></div>
    {foot("UU No. 17 Tahun 2008 tentang Pelayaran · Konvensi SOLAS 1974 · BMKG")}'''
    return page('Keselamatan Pelayaran', css, body)

# ----------------------------------------------------------------------------- 2. Aturan ketat = kapal aman?
def info2():
    layers = [
        ('globe', '#0891b2', 'Konvensi Internasional', 'SOLAS 1974 · MARPOL 73/78 · STCW', 100),
        ('book', '#1e7fe0', 'UU No. 17 Tahun 2008', 'Pelayaran: payung hukum keselamatan dan keamanan', 94),
        ('doc', '#7c3aed', 'PP No. 31 Tahun 2021', 'Penyelenggaraan Bidang Pelayaran', 88),
        ('scale', '#f97316', 'Peraturan Menteri Perhubungan', 'Standar teknis: sertifikat, inspeksi, pengawakan', 82),
    ]
    ICONS.setdefault('globe', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>')
    lay = ''.join(f'<div class="layer glass" style="width:{w}%">{ic(i, c, size=70)}<div><b>{t}</b><span>{d}</span></div></div>'
                  for i, c, t, d, w in layers)
    syarat = ['Keselamatan kapal', 'Pencegahan pencemaran', 'Pengawakan kapal', 'Garis muat & pemuatan',
              'Kesejahteraan awak & kesehatan penumpang', 'Status hukum kapal', 'Manajemen keselamatan', 'Manajemen keamanan kapal']
    chips = ''.join(f'<div class="chip8"><i>{n+1}</i>{t}</div>' for n, t in enumerate(syarat))
    gates = [
        ('check', '#16a34a', 'Pasal 138 ayat 2', 'Nakhoda wajib memastikan kapal laik laut dan melapor ke Syahbandar.'),
        ('doc', '#1e7fe0', 'Pasal 219', 'Kapal wajib punya Surat Persetujuan Berlayar dari Syahbandar.'),
        ('warn', '#e11d48', 'Pasal 302', 'Melayarkan kapal yang diketahui tidak laik laut: penjara maks. 3 tahun atau denda maks. Rp400 juta.'),
    ]
    g = ''.join(f'<div class="gate glass">{ic(i, c, size=70)}<h4>{t}</h4><p>{d}</p></div>' for i, c, t, d in gates)
    css = '''
    .stack{position:relative;margin:34px 56px 0;display:flex;flex-direction:column;align-items:center;gap:12px}
    .layer{display:flex;align-items:center;gap:20px;padding:16px 22px}
    .layer b{display:block;font-size:29px;font-weight:800;line-height:1.15}
    .layer span{display:block;font-size:22px;color:#c7d6ee;margin-top:4px;line-height:1.3}
    .sec{position:relative;margin:36px 56px 0}
    .sec h2{font-size:27px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--yellow);margin-bottom:6px}
    .sec .sub{font-size:22px;color:#a9bddb;margin-bottom:18px}
    .chips8{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .chip8{display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:20px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);font-size:23px;font-weight:700;line-height:1.2}
    .chip8 i{flex:none;width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:var(--yellow);color:#061a3a;font-style:normal;font-weight:900;font-size:22px}
    .gates{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
    .gate{padding:22px 20px 24px}
    .gate h4{font-size:28px;font-weight:900;margin:16px 0 8px;color:#fff}
    .gate p{font-size:21px;line-height:1.35;color:#c7d6ee}
    .verdict{position:relative;margin:32px 56px 0;padding:28px 32px;border-radius:30px;background:linear-gradient(135deg,#fcb700,#f97316);color:#1b1100;font-size:28px;font-weight:800;line-height:1.3;box-shadow:0 18px 40px rgba(249,115,22,.35)}
    .verdict small{display:block;font-size:21px;font-weight:600;margin-top:8px;opacity:.85}
    '''
    body = f'''
    <h1>Aturan Ketat, <em>Kapal Aman?</em></h1>
    <p class="lead">Bedah lapisan hukum yang menjaga kelaiklautan kapal di Indonesia, dari konvensi dunia sampai pasal pidana.</p>
    <div class="stack">{lay}</div>
    <div class="sec"><h2>8 syarat kelaiklautan kapal</h2><div class="sub">UU 17/2008 Pasal 117 ayat 2: kapal harus memenuhi semuanya</div><div class="chips8">{chips}</div></div>
    <div class="sec"><h2>3 gerbang pengawasan</h2><div class="gates">{g}</div></div>
    <div class="verdict">Aturan ketat adalah pagar berlapis. Kapal yang laik laut jauh lebih aman, asalkan aturan ditaati dan diawasi.<small>Keselamatan tetap bergantung pada kepatuhan operator dan pengawasan di lapangan.</small></div>
    {foot("UU No. 17 Tahun 2008 tentang Pelayaran · PP No. 31 Tahun 2021 · JDIH Kemenkeu")}'''
    return page('Aturan Ketat, Kapal Aman', css, body)

# ----------------------------------------------------------------------------- 3. Ketapang - Gilimanuk
def info3():
    stats = [('clock', '#0891b2', '±45 menit', 'Waktu tempuh, 45-60 menit tergantung cuaca dan arus'),
             ('sun', '#f97316', '24 jam', 'Layanan penyeberangan berjalan sepanjang hari'),
             ('ship', '#1e7fe0', 'KMP ro-ro', 'Kapal feri pengangkut kendaraan dan penumpang'),
             ('phone', '#16a34a', 'Ferizy', 'Tiket online resmi PT ASDP Indonesia Ferry')]
    st = ''.join(f'<div class="stat glass">{ic(i, c, size=76)}<div><b>{t}</b><span>{d}</span></div></div>' for i, c, t, d in stats)
    steps = [('Beli tiket', 'Lewat Ferizy dari rumah'), ('Menuju pelabuhan', 'Ketapang atau Gilimanuk'), ('Naik kapal', 'Kendaraan masuk lewat ramp'), ('Menyeberang', 'Selat Bali ± 45 menit')]
    sp = ''.join(f'<div class="step"><i>{n+1}</i><b>{t}</b><span>{d}</span></div>' for n, (t, d) in enumerate(steps))
    css = '''
    .scene{position:relative;margin:34px 56px 0;height:640px;border-radius:40px;overflow:hidden;background:linear-gradient(180deg,#0b3b7a 0%,#2b86d6 46%,#9ddcff 70%,#1b6fb5 70.2%,#0a3b7a 100%);box-shadow:0 24px 54px rgba(0,0,0,.4)}
    .scene .sun{position:absolute;left:50%;top:70px;width:170px;height:170px;margin-left:-85px;border-radius:50%;background:radial-gradient(circle,#fff8d6,#fcb700 58%,rgba(252,183,0,0) 72%)}
    .scene .cloud{position:absolute;height:34px;border-radius:30px;background:rgba(255,255,255,.28);filter:blur(1px)}
    .scene .land{position:absolute;bottom:190px;width:330px;height:150px}
    .scene .land.l{left:-30px}.scene .land.r{right:-30px;transform:scaleX(-1)}
    .scene .ferry{position:absolute;left:50%;bottom:-30px;width:980px;transform:translateX(-50%)}
    .pin{position:absolute;top:30px;display:flex;align-items:center;gap:10px;padding:12px 20px;border-radius:99px;background:rgba(6,26,58,.62);font-size:23px;font-weight:800;backdrop-filter:blur(6px)}
    .pin svg{width:28px;height:28px}.pin small{display:block;font-size:18px;font-weight:600;color:#bcd2f0}
    .pin.l{left:24px}.pin.r{right:24px}
    .route{position:absolute;left:50%;top:246px;transform:translateX(-50%);padding:12px 24px;border-radius:99px;background:#fcb700;color:#1b1100;font-size:25px;font-weight:900;white-space:nowrap}
    .stats{position:relative;display:grid;grid-template-columns:1fr 1fr;gap:18px;margin:30px 56px 0}
    .stat{display:flex;gap:18px;align-items:center;padding:24px 22px}
    .stat b{display:block;font-size:38px;font-weight:900;color:var(--yellow);line-height:1.05}
    .stat span{display:block;font-size:21px;line-height:1.3;color:#c7d6ee;margin-top:6px}
    .flow{position:relative;margin:34px 56px 0}
    .flow h2{font-size:27px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--yellow);margin-bottom:18px}
    .steps{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
    .step{position:relative;padding:22px 16px;border-radius:24px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14)}
    .step i{display:grid;place-items:center;width:46px;height:46px;border-radius:50%;background:var(--yellow);color:#061a3a;font-style:normal;font-weight:900;font-size:26px;margin-bottom:14px}
    .step b{display:block;font-size:26px;font-weight:800;line-height:1.15}
    .step span{display:block;font-size:20px;color:#c7d6ee;margin-top:6px;line-height:1.3}
    .note{position:relative;margin:28px 56px 0;display:flex;gap:18px;align-items:center;padding:24px 28px;border-radius:26px;background:rgba(239,68,68,.14);border:1px solid rgba(239,68,68,.55);font-size:24px;line-height:1.35;font-weight:600}
    .note svg{flex:none;width:54px;height:54px}
    '''
    land = ('<svg class="land {s}" viewBox="0 0 330 150"><path d="M0 150V92c30-30 52-52 86-52 28 0 40 22 70 22 36 0 54-34 100-34 30 0 52 18 74 40v82z" fill="#0c3a2e"/>'
            '<path d="M0 150V112c30-24 56-36 90-36 32 0 46 18 76 18 38 0 60-22 164-6v62z" fill="#145a43"/>'
            '<g fill="#0a2a22"><rect x="60" y="86" width="5" height="26"/><rect x="108" y="92" width="5" height="22"/><rect x="190" y="84" width="5" height="26"/></g></svg>')
    birds = ''.join(f'<svg class="bird" style="left:{x}px;top:{y}px;width:{w}px" viewBox="0 0 40 16" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><path d="M2 12 C10 0 16 2 20 10 C24 2 30 0 38 12"/></svg>' for x,y,w in ((120,150,52),(210,118,40),(300,172,34),(700,110,46)))
    scene = f'''<div class="scene"><div class="sun"></div>
      <div class="cloud" style="left:70px;top:130px;width:210px"></div><div class="cloud" style="right:90px;top:176px;width:260px"></div><div class="cloud" style="left:360px;top:60px;width:150px"></div>
      {land.format(s="l")}{land.format(s="r")}
      <div class="pin l">{svg(ICONS["pin"], "#fcb700")}<div>Ketapang<small>Banyuwangi, Jawa Timur</small></div></div>
      <div class="pin r">{svg(ICONS["pin"], "#fcb700")}<div>Gilimanuk<small>Jembrana, Bali</small></div></div>
      <div class="route">Selat Bali</div>{FERRY}</div>'''
    body = f'''
    <h1>Ketapang <em>&#8651;</em> Gilimanuk</h1>
    <p class="lead">Penghubung darat Jawa dan Bali yang melintasi Selat Bali, setiap hari sepanjang hari.</p>
    {scene}
    <div class="stats">{st}</div>
    <div class="flow"><h2>Alur menyeberang</h2><div class="steps">{sp}</div></div>
    <div class="note">{svg(ICONS["warn"], "#fca5a5")}<span>Saat libur panjang dan arus mudik, antrean kendaraan menuju pelabuhan bisa mengular. Rencanakan waktu perjalanan Anda.</span></div>
    {foot("PT ASDP Indonesia Ferry (Persero) · Kementerian Perhubungan · Antara · Detik")}'''
    return page('Penyeberangan Ketapang Gilimanuk', css, body)

# ----------------------------------------------------------------------------- 4. Berangkat lebih awal
def info4():
    good = [('Tiket dibeli dari rumah', 'Lewat Ferizy, tanpa antre di loket'), ('Berangkat sebelum jam ramai', 'Jalan menuju pelabuhan masih lancar'),
            ('Tiba saat antrean pendek', 'Cepat masuk area pelabuhan'), ('Naik kapal lebih cepat', 'Tiba dengan waktu longgar')]
    bad = [('Berangkat di jam puncak', 'Bersamaan dengan arus liburan'), ('Jalan menuju pelabuhan padat', 'Laju kendaraan tersendat'),
           ('Antre menunggu giliran kapal', 'Antrean kendaraan memanjang'), ('Jam tiba sulit diprediksi', 'Jadwal berikutnya ikut mundur')]
    def col(items, cls, icon, title):
        rows = ''.join(f'<div class="row"><i>{svg(ICONS[icon], "#fff", w=2.6)}</i><div><b>{t}</b><span>{d}</span></div></div>' for t, d in items)
        return f'<div class="col {cls} glass"><h3>{title}</h3>{rows}</div>'
    tips = [('phone', 'Beli tiket di Ferizy'), ('clock', 'Pilih jam di luar puncak'), ('cloud', 'Cek cuaca dan info ASDP'), ('car', 'Siapkan kendaraan dan BBM'), ('doc', 'Siapkan tiket dan identitas')]
    tp = ''.join(f'<div class="tip">{svg(ICONS[i], "#fcb700", w=1.7)}<span>{t}</span></div>' for i, t in tips)
    css = '''
    .page{background:radial-gradient(900px 520px at 85% 24%,#ff8a3c 0%,rgba(255,138,60,0) 62%),radial-gradient(900px 700px at -10% 100%,#0b3b7a 0%,rgba(11,59,122,0) 60%),linear-gradient(180deg,#0a2350,#0c2c63 55%,#061a3a)}
    .scene{position:relative;margin:34px 56px 0;height:520px;border-radius:40px;overflow:hidden;background:linear-gradient(180deg,#143e82 0%,#7a5fa8 30%,#ff8d5c 58%,#ffc36b 70%,#1f7ac0 70.2%,#0b3b7a 100%);box-shadow:0 24px 54px rgba(0,0,0,.4)}
    .scene .sun{position:absolute;left:62%;top:230px;width:230px;height:230px;margin-left:-115px;border-radius:50%;background:radial-gradient(circle,#fff6cf 0%,#ffd45a 44%,rgba(255,170,60,0) 70%)}
    .scene .glow{position:absolute;left:0;right:0;top:340px;height:12px;background:linear-gradient(90deg,transparent,rgba(255,220,140,.9),transparent)}
    .scene .ferry{position:absolute;left:4%;bottom:-26px;width:780px}
    .scene .bird{position:absolute;opacity:.85}
    .scene .time{position:absolute;left:28px;top:26px;display:flex;align-items:center;gap:12px;padding:12px 22px;border-radius:99px;background:rgba(6,26,58,.55);font-size:24px;font-weight:800;backdrop-filter:blur(6px)}
    .scene .time svg{width:30px;height:30px}
    .cmp{position:relative;display:grid;grid-template-columns:1fr 1fr;gap:20px;margin:30px 56px 0}
    .col{padding:26px 22px}
    .col h3{font-size:31px;font-weight:900;margin-bottom:18px;line-height:1.1}
    .col.good{border-color:rgba(34,197,94,.65)}.col.good h3{color:#4ade80}
    .col.bad{border-color:rgba(239,68,68,.65)}.col.bad h3{color:#f87171}
    .row{display:flex;gap:16px;align-items:flex-start;padding:14px 0;border-top:1px solid rgba(255,255,255,.12)}
    .row i{flex:none;width:46px;height:46px;border-radius:50%;display:grid;place-items:center;margin-top:2px}
    .row i svg{width:26px;height:26px}
    .good .row i{background:#16a34a}.bad .row i{background:#dc2626}
    .row b{display:block;font-size:25px;font-weight:800;line-height:1.2}
    .row span{display:block;font-size:20px;color:#c7d6ee;margin-top:4px;line-height:1.3}
    .cap{position:relative;margin:14px 56px 0;font-size:20px;color:#a9bddb;font-style:italic}
    .tips{position:relative;margin:26px 56px 0;padding:26px 24px 28px}
    .tips h2{font-size:27px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--yellow);margin-bottom:20px}
    .tipg{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}
    .tip{display:flex;flex-direction:column;align-items:center;gap:12px;padding:20px 8px;border-radius:22px;background:rgba(255,255,255,.07);text-align:center;font-size:21px;font-weight:700;line-height:1.2}
    .tip svg{width:56px;height:56px}
    '''
    birds = ''.join(f'<svg class="bird" style="left:{x}px;top:{y}px;width:{w}px" viewBox="0 0 40 16" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><path d="M2 12 C10 0 16 2 20 10 C24 2 30 0 38 12"/></svg>' for x,y,w in ((120,150,52),(210,118,40),(300,172,34),(700,110,46)))
    scene = f'''<div class="scene"><div class="sun"></div><div class="glow"></div>{birds}<div class="time">{svg(ICONS["sun"], "#fcb700")} Pagi hari, jalur masih lengang</div>{FERRY}</div>'''
    body = f'''
    <h1>Berangkat <em>Lebih Awal</em>, Lebih Efektif</h1>
    <p class="lead">Menyeberang Ketapang-Gilimanuk lebih tenang kalau Anda tiba sebelum arus kendaraan memuncak.</p>
    {scene}
    <div class="cmp">{col(good, "good", "check", "Berangkat lebih awal")}{col(bad, "bad", "warn", "Berangkat di jam puncak")}</div>
    <div class="cap">Ilustrasi alur perjalanan. Waktu tunggu sebenarnya bergantung pada kondisi pelabuhan, cuaca, dan jumlah kendaraan.</div>
    <div class="tips glass"><h2>5 persiapan sebelum berangkat</h2><div class="tipg">{tp}</div></div>
    {foot("Imbauan Kemenhub dan ASDP · Antara · Detik")}'''
    return page('Berangkat Lebih Awal', css, body)

# ----------------------------------------------------------------------------- render
def chrome():
    for p in (r'C:\Program Files\Google\Chrome\Application\chrome.exe', r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe'):
        if pathlib.Path(p).exists(): return p
    raise SystemExit('Chrome/Edge not found')

if __name__ == '__main__':
    out = D / 'out'; out.mkdir(exist_ok=True)
    for name, fn in (('1-keselamatan-pelayaran', info1), ('2-aturan-ketat-kapal-aman', info2), ('3-ketapang-gilimanuk', info3), ('4-berangkat-lebih-awal', info4)):
        html = write(name, fn())
        subprocess.run([chrome(), '--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1',
                        '--window-size=1080,1920', '--virtual-time-budget=6000', f'--screenshot={out / (name + ".png")}', html.as_uri()],
                       check=True, capture_output=True)
        print('rendered', name)
