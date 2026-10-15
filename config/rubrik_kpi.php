<?php

/*

  Rubrik Penilaian KPI (skala 1-4)

  Dipakai form penilaian pegawai (Evaluation). Tiap aspek dinilai 1-4;
  'indikator' berisi kriteria untuk masing-masing skor.
 
  Kunci aspek = kunci di App\Models\Evaluation::WEIGHTS. Aspek tanpa
  'indikator' tetap tampil dengan label mutu umum ('mutu').
*/
return [

    // Label mutu umum untuk tiap skor.
    'mutu' => [
        4 => 'Sangat Baik',
        3 => 'Baik / Sesuai Harapan',
        2 => 'Perlu Perbaikan',
        1 => 'Tidak Memenuhi Harapan',
    ],

    'pegawai' => [

        'pengetahuan_kerja' => [
            'judul'     => 'Pengetahuan Kerja',
            'deskripsi' => 'Pemahaman terhadap SOP, kebijakan, instruksi kerja, dan pengetahuan teknis sesuai jabatan',
            'sumber_data' => 'Tes pengetahuan, observasi atasan, hasil audit SOP',
            'target'      => 'Memahami SOP dan instruksi kerja; nilai tes/validasi minimal 80%',
            'indikator' => [
                4 => 'Mampu menjelaskan dan menerapkan seluruh SOP/ketentuan relevan secara mandiri',
                3 => 'Memahami sebagian besar SOP; sesekali memerlukan konfirmasi',
                2 => 'Pemahaman belum konsisten; sering membutuhkan arahan',
                1 => 'Tidak memahami atau berulang kali mengabaikan SOP/instruksi',
            ],
        ],

        'penguasaan_peralatan' => [
            'deskripsi' => 'Kemampuan menggunakan mesin, alat kerja, aplikasi, sistem informasi, dan perangkat pendukung pekerjaan',
            'sumber_data' => 'Checklist kompetensi, catatan penggunaan alat/sistem',
            'target'      => 'Menggunakan alat/perangkat dengan benar, aman, dan sesuai prosedur',
            'indikator' => [
                4 => 'Mengoperasikan seluruh alat/sistem relevan secara benar, aman, dan mandiri',
                3 => 'Mengoperasikan alat/sistem dengan benar dengan sedikit bantuan',
                2 => 'Sering memerlukan bantuan atau melakukan kesalahan penggunaan',
                1 => 'Tidak mampu menggunakan alat/sistem sesuai prosedur atau berisiko',
            ],
        ],

        'volume_kerja' => [
            'deskripsi' => 'Jumlah pekerjaan yang diselesaikan dibandingkan target yang ditetapkan',
            'sumber_data' => 'Laporan output, daftar pekerjaan, target kerja',
            'target'      => 'Realisasi output mencapai minimal 100% target yang disepakati',
            'indikator' => [
                4 => 'Realisasi output ≥100% dari target yang disepakati',
                3 => 'Realisasi output 90–99% dari target',
                2 => 'Realisasi output 80–89% dari target',
                1 => 'Realisasi output <80% dari target',
            ],
        ],

        'mutu_tanggung_jawab' => [
            'deskripsi' => 'Akurasi, ketelitian, kelengkapan, ketepatan waktu, dan tingkat kesalahan hasil kerja',
            'sumber_data' => 'Hasil pemeriksaan, laporan kesalahan/rework, audit mutu',
            'target'      => 'Hasil kerja sesuai standar mutu dan batas toleransi kesalahan',
            'indikator' => [
                4 => 'Hasil kerja akurat, lengkap, tepat waktu; tidak ada kesalahan material',
                3 => 'Hasil kerja memenuhi standar; terdapat koreksi minor yang wajar',
                2 => 'Kesalahan/revisi berulang atau ketepatan waktu belum konsisten',
                1 => 'Kesalahan material/kelalaian berdampak nyata dan berulang',
            ],
        ],

        'disiplin_dedikasi_loyalitas' => [
            'deskripsi' => 'Kehadiran, ketepatan waktu, kepatuhan terhadap peraturan, komitmen, dan tanggung jawab terhadap kepentingan perusahaan',
            'sumber_data' => 'Data absensi, ketepatan waktu, catatan kepatuhan',
            'target'      => 'Mematuhi peraturan, jadwal, dan tanggung jawab kerja',
            'indikator' => [
                4 => 'Sangat konsisten patuh aturan, tepat waktu, dan menuntaskan tanggung jawab',
                3 => 'Mematuhi aturan dan tanggung jawab; penyimpangan minor jarang terjadi',
                2 => 'Pelanggaran/ketidaktepatan atau komitmen kerja belum konsisten',
                1 => 'Pelanggaran berulang atau mengabaikan tanggung jawab kerja',
            ],
        ],

        'prakarsa' => [
            'deskripsi' => 'Inisiatif, kemampuan mengidentifikasi masalah, memberikan ide perbaikan, dan mengambil tindakan sesuai kewenangan',
            'sumber_data' => 'Usulan perbaikan, catatan penyelesaian masalah',
            'target'      => 'Menunjukkan inisiatif yang relevan sesuai kewenangan dan kebutuhan kerja',
            'indikator' => [
                4 => 'Proaktif mengidentifikasi masalah dan menjalankan perbaikan bermanfaat',
                3 => 'Memberikan ide atau bertindak proaktif saat diperlukan',
                2 => 'Inisiatif terbatas; umumnya menunggu arahan',
                1 => 'Pasif dan tidak mengambil tindakan atas masalah dalam kewenangannya',
            ],
        ],

        'daya_serap' => [
            'deskripsi' => 'Kemampuan memahami instruksi, mempelajari hal baru, menerima umpan balik, dan menerapkan hasil pembelajaran',
            'sumber_data' => 'Evaluasi pelatihan, observasi penerapan instruksi',
            'target'      => 'Memahami instruksi/umpan balik dan menerapkannya sesuai standar',
            'indikator' => [
                4 => 'Cepat memahami hal baru dan menerapkannya secara mandiri dengan tepat',
                3 => 'Memahami dan menerapkan arahan setelah penjelasan normal',
                2 => 'Membutuhkan pengulangan/arahan berulang untuk tugas yang sama',
                1 => 'Sulit memahami atau tidak menerapkan arahan/umpan balik',
            ],
        ],

        'kerajinan' => [
            'deskripsi' => 'Konsistensi dalam bekerja, pemanfaatan waktu kerja, ketekunan, dan penyelesaian tugas tanpa penundaan yang tidak beralasan',
            'sumber_data' => 'Pemantauan penyelesaian tugas, observasi atasan',
            'target'      => 'Konsisten menyelesaikan tugas dan menggunakan waktu kerja secara produktif',
            'indikator' => [
                4 => 'Konsisten produktif, tekun, dan menyelesaikan tugas tanpa perlu diingatkan',
                3 => 'Umumnya tekun dan menyelesaikan tugas sesuai jadwal',
                2 => 'Produktivitas tidak konsisten atau sering menunda tugas',
                1 => 'Sering meninggalkan tugas/menunda tanpa alasan yang dapat diterima',
            ],
        ],

        'kerjasama' => [
            'deskripsi' => 'Komunikasi, koordinasi lintas fungsi, berbagi informasi, membantu tim, dan menyelesaikan konflik secara profesional',
            'sumber_data' => 'Umpan balik lintas fungsi, evaluasi tim, catatan koordinasi',
            'target'      => 'Berkomunikasi efektif, memenuhi komitmen tim, dan mendukung target bersama',
            'indikator' => [
                4 => 'Aktif membantu tim, koordinasi efektif, dan menyelesaikan perbedaan secara profesional',
                3 => 'Bekerja sama dan berkomunikasi dengan baik dalam pekerjaan rutin',
                2 => 'Koordinasi kurang konsisten dan kadang menghambat pekerjaan tim',
                1 => 'Tidak kooperatif atau berulang kali menghambat kerja sama tim',
            ],
        ],
    ],

    'pejabat' => [

        'kepemimpinan' => [
            'deskripsi' => 'Kemampuan mengarahkan, membimbing, mengendalikan, dan mengembangkan anggota tim untuk mencapai target kerja yang ditetapkan',
            'sumber_data' => 'Evaluasi tim, pencapaian target unit, umpan balik bawahan',
            'target'      => 'Mengarahkan tim dengan jelas, memberi teladan, mengelola kinerja, dan memastikan target unit tercapai',
            'indikator' => [
                4 => 'Menetapkan arah yang jelas, menjadi teladan, membina tim, dan mengatasi hambatan kinerja',
                3 => 'Memberi arahan dan memantau tim secara efektif dalam pekerjaan rutin',
                2 => 'Arahan atau pembinaan belum konsisten sehingga kinerja tim beberapa kali terganggu',
                1 => 'Tidak memberikan arahan/pengawasan memadai atau perilaku kepemimpinan merugikan tim',
            ],
        ],

        'kemampuan_merencanakan_mengoordinasikan' => [
            'deskripsi' => 'Kemampuan menyusun rencana kerja, menentukan prioritas, mengalokasikan sumber daya, serta mengatur pelaksanaan pekerjaan secara sistematis dan efisien',
            'sumber_data' => 'Rencana kerja, jadwal, alokasi sumber daya, realisasi program',
            'target'      => 'Rencana kerja terukur, prioritas jelas, sumber daya teralokasi, dan realisasi dipantau berkala',
            'indikator' => [
                4 => 'Rencana lengkap, terukur, antisipatif; prioritas dan sumber daya sangat efektif',
                3 => 'Rencana kerja dan pembagian tugas jelas serta umumnya tepat waktu',
                2 => 'Perencanaan atau koordinasi sering perlu diperbaiki; beberapa target terlambat',
                1 => 'Tidak ada perencanaan memadai; sumber daya dan jadwal tidak terkendali',
            ],
        ],

        'kemampuan_analisa_evaluasi_pengambilan_keputusan' => [
            'deskripsi' => 'Kemampuan mengidentifikasi masalah, mengolah informasi, mengevaluasi alternatif solusi, serta mengambil keputusan secara objektif, tepat waktu, dan bertanggung jawab',
            'sumber_data' => 'Analisis masalah, laporan evaluasi, dokumentasi keputusan',
            'target'      => 'Keputusan tepat waktu berdasarkan data, risiko, dampak, dan alternatif solusi yang relevan',
            'indikator' => [
                4 => 'Analisis berbasis data dan risiko; keputusan tepat waktu dengan dampak terukur',
                3 => 'Menganalisis informasi utama dan mengambil keputusan yang sesuai',
                2 => 'Analisis kurang mendalam atau keputusan sering tertunda/perlu koreksi',
                1 => 'Keputusan tidak didukung fakta atau berulang kali menimbulkan masalah signifikan',
            ],
        ],

        'kemampuan_memotivasi_aplikasi_manajemen' => [
            'deskripsi' => 'Kemampuan membangun motivasi kerja, mendorong keterlibatan anggota tim, serta menerapkan prinsip dan fungsi manajemen untuk meningkatkan produktivitas dan pencapaian target',
            'sumber_data' => 'Umpan balik tim, rencana tindak lanjut, penerapan metode manajemen',
            'target'      => 'Mampu memotivasi tim dan menerapkan metode manajemen yang sesuai untuk mencapai sasaran',
            'indikator' => [
                4 => 'Membangun motivasi dan menerapkan metode manajemen yang meningkatkan hasil tim',
                3 => 'Memotivasi tim dan menerapkan metode manajemen sesuai kebutuhan',
                2 => 'Motivasi/penerapan metode belum konsisten dan dampaknya terbatas',
                1 => 'Tidak mampu menjaga motivasi atau tidak menerapkan pengelolaan yang diperlukan',
            ],
        ],

        'tanggung_jawab_manajemen' => [
            'deskripsi' => 'Kemampuan menjalankan tanggung jawab jabatan, mengendalikan pencapaian sasaran, mengelola sumber daya, serta mempertanggungjawabkan hasil dan konsekuensi keputusan yang diambil',
            'sumber_data' => 'Pencapaian KPI unit, kepatuhan, laporan, tindak lanjut masalah',
            'target'      => 'Bertanggung jawab atas hasil unit, penggunaan sumber daya, kepatuhan, dan tindak lanjut masalah',
            'indikator' => [
                4 => 'Akuntabel penuh atas hasil, sumber daya, kepatuhan, dan tindak lanjut; proaktif mengendalikan risiko',
                3 => 'Memenuhi tanggung jawab pengelolaan dan melaporkan hasil sesuai ketentuan',
                2 => 'Tindak lanjut, pelaporan, atau pengendalian sumber daya belum konsisten',
                1 => 'Mengabaikan tanggung jawab manajerial atau tidak menindaklanjuti masalah penting',
            ],
        ],

        'kerjasama' => [
            'deskripsi' => 'Kemampuan membangun hubungan kerja yang efektif, berkoordinasi dengan pihak lain, serta berkontribusi terhadap pencapaian tujuan bersama',
            'sumber_data' => 'Catatan koordinasi, umpan balik lintas departemen, hasil kerja bersama',
            'target'      => 'Membangun koordinasi lintas fungsi dan menyelesaikan hambatan bersama secara profesional',
            'indikator' => [
                4 => 'Membangun kolaborasi lintas fungsi dan menyelesaikan konflik secara konstruktif',
                3 => 'Berkoordinasi efektif dan memenuhi komitmen bersama',
                2 => 'Koordinasi tidak konsisten sehingga beberapa pekerjaan terhambat',
                1 => 'Tidak kooperatif atau berulang kali menghambat kerja lintas fungsi',
            ],
        ],

        'prakarsa' => [
            'deskripsi' => 'Kemampuan menunjukkan inisiatif untuk mengidentifikasi peluang, mengantisipasi masalah, dan mengusulkan atau melaksanakan perbaikan tanpa harus selalu menunggu instruksi',
            'sumber_data' => 'Usulan perbaikan, inisiatif proyek, bukti implementasi',
            'target'      => 'Menginisiasi perbaikan yang relevan dalam kewenangan dan menindaklanjutinya hingga terukur',
            'indikator' => [
                4 => 'Menginisiasi dan menuntaskan perbaikan berdampak nyata dengan hasil terukur',
                3 => 'Mengajukan atau menjalankan inisiatif yang relevan saat diperlukan',
                2 => 'Cenderung menunggu arahan; tindak lanjut inisiatif terbatas',
                1 => 'Pasif dan tidak mengambil tindakan atas masalah dalam kewenangannya',
            ],
        ],

        'integritas' => [
            'deskripsi' => 'Konsistensi dalam bertindak jujur, adil, disiplin, dan bertanggung jawab serta mematuhi peraturan, etika kerja, dan nilai-nilai perusahaan',
            'sumber_data' => 'Kepatuhan kebijakan, audit, konsistensi keputusan, laporan insiden',
            'target'      => 'Jujur, konsisten, transparan, menjaga kerahasiaan, dan menghindari konflik kepentingan',
            'indikator' => [
                4 => 'Konsisten jujur, adil, transparan, menjaga kerahasiaan, dan menjadi teladan',
                3 => 'Bertindak jujur dan mematuhi kebijakan serta etika kerja',
                2 => 'Ada inkonsistensi dalam transparansi atau kepatuhan yang perlu diperbaiki',
                1 => 'Terbukti melakukan pelanggaran integritas atau menyalahgunakan kewenangan',
            ],
        ],

        'pengetahuan_teknik_operasi' => [
            'deskripsi' => 'Penguasaan pengetahuan teknis mengenai proses operasional, prosedur kerja, penggunaan peralatan, standar mutu, keselamatan kerja, serta kemampuan menerapkan pengetahuan tersebut untuk menjaga kelancaran operasi',
            'sumber_data' => 'Evaluasi teknis, audit proses, kepatuhan SOP, hasil pemecahan masalah',
            'target'      => 'Memahami proses operasional, standar teknis, mutu, keselamatan, dan mampu menangani masalah sesuai kewenangan',
            'indikator' => [
                4 => 'Menguasai proses dan standar teknis; menyelesaikan masalah kompleks serta mencegah risiko',
                3 => 'Memahami proses operasi dan menerapkan SOP/standar teknis dengan benar',
                2 => 'Pengetahuan teknis belum memadai untuk beberapa masalah rutin',
                1 => 'Tidak memahami standar proses penting sehingga menimbulkan risiko/kesalahan',
            ],
        ],
    ],
];
