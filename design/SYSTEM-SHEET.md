# SYSTEM-SHEET — Learning Atlas / Learning & Development

## Product
- **What it does:** Platform internal untuk menemukan training, mendaftar, mengakses materi, mengikuti post-test, mengisi evaluasi, dan mengelola alur training oleh HRD.
- **Who uses it, how often:** Pegawai dan pejabat memakai modul saat ada training serta saat mengisi evaluasi; HRD memakai dashboard dan alur administrasi setiap hari kerja.
- **Stack / where the markup lands:** Laravel Blade + Tailwind CSS 3.4 + Alpine.js 3 pada existing `x-dashboard-layout`. Tidak ada React/Vue. Route, controller, model, validasi, form action tetap. GSAP/ScrollTrigger **belum terpasang** — dipakai hanya jika disetujui (lihat Motion budget).
- **Visual direction:** "ORBIT" — setiap pelatihan adalah lintasan belajar; progres digambarkan sebagai orbit yang terisi. Berani secara visual, tidak generik, tetap cepat dipakai.

## Visual idea (revised)

Versi sebelumnya terlalu tenang: kertas putih, garis tipis, hero gelap polos. Arah baru membangun **identitas visual yang dikenali**: medan gelap bertabur cahaya (hero), sampul pelatihan generatif (bukan foto stok acak), orbit progres, dan permukaan berlapis.

Tiga prinsip:
1. **Rich composition, not rich noise.** Setiap layar punya satu "panggung" visual (hero/sampul), sisanya tenang dan terbaca.
2. **Cover art everywhere a CP/BP has a course.** Semua kartu pelatihan membawa sampul generatif deterministik — sama di katalog, jadwal, pengajuan, detail, admin.
3. **Motion serves wayfinding.** Efek hanya menandai "apa yang penting" dan "seberapa jauh jalanmu": reveal, orbit fill, parallax panggung, micro-lift.

## Audit scope

### Learner / supervisor views (10 file)
- `resources/views/learning/index.blade.php` — katalog training, filter, grup bulan.
- `resources/views/learning/show.blade.php` — detail training, peserta, materi, evaluasi, pendaftaran.
- `resources/views/learning/schedule.blade.php` — agenda mendatang, menunggu, selesai.
- `resources/views/learning/requests.blade.php` — pengajuan saya.
- `resources/views/learning/external-create.blade.php` — form usulan external.
- `resources/views/learning/post-test.blade.php` — evaluasi trainer dan post-test.
- `resources/views/learning/subordinates.blade.php` — status pengajuan bawahan.
- `resources/views/learning/evaluations/index.blade.php` — daftar evaluasi peserta dan bawahan.
- `resources/views/learning/evaluations/form.blade.php` — form evaluasi training.
- `resources/views/learning/evaluations/supervisor.blade.php` — evaluasi bawahan oleh atasan.

### HRD views (10 file, 9 layar karena create/edit memakai form yang sama)
- `resources/views/admin/learning/dashboard.blade.php`
- `resources/views/admin/learning/index.blade.php`
- `resources/views/admin/learning/form.blade.php` — create + edit
- `resources/views/admin/learning/import.blade.php`
- `resources/views/admin/learning/requests.blade.php`
- `resources/views/admin/learning/participants.blade.php`
- `resources/views/admin/learning/materials.blade.php`
- `resources/views/admin/learning/post-test.blade.php`
- `resources/views/admin/learning/evaluations/index.blade.php`
- `resources/views/admin/learning/evaluations/show.blade.php`

Total: **19 layar** (20 file, form dipakai dua route), plus **12 komponen bersama**.

### Shared components (12)
- `components/learning/admin-training-card.blade.php`
- `components/learning/avatar-stack.blade.php`
- `components/learning/countdown-pill.blade.php`
- `components/learning/donut-indicator.blade.php`
- `components/learning/month-group.blade.php`
- `components/learning/participant-progress.blade.php`
- `components/learning/request-item.blade.php`
- `components/learning/request-tabs.blade.php`
- `components/learning/schedule-card.blade.php`
- `components/learning/status-pill.blade.php`
- `components/learning/training-card.blade.php`
- `components/learning/training-metrics.blade.php`

Komponen baru yang diusulkan (wajib masuk daftar ini sebelum dibuat):
- `components/learning/training-cover.blade.php` — sampul generatif.
- `components/learning/progress-orbit.blade.php` — ring progres beranimasi.
- `components/learning/section-head.blade.php` — eyebrow + judul + action.
- `components/learning/stat-tile.blade.php` — kartu metrik dengan ikon dan tren.
- `components/learning/stepper.blade.php` — langkah alur (daftar → setujui → hadir → evaluasi).

### Existing route map

| route | job (one line) | layout family | shell | traffic |
|---|---|---|---|---|
| `learning.index` | Temukan dan filter training | catalogue | yes | high |
| `learning.show` | Baca detail, materi, status, daftar | detail + action | yes | high |
| `learning.schedule` | Pantau agenda training | agenda list | yes | high |
| `learning.requests` | Pantau pengajuan pribadi | request list | yes | high |
| `learning.external.create` | Ajukan training external | form | yes | medium |
| `learning.post-test` | Isi evaluasi trainer dan post-test | assessment | yes | medium |
| `learning.subordinates` | Baca status pengajuan bawahan | read-only list | yes | low |
| `learning.evaluations.index` | Buka evaluasi sendiri atau bawahan | task list | yes | medium |
| `learning.evaluations.form` | Isi evaluasi training | document form | yes | medium |
| `learning.evaluations.supervisor` | Isi bagian evaluasi atasan | review form | yes | low |
| `admin.learning.dashboard` | Pantau kinerja learning | operations dashboard | yes | high for HRD |
| `admin.learning.index` | Kelola daftar training | catalogue admin | yes | high for HRD |
| `admin.learning.create` | Buat training | form | yes | medium for HRD |
| `admin.learning.edit` | Edit training | form | yes | medium for HRD |
| `admin.learning.import` | Import jadwal dan preview data | import workflow | yes | low |
| `admin.learning.requests` | Putuskan usulan external | moderation list | yes | medium |
| `admin.learning.training.participants` | Kelola peserta dan kehadiran | data table | yes | medium |
| `admin.learning.training.materials` | Kelola materi dan baca feedback | resource manager | yes | medium |
| `admin.learning.training.post-test` | Kelola soal dan hasil | assessment admin | yes | low |
| `admin.learning.evaluations.index` | Pantau seluruh evaluasi | data table | yes | medium |
| `admin.learning.evaluations.show` | Review satu evaluasi | document detail | yes | low |

## Shell
- Shell global tetap (sidebar + topbar). Learning memakai scope `.learning-ui`; tidak mengubah `dashboard-layout.blade.php`.
- **Desktop:** konten max-width 1360px; halaman dimulai dengan panggung (hero/sampul) lalu grid konten. Sidebar tidak diubah.
- **Mobile:** padding 16px; hero turun jadi 16:10; filter jadi segmen scroll horizontal; tabel tetap scroll nyata.
- **Focus:** semua kontrol interaktif punya `:focus-visible` ring 2px cobalt + offset 2px.

## Design tokens (revised)

### Color — "Orbit"
| token | hex | pakai |
|---|---|---|
| `--ink-950` | `#070D1A` | panggung tergelap, scrim |
| `--ink-900` | `#0D1726` | permukaan gelap |
| `--ink-700` | `#1E2A44` | permukaan gelap sekunder |
| `--muted` | `#5B6B84` | teks sekunder |
| `--canvas` | `#F4F7FC` | latar halaman |
| `--surface` | `#FFFFFF` | panel |
| `--line` | `#DEE6F2` | hairline |
| `--cobalt` | `#2447FF` | aksi utama, ring fokus |
| `--cobalt-dark` | `#1A35C9` | hover/pressed |
| `--cobalt-300` | `#8FA8FF` | teks di atas gelap |
| `--cobalt-50` | `#EDF2FF` | tint |
| `--iris` | `#6B5BFF` | pasangan gradien (hanya sampul/panggung) |
| `--amber` | `#FFB627` | aksen hangat komplementer: badge mendatang/featured, streak |
| `--teal` | `#12B886` | sukses/hadir |
| `--rose` | `#E5484D` | bahaya/tidak hadir |

Gradien (hanya di dalam sampul, panggung, dan ring; **tidak pernah** di teks):
- `--g-orbit`: `linear-gradient(135deg,#2447FF 0%,#6B5BFF 100%)` — internal, default.
- `--g-dawn`: `linear-gradient(135deg,#FFB627 0%,#FF6B4A 100%)` — external/featured.
- `--g-tide`: `linear-gradient(135deg,#12B886 0%,#2447FF 100%)` — selesai/tersertifikasi.
- `--g-night`: `radial-gradient(120% 120% at 15% 0%,#1E2A44 0%,#070D1A 70%)`.

Aturan kontras: teks di atas gradien selalu putih + scrim (`linear-gradient(to top, rgba(7,13,26,.72), transparent 60%)`); tidak ada teks gradien; warna amber tidak dipakai untuk teks di atas putih kecuali versi gelap `#8A5A00`.

### Type
- Display: `Manrope` 700/800 (sudah dimuat). Body: `Source Sans 3` 400/600 (sudah dimuat).
- Hero: `clamp(2rem, 3.4vw, 3.25rem)`, line-height 1.04, tracking `-0.03em`.
- Section: `clamp(1.25rem, 1.8vw, 1.6rem)`; kartu: `1.05–1.15rem`; eyebrow: 11px / 800 / tracking `.14em` / uppercase.
- Angka: Manrope 800, `font-variant-numeric: tabular-nums`.
- Tidak menambah font baru tanpa persetujuan.

### Shape, depth, surface layers
- Radius: 8 kontrol, 14 panel, 20 kartu/hero, 999 chip.
- Elevasi: `e0` flat + hairline; `e1` `0 1px 2px rgba(13,23,38,.06), 0 12px 32px -24px rgba(13,23,38,.5)`; `e2` `0 28px 70px -44px rgba(13,23,38,.65)` untuk panggung. Hover CTA utama boleh menambah cobalt glow rendah `0 10px 30px -12px rgba(36,71,255,.55)`.
- Lapisan: latar canvas → panel putih e1 → "panggung" gelap → sampul generatif; maksimal 3 lapisan terlihat sekaligus.

### Motion budget (revised)
Lima keluarga, semuanya `transform`/`opacity` saja:
1. **Reveal** — `IntersectionObserver` threshold 0.15, stagger 60ms, `translateY(8px)→0` + opacity, 420ms `cubic-bezier(.2,.7,.3,1)`, sekali per elemen. Maksimal 6 elemen per section.
2. **Parallax panggung** — hanya cover hero detail/katalog saat `pointer:fine` dan `min-width:1024px`: geser ≤12px + scale ≤1.04. Implementasi default: rAF + CSS variable (~30 baris). GSAP+ScrollTrigger hanya jika disetujui (dependency baru).
3. **Progress orbit** — ring/bar mengisi 0→nilai dalam 700ms ease-out saat masuk viewport; sekali.
4. **Micro** — hover/active lift kartu (`translateY(-2px)`, `e2`), sampul `scale(1.03)`, 150–180ms.
5. **Disclosure** — buka/tutup 220ms.

Larangan: `prefers-reduced-motion: reduce` mematikan semua (durasi 0.01ms, tanpa parallax), tidak ada animasi pada input form, tidak ada animasi infinite, tidak ada blur/backdrop-filter besar, tidak ada animasi > 1 per section saat scroll.

## Asset sourcing (how visual assets are produced)
1. **Tier A — Sampul generatif (default, wajib):** `<x-learning.training-cover>` membuat SVG inline dari seed deterministik (`id` + slug judul). 4 motif sudut (orbit rings, strata bands, diffraction grid, node constellation) × 4 palet (`g-orbit`, `g-dawn`, `g-tide`, slate untuk draft/batal). 0 request, 0 file, konsisten di semua layar, aman offline.
2. **Tier B — Vektor orisinal di repo (pasti):** 6 SVG tulisan sendiri di `public/images/learning/`: 3 ilustrasi empty state, 1 overlay grain/mesh panggung, 1 ornamen evaluasi/lembar dokumen, 1 pola sertifikat. Ditulis tangan di repo (kode, bisa direview), tanpa dependensi eksternal.
3. **Tier C — Fotografi kurasi (opsional, butuh persetujuan):** 2–3 banner hero editorial dari Unsplash/Pexels (lisensi bebas komersial), diunduh lokal ke `public/images/learning/photos/*.webp` (≤ 160 KB, lebar 1600px), tidak pernah hotlink; `public/images/learning/SOURCES.md` mencatat URL, penulis, lisensi. Jika ditolak, hero memakai Tier A + Tier B saja.
4. **Tier D — Ikonografi:** SVG inline 1.5px stroke, digambar sendiri per kebutuhan (tidak menambah library ikon).
5. **Ditolak:** AI-generated imagery (lisensi & konsistensi), CDN ikon/foto eksternal, font baru.

## Kerangka komponen (contoh markup yang diusulkan)

Contoh 1 — Hero panggung dengan sampul + ring progres (katalog/detail):
```
<section class="orbit-stage">
  <div class="orbit-stage__art" aria-hidden="true">   <!-- x-training-cover ::variant="hero" -->
  <div class="orbit-stage__scrim"></div>
  <div class="orbit-stage__copy">
    <p class="orbit-eyebrow">Learning / 2026</p>
    <h1>Bangun kemampuan yang dipakai besok.</h1>
    <div class="orbit-stage__meta">12 pelatihan · 4 bulan aktif · 3 mendatang</div>
  </div>
  <x-learning.progress-orbit :value="62" label="Penyelesaian" />
</section>
```

Contoh 2 — Kartu pelatihan dengan sampul generatif:
```
<article class="orbit-card">
  <x-learning.training-cover :training="$training" class="orbit-card__cover" />
  <div class="orbit-card__body">
    <p class="orbit-eyebrow">{{ $training->type === 'external' ? 'External' : 'Internal' }}</p>
    <h3><a href="{{ route('learning.show', $training) }}">{{ $training->title }}</a></h3>
    <p class="orbit-card__meta">{{ $training->dateLabel() }} · {{ $training->location ?: 'Lokasi menyusul' }}</p>
    <div class="orbit-card__foot">
      <x-learning.status-pill :status="$training->status" />
      <x-learning.countdown-pill :training="$training" />
    </div>
  </div>
</article>
```

Contoh 3 — Progress orbit (SVG, tanpa library):
```html
<div class="orbit-ring" style="--orbit-value: 62">
  <svg viewBox="0 0 64 64" role="img" aria-label="Penyelesaian 62 persen">
    <circle cx="32" cy="32" r="26" class="orbit-ring__track"/>
    <circle cx="32" cy="32" r="26" class="orbit-ring__fill"/>
  </svg>
  <span class="orbit-ring__value">62<span>%</span></span>
</div>
```
```css
.orbit-ring__fill { stroke: url(#g-orbit); stroke-linecap: round;
  stroke-dasharray: 163.4; stroke-dashoffset: calc(163.4 - 163.4 * var(--orbit-value) / 100);
  transition: stroke-dashoffset 700ms ease-out; }
```

## Component inventory (revised)

| component | variants | where used |
|---|---|---|
| button | primary / secondary / danger / text | semua layar |
| icon button | default / danger | menu aksi, kontrol baris |
| input / select / textarea | default / readonly / invalid | semua form |
| tabs | underline / segmented | filter status, jadwal, katalog |
| table | dense / document | peserta, evaluasi admin, preview import |
| disclosure | closed / open | grup bulan, detail jadwal/pengajuan |
| chips | status (pending/approved/present/absent/rejected/draft) / countdown | list, kartu, detail |
| **training-cover** (baru) | thumb 56px / card 16:10 / hero 21:9 / admin row 64px | semua kartu, detail, admin |
| **progress-orbit** (baru) | sm 48px / md 72px / lg 112px, determinate | dashboard, detail, evaluasi, post-test |
| **stat-tile** (baru) | default / highlight amber | dashboard HRD, katalog learner |
| **stepper** (baru) | horizontal / compact | detail, post-test, import, pengajuan |
| **section-head** (baru) | default / with action | semua section |
| metric block | value / progress | dashboard HRD |
| empty state | search-empty / data-empty / permission-context, dengan ilustrasi Tier B | semua list |
| alert | success / warning / error | feedback form |

Rule: tidak ada varian komponen di luar daftar ini. Varian baru diedit di sheet ini dulu.

## State matrix (tambahan untuk arah baru)

| komponen | default | hover | focus-visible | active | disabled | loading | empty | error | selected |
|---|---|---|---|---|---|---|---|---|---|
| training-cover | sampul seed | scale 1.03 + scrim naik | ring di link judul | — | — | skeleton 16:10 | pola netral "Tanpa sampul" | — | — |
| progress-orbit | track + fill | tooltip nilai | ring fokus di pembungkus | — | 0% abu | skeleton 0% | 0% + copy | — | — |
| button primary | cobalt e1 | cobalt-dark + glow | 2px ring offset 2 | darker + translateY 1px | muted + alasan | spinner + label tetap | — | — | — |
| kartu pelatihan | e1 | lift -2px + e2 | ring di link | — | opacity 0.7 untuk arsip + label status | skeleton | — | — | — |
| tabs | muted | teks ink | ring | — | — | — | — | — | underline cobalt + teks ink |

## Page composition plan (19 layar)

| screen | panggung visual | komposisi isi |
|---|---|---|
| `learning.index` | banner orbit gelap + featured training (cover besar) | mosaic 12-kolom: kartu unggulan 2:1, sisanya grid sampul; rail bulan sebagai index |
| `learning.show` | cover band 21:9 parallax + judul di atas scrim | 7/5: materi & deskripsi kiri, rail sticky kanan (ring progres, status, form daftar) |
| `learning.schedule` | header ringkas + ring "agenda bulan ini" | timeline per hari: tanggal besar, blok waktu, thumbnail 56px, CTA baris |
| `learning.requests` | stat-tile ringkas | kartu pengajuan dengan cover thumb + stepper status, tab underline |
| `learning.external.create` | panel sheet dengan ilustrasi Tier B | form dua kolom, ringkasan biaya sticky |
| `learning.post-test` | cover mini + stepper 2 langkah | kartu soal tenang, ring skor muncul setelah kirim |
| `learning.subordinates` | header ringkas | kartu bawahan: avatar, cover thumb, status |
| `learning.evaluations.index` | stat-tile + ring | dua panel: form saya / formulir bawahan, kartu dengan ring progres |
| `learning.evaluations.form` | lembar dokumen di atas canvas bertinta | rail indeks section + lembar putih, header progres |
| `learning.evaluations.supervisor` | fokus: canvas gelap redup + lembar putih | satu kolom baca, aksi di bawah |
| `admin.learning.dashboard` | strip hero orbit + KPI tiles | chart tren (fill solid + hatch), daftar pengajuan bercover, filter tahun/bagian |
| `admin.learning.index` | masthead gelap + stat-tile | kontrol pencarian/filter, grup bulan dengan kartu cover admin |
| `admin.learning.form` | masthead + preview cover live | dua kolom; panel target audiens dan jadwal |
| `admin.learning.import` | stepper 1-2-3 | panel upload, tabel preview, ringkasan duplikat |
| `admin.learning.requests` | masthead + stat-tile | antrian review dengan cover thumb, panel keputusan |
| `admin.learning.participants` | masthead + meter kuota | tabel: avatar, status chips, aksi kehadiran inline |
| `admin.learning.materials` | masthead | kartu materi dengan tile tipe file + form tambah |
| `admin.learning.post-test` | masthead + ring hasil | kartu soal, tabel hasil dengan skor orbit |
| `admin.learning.evaluations.index` | masthead + stat-tile | tabel ringkas + filter + export |
| `admin.learning.evaluations.show` | lembar dokumen | detail jawaban per section, aksi reopen/export |

## Build order (5 fase, tiap fase satu approval gate)
1. **Fondasi:** token CSS baru (warna, gradien, elevasi, radius), `training-cover`, `progress-orbit`, `section-head`, `stat-tile`, `stepper`; sheet ini diperbarui bila komponen berubah.
2. **Learner core:** `learning.index` + kartu + grup bulan; `learning.show`; `learning.schedule`.
3. **Learner alur:** `requests`, `external-create`, `post-test`, `evaluations/*`, `subordinates`.
4. **HRD operasional:** dashboard, index, requests, participants, materials.
5. **HRD lanjutan:** form create/edit, import, post-test, evaluations index/show; lalu pass responsif, keyboard, reduced-motion, screenshot desktop+mobile, `npm run build`, `php artisan view:clear`, `php artisan test --filter=LearningTest`.

## Gate checklist
- [x] setiap route punya job dan layout family
- [x] shell dan perilaku mobile terdokumentasi
- [x] token warna/gradien/tipe/gerak lengkap
- [x] sumber aset visual didefinisikan (Tier A–D)
- [x] varian komponen (lama + baru) dideklarasikan
- [x] contoh markup komponen inti disertakan
- [x] state matrix mencakup hover/focus/disabled/loading/empty
- [ ] approval user sebelum implementasi
