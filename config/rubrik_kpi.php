<?php

/*

  Rubrik Penilaian KPI (pilih mutu, lalu skor di rentang mutu itu)

  Dipakai form penilaian pegawai (Evaluation) dan pejabat (OfficialEvaluation).
  Penilai memilih mutu (Istimewa dst.) lalu mengisi skor di rentang mutu itu; rentang
  skornya diambil dari Evaluation::SCALE. Per aspek:
    - 'deskripsi'   : penjelasan aspek
    - 'sumber_data' : Sumber Data / Bukti
    - 'target'      : Target / Standar
    - 'indikator'   : kriteria untuk tiap mutu 5..1 (5 = Istimewa)

  Kunci aspek = kunci di App\Models\Evaluation::WEIGHTS (pegawai) dan
  App\Models\OfficialEvaluation::WEIGHTS (pejabat).
*/
return [

    // Label mutu, urut dari tertinggi; dipasangkan dengan SCALE (I/A/B/C/D) dari atas ke bawah.
    'mutu' => [
        5 => 'Istimewa',
        4 => 'Sangat Baik',
        3 => 'Baik / Sesuai Harapan',
        2 => 'Cukup / Perlu Perbaikan',
        1 => 'Kurang / Tidak Memenuhi Harapan',
    ],

    'pegawai' => [

        'pengetahuan_kerja' => [
            'deskripsi'   => 'Pemahaman terhadap SOP, kebijakan, instruksi kerja, dan pengetahuan teknis sesuai jabatan',
            'sumber_data' => 'Tes pengetahuan, observasi atasan, hasil audit SOP',
            'target'      => 'Memahami SOP dan instruksi kerja; nilai tes/validasi minimal 80%',
            'indikator'   => [
                5 => 'Menguasai seluruh pengetahuan kerja dan mampu menjelaskan serta menerapkan SOP secara mandiri; dapat menjadi rujukan rekan kerja.',
                4 => 'Menguasai pengetahuan kerja dengan sangat baik dan mampu menangani variasi pekerjaan tanpa banyak arahan.',
                3 => 'Memahami dan menerapkan SOP serta instruksi kerja sesuai standar jabatan.',
                2 => 'Pemahaman belum konsisten; masih memerlukan arahan atau konfirmasi berulang.',
                1 => 'Tidak memahami atau berulang kali mengabaikan SOP/instruksi sehingga pekerjaan tidak memenuhi standar.',
            ],
        ],

        'penguasaan_peralatan' => [
            'deskripsi'   => 'Kemampuan menggunakan mesin, alat kerja, aplikasi, sistem informasi, dan perangkat pendukung pekerjaan',
            'sumber_data' => 'Checklist kompetensi, catatan penggunaan alat/sistem',
            'target'      => 'Menggunakan alat/perangkat dengan benar, aman, dan sesuai prosedur',
            'indikator'   => [
                5 => 'Menguasai seluruh alat/sistem relevan, menggunakannya dengan aman dan efisien, serta mampu membantu orang lain.',
                4 => 'Mengoperasikan alat/sistem secara mandiri, benar, aman, dan efisien dalam berbagai kondisi kerja.',
                3 => 'Mengoperasikan alat/sistem sesuai prosedur dengan hasil yang memenuhi standar.',
                2 => 'Sering memerlukan bantuan atau melakukan kesalahan penggunaan yang perlu dikoreksi.',
                1 => 'Tidak mampu menggunakan alat/sistem sesuai prosedur atau menimbulkan risiko keselamatan/kerusakan.',
            ],
        ],

        'volume_kerja' => [
            'deskripsi'   => 'Jumlah pekerjaan yang diselesaikan dibandingkan target yang ditetapkan',
            'sumber_data' => 'Laporan output, daftar pekerjaan, target kerja',
            'target'      => 'Realisasi output mencapai minimal 100% target yang disepakati',
            'indikator'   => [
                5 => 'Realisasi output melampaui target secara signifikan dan tetap menjaga mutu serta keselamatan.',
                4 => 'Realisasi output konsisten melampaui target yang disepakati dengan mutu tetap terjaga.',
                3 => 'Realisasi output mencapai 100% target yang disepakati.',
                2 => 'Realisasi output mencapai 80–99% target atau pencapaian belum konsisten.',
                1 => 'Realisasi output di bawah 80% target tanpa alasan yang dapat diterima.',
            ],
        ],

        'mutu_tanggung_jawab' => [
            'deskripsi'   => 'Akurasi, ketelitian, kelengkapan, ketepatan waktu, dan tingkat kesalahan hasil kerja',
            'sumber_data' => 'Hasil pemeriksaan, laporan kesalahan/rework, audit mutu',
            'target'      => 'Hasil kerja sesuai standar mutu dan batas toleransi kesalahan',
            'indikator'   => [
                5 => 'Hasil kerja sangat akurat dan lengkap; mencegah kesalahan serta membantu meningkatkan standar mutu.',
                4 => 'Hasil kerja melampaui standar mutu dengan koreksi yang sangat minimal.',
                3 => 'Hasil kerja memenuhi standar mutu, kelengkapan, dan ketepatan waktu yang ditetapkan.',
                2 => 'Kesalahan/revisi berulang atau ketepatan waktu belum konsisten.',
                1 => 'Kesalahan material atau kelalaian berdampak nyata dan berulang.',
            ],
        ],

        'disiplin_dedikasi_loyalitas' => [
            'deskripsi'   => 'Kehadiran, ketepatan waktu, kepatuhan terhadap peraturan, komitmen, dan tanggung jawab terhadap kepentingan perusahaan',
            'sumber_data' => 'Data absensi, ketepatan waktu, catatan kepatuhan',
            'target'      => 'Mematuhi peraturan, jadwal, dan tanggung jawab kerja',
            'indikator'   => [
                5 => 'Menjadi teladan dalam disiplin, kepatuhan, komitmen, dan menjaga kepentingan perusahaan secara etis.',
                4 => 'Sangat konsisten mematuhi aturan, tepat waktu, dan menuntaskan tanggung jawab tanpa perlu diingatkan.',
                3 => 'Mematuhi aturan, jadwal, dan tanggung jawab kerja sesuai standar.',
                2 => 'Ketepatan waktu, kepatuhan, atau komitmen kerja belum konsisten.',
                1 => 'Pelanggaran berulang atau mengabaikan tanggung jawab kerja.',
            ],
        ],

        'prakarsa' => [
            'deskripsi'   => 'Inisiatif, kemampuan mengidentifikasi masalah, memberikan ide perbaikan, dan mengambil tindakan sesuai kewenangan',
            'sumber_data' => 'Usulan perbaikan, catatan penyelesaian masalah',
            'target'      => 'Menunjukkan inisiatif yang relevan sesuai kewenangan dan kebutuhan kerja',
            'indikator'   => [
                5 => 'Menginisiasi dan menuntaskan perbaikan berdampak besar yang hasilnya terukur dan dapat diterapkan lebih luas.',
                4 => 'Aktif mengidentifikasi peluang/masalah dan menjalankan perbaikan bermanfaat secara mandiri.',
                3 => 'Memberikan ide atau bertindak proaktif saat diperlukan sesuai kewenangan.',
                2 => 'Inisiatif terbatas dan umumnya menunggu arahan untuk menyelesaikan masalah.',
                1 => 'Pasif dan tidak mengambil tindakan atas masalah yang berada dalam kewenangannya.',
            ],
        ],

        'daya_serap' => [
            'deskripsi'   => 'Kemampuan memahami instruksi, mempelajari hal baru, menerima umpan balik, dan menerapkan hasil pembelajaran',
            'sumber_data' => 'Evaluasi pelatihan, observasi penerapan instruksi',
            'target'      => 'Memahami instruksi/umpan balik dan menerapkannya sesuai standar',
            'indikator'   => [
                5 => 'Sangat cepat mempelajari hal baru, menerapkannya tepat, dan mampu membagikan pengetahuan kepada rekan.',
                4 => 'Cepat memahami arahan/hal baru dan menerapkannya secara mandiri dengan tepat.',
                3 => 'Memahami dan menerapkan arahan setelah penjelasan normal.',
                2 => 'Membutuhkan pengulangan atau arahan berulang untuk tugas yang sama.',
                1 => 'Sulit memahami atau tidak menerapkan arahan/umpan balik.',
            ],
        ],

        'kerajinan' => [
            'deskripsi'   => 'Konsistensi dalam bekerja, pemanfaatan waktu kerja, ketekunan, dan penyelesaian tugas tanpa penundaan yang tidak beralasan',
            'sumber_data' => 'Pemantauan penyelesaian tugas, observasi atasan',
            'target'      => 'Konsisten menyelesaikan tugas dan menggunakan waktu kerja secara produktif',
            'indikator'   => [
                5 => 'Sangat produktif dan tekun secara konsisten serta menjadi teladan dalam pemanfaatan waktu dan penyelesaian tugas.',
                4 => 'Konsisten produktif, tekun, dan menyelesaikan tugas lebih awal tanpa mengurangi mutu.',
                3 => 'Menyelesaikan tugas sesuai jadwal dan menggunakan waktu kerja secara produktif.',
                2 => 'Produktivitas tidak konsisten atau sering menunda tugas.',
                1 => 'Sering meninggalkan atau menunda tugas tanpa alasan yang dapat diterima.',
            ],
        ],

        'kerjasama' => [
            'deskripsi'   => 'Komunikasi, koordinasi lintas fungsi, berbagi informasi, membantu tim, dan menyelesaikan konflik secara profesional',
            'sumber_data' => 'Umpan balik lintas fungsi, evaluasi tim, catatan koordinasi',
            'target'      => 'Berkomunikasi efektif, memenuhi komitmen tim, dan mendukung target bersama',
            'indikator'   => [
                5 => 'Menjadi penggerak kolaborasi, membantu menyelesaikan konflik, dan meningkatkan efektivitas kerja tim.',
                4 => 'Aktif membantu tim, berkoordinasi efektif, dan menyelesaikan perbedaan secara profesional.',
                3 => 'Bekerja sama dan berkomunikasi dengan baik dalam pekerjaan rutin.',
                2 => 'Koordinasi kurang konsisten dan kadang menghambat pekerjaan tim.',
                1 => 'Tidak kooperatif atau berulang kali menghambat kerja sama tim.',
            ],
        ],
    ],

    'pejabat' => [

        'kepemimpinan' => [
            'deskripsi'   => 'Kemampuan mengarahkan, membimbing, mengendalikan, dan mengembangkan anggota tim untuk mencapai target kerja yang ditetapkan',
            'sumber_data' => 'Evaluasi tim, pencapaian target unit, umpan balik bawahan',
            'target'      => 'Mengarahkan tim dengan jelas, memberi teladan, mengelola kinerja, dan memastikan target unit tercapai',
            'indikator'   => [
                5 => 'Menjadi teladan strategis, mengembangkan pemimpin/tim, dan menghasilkan peningkatan kinerja unit yang terukur.',
                4 => 'Menetapkan arah jelas, membina tim secara konsisten, serta mengatasi hambatan kinerja secara proaktif.',
                3 => 'Memberi arahan, memantau, dan mengendalikan tim untuk memenuhi target unit.',
                2 => 'Arahan, pembinaan, atau pengawasan belum konsisten sehingga kinerja tim beberapa kali terganggu.',
                1 => 'Tidak memberikan arahan/pengawasan memadai atau perilaku kepemimpinan merugikan tim.',
            ],
        ],

        'kemampuan_merencanakan_mengoordinasikan' => [
            'deskripsi'   => 'Kemampuan menyusun rencana kerja, menentukan prioritas, mengalokasikan sumber daya, serta mengatur pelaksanaan pekerjaan secara sistematis dan efisien',
            'sumber_data' => 'Rencana kerja, jadwal, alokasi sumber daya, realisasi program',
            'target'      => 'Rencana kerja terukur, prioritas jelas, sumber daya teralokasi, dan realisasi dipantau berkala',
            'indikator'   => [
                5 => 'Rencana strategis antisipatif, terukur, dan menghasilkan pemanfaatan sumber daya yang unggul serta berkelanjutan.',
                4 => 'Rencana lengkap dan terukur; prioritas, jadwal, serta sumber daya dikelola sangat efektif.',
                3 => 'Rencana kerja dan pembagian tugas jelas serta pelaksanaan dipantau sesuai kebutuhan.',
                2 => 'Perencanaan atau koordinasi sering perlu diperbaiki; beberapa target terlambat.',
                1 => 'Tidak ada perencanaan memadai; sumber daya dan jadwal tidak terkendali.',
            ],
        ],

        'kemampuan_analisa_evaluasi_pengambilan_keputusan' => [
            'deskripsi'   => 'Kemampuan mengidentifikasi masalah, mengolah informasi, mengevaluasi alternatif solusi, serta mengambil keputusan secara objektif, tepat waktu, dan bertanggung jawab',
            'sumber_data' => 'Analisis masalah, laporan evaluasi, dokumentasi keputusan',
            'target'      => 'Keputusan tepat waktu berdasarkan data, risiko, dampak, dan alternatif solusi yang relevan',
            'indikator'   => [
                5 => 'Menghasilkan keputusan strategis berbasis data dan risiko dengan dampak positif terukur serta pencegahan masalah berulang.',
                4 => 'Analisis menyeluruh berbasis data/risiko; keputusan tepat waktu dengan dampak terukur.',
                3 => 'Menganalisis informasi utama dan mengambil keputusan yang sesuai dengan kewenangan.',
                2 => 'Analisis kurang mendalam atau keputusan sering tertunda/perlu koreksi.',
                1 => 'Keputusan tidak didukung fakta atau berulang kali menimbulkan masalah signifikan.',
            ],
        ],

        'kemampuan_memotivasi_aplikasi_manajemen' => [
            'deskripsi'   => 'Kemampuan membangun motivasi kerja, mendorong keterlibatan anggota tim, serta menerapkan prinsip dan fungsi manajemen untuk meningkatkan produktivitas dan pencapaian target',
            'sumber_data' => 'Umpan balik tim, rencana tindak lanjut, penerapan metode manajemen',
            'target'      => 'Mampu memotivasi tim dan menerapkan metode manajemen yang sesuai untuk mencapai sasaran',
            'indikator'   => [
                5 => 'Membangun budaya kinerja tinggi dan menerapkan praktik manajemen yang terbukti meningkatkan hasil unit secara berkelanjutan.',
                4 => 'Memotivasi tim secara efektif dan menerapkan metode manajemen yang meningkatkan hasil kerja.',
                3 => 'Memotivasi tim dan menerapkan metode manajemen sesuai kebutuhan pekerjaan.',
                2 => 'Motivasi atau penerapan metode manajemen belum konsisten dan dampaknya terbatas.',
                1 => 'Tidak mampu menjaga motivasi atau tidak menerapkan pengelolaan yang diperlukan.',
            ],
        ],

        'tanggung_jawab_manajemen' => [
            'deskripsi'   => 'Kemampuan menjalankan tanggung jawab jabatan, mengendalikan pencapaian sasaran, mengelola sumber daya, serta mempertanggungjawabkan hasil dan konsekuensi keputusan yang diambil',
            'sumber_data' => 'Pencapaian KPI unit, kepatuhan, laporan, tindak lanjut masalah',
            'target'      => 'Bertanggung jawab atas hasil unit, penggunaan sumber daya, kepatuhan, dan tindak lanjut masalah',
            'indikator'   => [
                5 => 'Menjadi teladan akuntabilitas; mengantisipasi risiko dan memastikan hasil, sumber daya, serta kepatuhan unit sangat terkendali.',
                4 => 'Akuntabel penuh atas hasil, sumber daya, kepatuhan, dan tindak lanjut; proaktif mengendalikan risiko.',
                3 => 'Memenuhi tanggung jawab pengelolaan dan melaporkan hasil sesuai ketentuan.',
                2 => 'Tindak lanjut, pelaporan, atau pengendalian sumber daya belum konsisten.',
                1 => 'Mengabaikan tanggung jawab manajerial atau tidak menindaklanjuti masalah penting.',
            ],
        ],

        'kerjasama' => [
            'deskripsi'   => 'Kemampuan membangun hubungan kerja yang efektif, berkoordinasi dengan pihak lain, serta berkontribusi terhadap pencapaian tujuan bersama',
            'sumber_data' => 'Catatan koordinasi, umpan balik lintas departemen, hasil kerja bersama',
            'target'      => 'Membangun koordinasi lintas fungsi dan menyelesaikan hambatan bersama secara profesional',
            'indikator'   => [
                5 => 'Membangun kemitraan lintas fungsi yang strategis dan menyelesaikan hambatan kompleks dengan hasil terukur.',
                4 => 'Mendorong kolaborasi lintas fungsi dan menyelesaikan konflik secara konstruktif.',
                3 => 'Berkoordinasi efektif dan memenuhi komitmen kerja bersama.',
                2 => 'Koordinasi tidak konsisten sehingga beberapa pekerjaan terhambat.',
                1 => 'Tidak kooperatif atau berulang kali menghambat kerja lintas fungsi.',
            ],
        ],

        'prakarsa' => [
            'deskripsi'   => 'Kemampuan menunjukkan inisiatif untuk mengidentifikasi peluang, mengantisipasi masalah, dan mengusulkan atau melaksanakan perbaikan tanpa harus selalu menunggu instruksi',
            'sumber_data' => 'Usulan perbaikan, inisiatif proyek, bukti implementasi',
            'target'      => 'Menginisiasi perbaikan yang relevan dalam kewenangan dan menindaklanjutinya hingga terukur',
            'indikator'   => [
                5 => 'Menginisiasi inovasi/perbaikan berdampak luas yang menghasilkan manfaat terukur bagi perusahaan.',
                4 => 'Menginisiasi dan menuntaskan perbaikan berdampak nyata dengan hasil terukur.',
                3 => 'Mengajukan atau menjalankan inisiatif yang relevan saat diperlukan.',
                2 => 'Cenderung menunggu arahan; tindak lanjut inisiatif terbatas.',
                1 => 'Pasif dan tidak mengambil tindakan atas masalah dalam kewenangannya.',
            ],
        ],

        'integritas' => [
            'deskripsi'   => 'Konsistensi dalam bertindak jujur, adil, disiplin, dan bertanggung jawab serta mematuhi peraturan, etika kerja, dan nilai-nilai perusahaan',
            'sumber_data' => 'Kepatuhan kebijakan, audit, konsistensi keputusan, laporan insiden',
            'target'      => 'Jujur, konsisten, transparan, menjaga kerahasiaan, dan menghindari konflik kepentingan',
            'indikator'   => [
                5 => 'Menjadi teladan integritas; konsisten transparan, adil, dan membangun budaya etika serta akuntabilitas.',
                4 => 'Konsisten jujur, adil, transparan, menjaga kerahasiaan, dan menjadi teladan.',
                3 => 'Bertindak jujur dan mematuhi kebijakan serta etika kerja.',
                2 => 'Ada inkonsistensi dalam transparansi atau kepatuhan yang perlu diperbaiki.',
                1 => 'Terbukti melakukan pelanggaran integritas atau menyalahgunakan kewenangan.',
            ],
        ],

        'pengetahuan_teknik_operasi' => [
            'deskripsi'   => 'Penguasaan pengetahuan teknis mengenai proses operasional, prosedur kerja, penggunaan peralatan, standar mutu, keselamatan kerja, serta kemampuan menerapkan pengetahuan tersebut untuk menjaga kelancaran operasi',
            'sumber_data' => 'Evaluasi teknis, audit proses, kepatuhan SOP, hasil pemecahan masalah',
            'target'      => 'Memahami proses operasional, standar teknis, mutu, keselamatan, dan mampu menangani masalah sesuai kewenangan',
            'indikator'   => [
                5 => 'Menjadi rujukan teknis; mengoptimalkan proses dan mencegah risiko kompleks dengan hasil mutu/efisiensi terukur.',
                4 => 'Menguasai proses dan standar teknis; menyelesaikan masalah kompleks serta mencegah risiko.',
                3 => 'Memahami proses operasi dan menerapkan SOP/standar teknis dengan benar.',
                2 => 'Pengetahuan teknis belum memadai untuk beberapa masalah rutin.',
                1 => 'Tidak memahami standar proses penting sehingga menimbulkan risiko/kesalahan.',
            ],
        ],
    ],
];
