# COMMIT-SHEET — Learning Module ("LEARNING ATLAS")

## 1. Peak / Signature
**Signature:** *sampul belajar yang hidup.* Setiap pelatihan punya sampul generatif unik (motif orbital + palet gradien). Puncak visual ada tiga, semuanya berasal dari sistem yang sama:
1. **Katalog (`learning.index`)** — banner orbit gelap dengan satu pelatihan unggulan bercover besar, lalu mosaic kartu bersampul dengan reveal bertahap.
2. **Detail (`learning.show`)** — cover band 21:9 dengan parallax ringan, judul di atas scrim, dan rail kanan berisi **progress orbit** yang terisi saat halaman dibuka.
3. **Dashboard HRD** — strip hero gelap, KPI tiles, dan panel tren dengan fill solid + hatch sanjau (mengikuti preferensi dashboard user: angka KPI di tengah atas, divider tipis, bar solid + sisa hatch).

✗ "animasi keren di semua tempat"
✓ "kamu bisa mengenali pelatihan dari sampulnya dan melihat seberapa jauh progresmu dalam satu pandangan"

## 2. Color
- Basis: cobalt `#2447FF` (hue ≈ 227°). Pasangan komplementer: **amber `#FFB627`** (hue ≈ 40°) untuk badge mendatang/featured dan aksen hangat; penyeimbang dingin: **teal `#12B886`** untuk selesai/hadir; **iris `#6B5BFF`** hanya di dalam gradien sampul/panggung, tidak untuk teks atau latar halaman.
- Netral: ink `#070D1A` / `#0D1726` / `#1E2A44`; canvas `#F4F7FC`; panel `#FFFFFF`; hairline `#DEE6F2`.
- Distribusi: ~70% netral terang, ~20% gelap panggung, ~10% aksen (cobalt mayoritas, amber/teal/rose hanya semantik).
- Gradien hanya di sampul, panggung, dan ring. Tidak ada teks gradien, tidak ada latar gradien penuh halaman.

## 3. Type
- Display: **Manrope** 700/800; body: **Source Sans 3** 400/600 (keduanya sudah dimuat).
- Kontras hierarki lebih kuat dari versi lama: hero `clamp(2rem,3.4vw,3.25rem)` tracking `-0.03em`, section `1.25–1.6rem`, badan 15–16px, eyebrow 11px uppercase.
- Angka metrik: Manrope 800 tabular. Tidak ada font baru.

## 4. Grid break
- Katalog memakai **mosaic 12 kolom**: kartu unggulan mengambil 8 kolom (cover 21:9), satu kartu mendampingi 4 kolom (cover 16:10), sisanya grid 3 kolom. Bukan grid 3-kartu seragam.
- Detail memakai split **7/5** dengan rail sticky; cover band melampaui lebar konten sebesar 24px di kiri-kanan pada desktop (bleed) untuk memutus kesan "kartu di dalam kartu".
- Dashboard HRD memakai strip hero lebar penuh di atas grid 3-KPI + 2-panel.

## 5. Motion budget
Lima keluarga (detail di SYSTEM-SHEET): reveal 420ms stagger 60ms, parallax panggung ≤12px (desktop pointer halus saja), progress orbit 700ms, micro-lift 150–180ms, disclosure 220ms. Semua `transform`/`opacity`. `prefers-reduced-motion` mematikan semuanya. Tidak ada animasi infinite, tidak ada animasi pada input form.
**GSAP/ScrollTrigger:** belum ada di `package.json`. Default implementasi tidak membutuhkannya (IntersectionObserver + rAF ≈ 30 baris). Menambah `gsap` adalah keputusan dependency yang menunggu persetujuan eksplisit; tanpa persetujuan, parallax tetap CSS/rAF.

## 6. Asset sourcing
- **Tier A (default, wajib):** sampul generatif SVG inline dari seed `id + slug judul`; 4 motif × 4 palet; nol aset, nol request, aman offline.
- **Tier B (pasti, ditulis di repo):** 6 SVG orisinal di `public/images/learning/` — 3 ilustrasi empty state, 1 overlay grain panggung, 1 ornamen dokumen evaluasi, 1 pola sertifikat.
- **Tier C (opsional, butuh approval):** 2–3 foto hero dari Unsplash/Pexels, diunduh lokal sebagai WebP ≤160 KB, dicatat di `SOURCES.md`; tidak pernah hotlink.
- **Tier D:** ikon SVG inline 1.5px stroke, digambar sendiri.
- Ditolak: gambar AI, CDN ikon/foto, library ikon baru, font baru.

## 7. Visual references (studi, bukan salin)
| referensi | yang diambil | yang tidak diambil |
|---|---|---|
| LearnHouse design (learnhouse.app/design) — "designed down to the last detail" | disiplin sistem: satu set kartu/tab/chip, status progres per lesson, halaman learner yang "mundur" agar materi menonjol | tata letak persis, warna, komponen dashboard-nya |
| Moodle Re-Design (anisaanuhi.com/moodle-re-design) | panel "Now" (apa yang harus dilakukan sekarang), kartu kursus dengan progres + satu aksi berikutnya, micro-interaction hover | tampilan Moodle itu sendiri |
| Klassio LMS dashboard (jakaria.design) | gagasan "progress insights" sebagai elemen visual utama, bukan angka kecil di pojok | struktur menu SaaS dan komponen billing |
| Learnin landing UI (dribbble.com/shots/27943054) | komposisi hero berlapis: kartu mengapung + objek abstrak + preview dashboard | foto stok, maskot, dan landing-page marketing |
| Okulistik (pixelatecreative.com/works/okulistik) | sistem ilustrasi kustom yang konsisten untuk seluruh produk | gaya ilustrasi kartun anak sekolah |
| Visionlearning modernization (avidanodigital.com/work/visionlearning) | ilustrasi yang menjelaskan konsep, aksesibilitas sejak awal | palet hijau dan struktur situs |
| Top Education UI trends 2025 (lollypop.design blog) | progress streaks & milestone yang memotivasi tanpa gamifikasi berlebihan | pola swipe-TikTok untuk modul internal |
| IntelliCourse, UX Design Awards 2025 (ux-design-awards.com) | personalisasi jalur belajar yang terlihat | asisten AI yang tidak ada di backend ini |

Catatan: tidak ada aset, ilustrasi, avatar, atau tata letak yang disalin dari referensi di atas.

## 8. Reflex check
a) **AI-LMS generik:** kartu putih `rounded-2xl`, biru-ke-indigo, 4 KPI card, grid 3 kartu identik, tab pill di mana-mana, hero teks polos.
b) **AI menghindari (a) versi lama kita:** kertas putih serba tipis, hero gelap teks saja, nyaris tanpa gambar — terasa seperti dokumen internal, bukan produk belajar.
c) **Arah ORBIT:** panggung gelap berlapis dengan sampul generatif yang menjadi identitas tiap pelatihan; permukaan terang untuk membaca; amber hangat sebagai aksen komplementer; progres sebagai orbit; grid mosaic dan cover bleed memutus simetri kartu; motion terukur yang mengarahkan mata.

## 9. House tells broken
1. **Monoton teks** → setiap kartu/pelatihan punya sampul generatif; hero membawa komposisi visual, bukan sekadar judul.
2. **Hero gelap tanpa gambar** → panggung = gradien + motif orbital + grain + scrim, bukan blok `#0d1726` datar.
3. **Semua kartu sama** → kartu unggulan 2x, kartu standar, baris agenda, dan baris tabel punya komposisi berbeda dalam satu sistem.
4. **Animasi nol / dekoratif** → lima keluarga gerak yang semuanya menandai posisi, progres, atau fokus.
5. **Pill di semua tempat** → chip hanya untuk status dan hitungan; tab memakai underline; stepper memakai garis progres.

## 10. Contoh komponen (ringkas)
- **Progress orbit:** ring SVG `stroke-dasharray` 163.4 untuk r=26, `stroke-dashoffset` dikendalikan `--orbit-value`, animasi 700ms ease-out, nilai di tengah Manrope 800.
- **Training cover thumb:** 56×56 radius 14, motif minimal (satu busur + satu titik orbit), dipakai di jadwal, pengajuan, peserta admin.
- **Stat tile:** ikon 36px tint cobalt/amber, label 12px muted, angka Manrope 32px, tren kecil opsional; border hairline, e1.
- **Stepper:** 3–4 langkah, langkah selesai titik teal, langkah aktif cincin cobalt + label tebal, langkah belum abu.

## Scope guard
- Jangan ubah modul lain, controller, model, route, migration, policy, atau auth.
- Pertahankan semua nama route, form action, CSRF, nama input, validasi, dan semantik tombol.
- Jangan tambah React/Vue, endpoint baru, atau dependency baru (termasuk `gsap`) tanpa persetujuan.
- Data yang tidak ada di schema (mis. thumbnail/foto pelatihan, rating, level) tidak boleh dirender. Sampul berasal dari generator, bukan kolom baru.
- Komponen baru masuk ke `SYSTEM-SHEET.md` sebelum dibuat.

## Keputusan yang menunggu persetujuan
1. Arah "ORBIT" ini dipakai sebagai arah final?
2. Tier C (foto hero Unsplash/Pexels diunduh lokal) dipakai, atau cukup Tier A+B (generatif + vektor orisinal)?
3. Parallax: implementasi CSS/rAF tanpa dependency, atau setujui `npm install gsap` untuk ScrollTrigger?
4. Apakah font display tambahan boleh (mis. Sora/Space Grotesk) atau tetap Manrope + Source Sans 3?
5. Mulai implementasi dari Fase 1 (fondasi token + 5 komponen baru) setelah approval?

---

## 11. REVISION — "LEARNING ATLAS" (menggantikan ORBIT)

Arah ORBIT dinilai masih generik: panggung gelap + kartu putih membulat + KPI tile. Revisi total:

- **Konsep:** atlas/arsip lapangan. Modul belajar terasa seperti arsip institusi yang hidup: indeks bernomor, spine bulan, lembar evaluasi, papan jadwal — bukan dashboard SaaS.
- **Palet:** ink `#101828`, paper `#EEF1F5`, plate `#FFFFFF`, cobalt `#1D3FFF`, saffron `#D99A2B` (aksen hangat), cyan `#0E7C8C`. Tidak ada gradien ungu-biru. Tidak ada cream/beige.
- **Tipe:** Manrope 800 display dengan skala tegas (hero `clamp(2.4rem, 5vw, 4.2rem)`), Source Sans 3 body, label mikro uppercase `0.18em` tracking. Angka memakai `tabular-nums`.
- **Bentuk:** radius 2–4px, hairline `rgba(16,24,40,.14)`, garis atas tebal 2px ink untuk panel; bayangan hampir nol. Kartu putih bersih berbayang dihapus.
- **Komposisi:** grid 12 kolom asimetris, spine bulan, folio angka besar, rail margin, lembar evaluasi bergaya dokumen.
- **Motion (GSAP):** 3 keluarga — (1) shell/panel entrance clip+stagger 420–620ms, (2) archive rows stagger 45ms, (3) metric/progress draw 700–900ms. ScrollTrigger hanya untuk reveal section. `prefers-reduced-motion` mematikan.
- **Flowbite:** Drawer (sidebar mobile), Dropdown, Accordion, Tooltip, Alert, Modal, Tabs — distyling ulang ke sistem Atlas.
- **Anti-reflex:** bukan dark-mode-only, bukan kartu membulat, bukan hero-metric template, bukan emoji.
