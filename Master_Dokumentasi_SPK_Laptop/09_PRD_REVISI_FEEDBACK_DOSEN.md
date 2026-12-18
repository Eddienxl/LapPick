# 09 — PRD Revisi LapPick v2.0 (Berdasarkan Analisis Feedback Dosen & Target Publikasi SINTA 3/4)

| Atribut Dokumen | Keterangan |
| :--- | :--- |
| **Versi Dokumen** | `v2.0-draft` (Fase 9 — Post-Consultation Revision) |
| **Sumber Utama** | Rekaman Konsultasi Tim & Ibu Dosen Pengampu SPK (`WhatsApp Audio 2026-12-14 at 15.43.20.mp3`, durasi 14:57) |
| **Baseline Sistem** | LapPick `v1.0.0` (Laravel 13 + Streamlit Analysis Lab + 949 Laptop + 9 Kriteria `C1`–`C9`) |
| **Target Nilai & Luaran** | Kenaikan skor sistem/perhitungan dari **85 → 90**, serta finalisasi **Paper Jurnal SINTA 3/4 Gratis** dengan target skor **90** |
| **Tenggat Utama** | **Kamis, pukul 24.00 WIB** (Konfirmasi jurnal SINTA 3/4 gratis ke Ibu Dosen via WhatsApp dilakukan sebelum Kamis) |

---

## 1. Ringkasan Eksekutif & Diagnosis Penilaian Dosen

Berdasarkan analisis penuh rekaman konsultasi (00:00–14:57), dosen menilai topik dan ide proyek **LapPick** sudah **bagus dan menarik**, serta mengapresiasi kualitas visualisasi analitik di Streamlit (*"Keren sih... bagus"*). Namun, nilai implementasi/perhitungan saat ini tertahan di **85/100** (nilai benar = **90/100**) dan nilai paper ditahan sementara untuk revisi karena **dua kelemahan metodologis utama pada sistem** serta **beberapa kelengkapan wajib naskah jurnal SINTA 3/4**:

1. **Bias Responden Tunggal pada Pembobotan Persona AHP (`00:00–02:42`):**
   - Preferensi dalam satu kategori persona (misalnya *Mahasiswa* A vs *Mahasiswa* B, atau *Gamer* pemula vs *Gamer* expert) bersifat heterogen. Menggunakan satu matriks tunggal per persona menimbulkan bias.
   - Dosen meminta adanya **pengumpulan data multi-responden per persona** (misalnya **5 responden per profil**) dan diagregasi secara matematis menggunakan **AIP (*Aggregation of Individual Priorities*)** — yaitu menghitung bobot prioritas AHP masing-masing responden terlebih dahulu (dengan validasi konsistensi), baru kemudian merata-ratakan bobot prioritasnya — serta mencantumkan rujukan literatur resmi AHP (AIP & AIJ *Geometric Mean*).
2. **Persepsi Terputusnya Alur Hibrida AHP $\rightarrow$ TOPSIS (`02:43–05:54`, `14:20–14:35`):**
   - Karena penjelasan lisan saat demo menyebut pengguna *"masih bisa memilih/mengatur bobot secara manual"*, dosen menangkap bahwa proses **AHP dan TOPSIS berjalan terpisah** (*"Jadi terus bagaimana kamu mencari korelasi antara ini ke sini? Seharusnya bobot itu ke sini... Judulnya bagus, menarik, cuma prosesnya masih salah"*).
   - **Audit kode LapPick v1.0.0 membenarkan adanya pemicu masalah ini:**
     - Di [`lab-streamlit/app.py`](../lab-streamlit/app.py) (baris 159–181), terdapat mode **Slider Bobot Manual Langsung** yang melewati matriks perbandingan berpasangan Saaty.
     - Di [`lappick-laravel/resources/views/spk/wizard.blade.php`](../lappick-laravel/resources/views/spk/wizard.blade.php), input AHP, *hard filter*, dan hasil TOPSIS ditampilkan datar secara bersamaan di satu layar, sehingga momen **"serah terima" (*handoff*) bobot AHP ($w_1 \dots w_9$) ke matriks terbobot TOPSIS ($Y_{ij} = w_j^{\text{AHP}} \cdot r_{ij}$)** tidak terlihat tegas secara visual bagi penguji.
3. **Kesiapan Naskah Publikasi SINTA 3/4 Gratis (`05:54–14:46`):**
   - Target dipindahkan ke jurnal **SINTA 3 atau SINTA 4 yang gratis** (bukan *SINTEKCOM* yang berbayar Rp 1,5 juta), dengan konfirmasi judul jurnal via WhatsApp sebelum mengunduh template.
   - Penulis: nama tim mahasiswa di depan, **nama Ibu Dosen di posisi paling belakang sebagai *Corresponding Author***.
   - Batas ketat integritas: **Turnitin Plagiarisme < 10%** dan **Turnitin AI Detection < 20%**.

---

## 2. Pemetaan Detail Feedback Dosen Berdasarkan Segmen Waktu

| Segmen Waktu | Poin Kunci dari Ibu Dosen | Kategori | Dampak & Kebutuhan Aksi pada LapPick |
| :--- | :--- | :--- | :--- |
| `00:00–01:28` | Satu persona (misal sesama *Mahasiswa* atau *Gamer*) bisa memiliki kebutuhan yang berbeda; jangan hanya mengandalkan 1 input subjektif agar tidak bias. | Metodologi & Sistem | Perlu skema pengambilan data **multi-responden** (misal $k = 5$ responden per persona: Mahasiswa, Gamer, Kreator, Kantoran). |
| `01:28–02:42` | Jangan asal merata-ratakan skor Saaty mentah (misal 4 dan 9 diambil tengahnya). Hitung bobot AHP tiap responden dulu, baru rata-ratakan prioritasnya (**AIP**), serta cari rujukan literatur resminya. | Metodologi & Sistem | Bangun **Modul Group AHP** yang mendukung **AIP** (*Aggregation of Individual Priorities*) dan **AIJ** (*Geometric Mean*, Aczél & Saaty 1983) lengkap dengan uji $CR_r \le 0,10$ per responden. |
| `02:43–05:54` | Menanyakan korelasi AHP ke TOPSIS. Menegaskan prinsip hibrida: AHP khusus menghasilkan bobot ($CI/CR$), lalu **bobot AHP tersebut langsung dipakai TOPSIS** (bukan input bobot manual terpisah). Karena ini nilai aplikasi baru **85** (bukan **90**). | Arsitektur UX & Mesin SPK | Buat **Alur Hibrida Bertahap & Terkunci** (`AHP -> Lock & Transfer Bobot -> TOPSIS`), tampilkan *Hybrid Bridge Panel* ($Y_{ij} = w_j^{\text{AHP}} \cdot r_{ij}$), dan hilangkan mode bobot manual non-AHP di jalur utama Streamlit. |
| `05:54–06:42` | Struktur **Abstrak**: wajib memuat latar belakang masalah, *research gap*, 9 kriteria, peran & **nilai bobot tertinggi AHP**, peran & **hasil laptop #1 TOPSIS beserta skornya**, metode & **hasil angka uji sensitivitas**, jumlah data (949), dan manfaat. | Paper Jurnal | Perbarui struktur abstrak agar 100% padat angka aktual hasil eksperimen terbaru (termasuk hasil Group AHP). |
| `06:43–07:59` | **Pendahuluan** ala Bab 1 skripsi dengan referensi **5 tahun terakhir (2021–2026)**: masalah konsumtif pembeli (butuh PDF/ketik tapi beli laptop gaming), *research gap* dari penelitian terdahulu, dan alasan eksplisit memilih **AHP + TOPSIS** dibanding AHP + VIKOR / SAW / metode lain. | Paper Jurnal | Susun matriks pembanding literatur 2021–2026 dan paragraf justifikasi teoretis AHP+TOPSIS. |
| `08:08–09:25` | **Metodologi**: tabel kriteria wajib ditambah **kolom Referensi** (2–3 sumber per kriteria/pemetaan); buat **Flowchart Hibrida** yang memisahkan: *Preprocessing* (typo, *missing value*, duplikat, regex *refresh rate* + sitasi), AHP ($CI/CR$), TOPSIS (menerima bobot AHP), dan Uji Sensitivitas (dengan rumus). | Paper Jurnal | Perbarui Tabel 9 Kriteria dengan kolom referensi akademik dan gambar ulang Flowchart Hibrida 4 tahap. |
| `09:25–10:53` | **Hasil & Pembahasan** harus mengikuti urutan flowchart. *Scatter plot* Streamlit dipuji bagus, tapi harus diperjelas perannya sebagai **EDA/eksplorasi kategori**, bukan algoritma klastering untuk ranking. | Sistem (Streamlit) & Paper | Tambah label/keterangan tegas di Streamlit Tab 1 dan narasi terstruktur di paper. |
| `10:53–11:30` | Screenshot implementasi sistem digabung rapi menjadi **1 gambar komposit** (misal AHP + TOPSIS + Hasil Gabungan) atau minimal 2 gambar bersih; **setiap tabel dan setiap gambar wajib dijelaskan** di badan teks. | Sistem & Paper | Buat utilitas pembuat **Gambar Komposit 300 DPI** dan pastikan setiap tabel/gambar memiliki narasi analitis. |
| `11:31–14:46` | Syarat publikasi: Jurnal **SINTA 3/4 gratis** (konfirmasi WA dulu), Ibu Dosen sebagai **Corresponding Author** di belakang, **Turnitin Plagiarisme < 10%**, **AI Detection < 20%** (hindari parafrase mentah QuillBot), tenggat **Kamis 24.00**. | Publikasi & QA | Ikuti SOP penulisan manual-akademik, pengecekan Turnitin, dan verifikasi template jurnal sebelum Kamis 24.00. |

---

## 3. Analisis Kesenjangan (*Gap Analysis*): LapPick v1.0.0 vs Tuntutan Dosen

| Area Evaluasi | Kondisi Saat Ini (`LapPick v1.0.0`) | Kelemahan yang Ditemukan | Target Kondisi (`LapPick v2.0`) |
| :--- | :--- | :--- | :--- |
| **Sumber Bobot Persona (`preset_profiles.json`)** | 4 profil preset (`student`, `gamer`, `creator`, `office`) masing-masing berasal dari **1 matriks tunggal** tanpa data responden. | Rentan dituding bias subjektif karena 1 orang dianggap mewakili seluruh segmen persona. | Setiap profil didukung **dataset Group AHP (5 responden/persona)** yang tervalidasi $CR \le 0,10$ per responden dan diagregasi secara transparan via **AIP & AIJ**. |
| **Alur Wizard Laravel (`wizard.blade.php` & `SpkController.php`)** | Mode AHP, *hard filter*, dan hasil TOPSIS dirender sekaligus dalam 1 halaman datar (`GET /wizard`). | Penguji tidak melihat batas proses yang tegas antara tahap AHP dan tahap TOPSIS, sehingga rentan disalahpahami sebagai tidak terhubung. | Alur **3 Tahap Eksplisit** dengan indikator status kunci bobot AHP (`Step 1: Bobot AHP Valid CR ≤ 0,10` $\rightarrow$ `Step 2: Transfer Bobot ke TOPSIS & Filter Kandidat` $\rightarrow$ `Step 3: Ranking & Matriks Y = w_AHP · R`). |
| **Mode Bobot Streamlit (`lab-streamlit/app.py`)** | Memiliki 3 mode sidebar: *Preset AHP*, *Saaty Sliders*, dan ***Custom Direct Weight Sliders*** (baris 159–181). | Mode *Custom Direct Weight Sliders* melewati perbandingan berpasangan Saaty sehingga memicu kritik dosen soal "bobot manual terpisah dari AHP". | **Hapus mode bobot manual langsung** dari sidebar rekomendasi utama. Semua bobot pada jalur utama wajib lahir dari **AHP (Preset, Group AHP AIP/AIJ, atau Pairwise Saaty)**. Pergeseran bobot langsung hanya diizinkan di Tab Uji Sensitivitas (dengan label jelas *Perturbation Testing*). |
| **Transparansi Keterkaitan AHP $\rightarrow$ TOPSIS** | Matriks $X, R, Y, A^+/A^-, D^+/D^-, C_i$ tersembunyi di dalam akordeon bawah. | Korelasi antara output vektor $w_j$ AHP dan perhitungan $Y_{ij} = w_j \cdot r_{ij}$ TOPSIS tidak langsung menonjol saat demo. | Tambahkan **Panel Jembatan Hibrida (*Hybrid Handoff Card*)** tepat di atas hasil TOPSIS yang memvisualisasikan aliran: `Vektor Bobot AHP (w1..w9, CR Valid)` $\rightarrow$ `Operasi Perkalian Y_ij = w_j × r_ij` $\rightarrow$ `Skor C_i`. |
| **Kejelasan Peran Grafik EDA & Sensitivitas Streamlit** | *Scatter plot* `Price vs GPU` di Tab 1 tidak mencantumkan label batas peran terhadap ranking; Tab 3 belum menampilkan rumus matematis uji sensitivitas & kotak ringkasan metrik siap kutip. | Sempat memicu pertanyaan dosen: *"Ini untuk pengelompokan atau untuk ranking?"* | Tambahkan *callout banner* penegas peran EDA di Tab 1, serta tampilkan rumus perturbaasi sensitivitas + **Kartu Ringkasan Angka Siap Kutip Paper** (*Top-1 Stability %*, *Rank Reversal Rate %*, *Mean Spearman $\rho$*) di Tab 3. |
| **Dokumentasi Visual untuk Paper** | 7+ gambar tangkapan layar terpisah (`assets/screenshots/`). | Paper jurnal SINTA 3/4 membatasi ruang halaman sehingga dosen meminta gambar digabung secara komposit (1–2 gambar besar yang informatif). | Skrip otomatis pembentuk **Gambar Komposit Multi-Panel (300 DPI)** siap sisip ke template Word/LaTeX jurnal. |

---

## 4. Spesifikasi Kebutuhan Perbaikan Sistem — LapPick v2.0 (Fase 9)

### REQ-01 (Prioritas P0 — Kritis): Alur Hibrida AHP $\rightarrow$ TOPSIS Eksplisit & Terkunci
**Tujuan:** Menghilangkan 100% ambiguitas bahwa bobot TOPSIS selalu dan hanya berasal dari hasil pembobotan AHP yang konsisten ($CR \le 0,10$).

**Ruang Lingkup Teknis:**
1. **Laravel (`SpkController.php` & `wizard.blade.php`):**
   - Perkuat indikator langkah (*Stepper Bar*) menjadi 3 fase interaktif yang jelas:
     - **Tahap 1 — Pembobotan Kriteria (AHP):** Pengguna memilih metode sumber AHP (*Profil Group AHP*, *Slider Saaty 1–9*, *Matriks Pairwise 9×9*, atau *Aggregator Multi-Responden*). Menampilkan $\lambda_{\max}$, $CI$, $RI(9)=1,45$, dan $CR$.
     - **Status Handoff (Jembatan Hibrida):** Menampilkan lencana tegas:
       - Jika $CR \le 0,10$: **`Bobot AHP Valid & Terkunci -> Ditransfer Otomatis ke Matriks Terbobot TOPSIS (Y = w_AHP × R)`**.
       - Jika $CR > 0,10$: **`Transfer ke TOPSIS Diblokir (Guardrail Aktif)`** sampai matriks diperbaiki (atau override edukatif diaktifkan secara sadar).
     - **Tahap 2 — Penyaringan Kandidat (*Hard Filter*) & Eksekusi TOPSIS:** Secara visual menegaskan bahwa filter (Anggaran, Brand, Tipe, RAM, Refresh Rate, SSD) hanya menyaring **himpunan alternatif ($m$ laptop)**, **bukan mengubah bobot kriteria AHP**.
     - **Tahap 3 — Peringkat TOPSIS & Panel Jembatan Matematis:** Tepat di atas Podium Top-3, tampilkan **Kartu Korelasi AHP $\rightarrow$ TOPSIS** ringkas berisi:
       - Sumber Bobot Aktif (mis. *Group AHP Mahasiswa — AIP, 5 Responden, CR = 0,02xx*)
       - Top-3 Kriteria Terberat dari AHP (mis. `C1: 28,xx%`, `C7: 16,xx%`, `C6: 13,xx%`)
       - Alur rumus langsung: $w_j^{\text{AHP}} \xrightarrow{\times\, r_{ij}} Y_{ij} \xrightarrow{A^+, A^-} D_i^+, D_i^- \rightarrow C_i$.
2. **Streamlit (`lab-streamlit/app.py`):**
   - **Hapus opsi mode `custom_sliders` (bobot manual non-AHP)** dari sidebar utama agar tidak ada jalur yang memotong AHP.
   - Ganti pilihan mode sidebar menjadi 3 mode murni AHP:
     1. `Profil Preset / Group AHP (AIP & AIJ)`
     2. `Skala Kepentingan Saaty (1–9)`
     3. `Input Pairwise / Multi-Responden`
   - Tambahkan **Banner Alur Hibrida** di Tab 2 (*What-If TOPSIS*) yang menampilkan nilai $CR$ aktif dan menyatakan bahwa vektor $w_{\text{AHP}}$ disuntikkan langsung ke perhitungan TOPSIS.

---

### REQ-02 (Prioritas P0 — Kritis): Modul *Group AHP* / Multi-Responden (AIP & AIJ)
**Tujuan:** Mengatasi kritik bias responden tunggal dan memenuhi permintaan langsung dosen agar bobot tiap persona dibentuk dari agregasi beberapa responden secara ilmiah.

**Landasan Matematis (Wajib Diterapkan Identik di PHP & Python):**
Misalkan terdapat $k$ responden ($r = 1, \dots, k$, default $k = 5$ per persona), masing-masing mengisi matriks perbandingan berpasangan $A^{(r)} = [a_{ij}^{(r)}]_{9\times 9}$ yang lolos uji konsistensi $CR^{(r)} \le 0,10$:

1. **Metode AIP (*Aggregation of Individual Priorities* — Prioritas Utama sesuai Arahan Dosen):**
   - Hitung vektor bobot AHP tiap responden $w^{(r)} = (w_1^{(r)}, \dots, w_9^{(r)})$ secara independen menggunakan `compute()`.
   - Agregasi prioritas kelompok dengan rata-rata aritmetika (dan opsional geometrik ternormalisasi):
     $$w_j^{\text{AIP}} = \frac{1}{k} \sum_{r=1}^{k} w_j^{(r)}, \quad \text{dengan } \sum_{j=1}^{9} w_j^{\text{AIP}} = 1$$
   - Hitung statistik sebaran antar responden (standar deviasi $\sigma_j$ atau rentang min–maks per kriteria) untuk menunjukkan tingkat kesepakatan (*consensus*).
   - Referensi akademik: Forman & Peniwati (1998), *Aggregating individual judgments and priorities with the Analytic Hierarchy Process*, European Journal of Operational Research.
2. **Metode AIJ (*Aggregation of Individual Judgments* — Pembanding Standar Saaty):**
   - Gabungkan elemen matriks berpasangan tiap responden menggunakan **Rata-Rata Geometrik (*Geometric Mean*)**:
     $$a_{ij}^{\text{AIJ}} = \left( \prod_{r=1}^{k} a_{ij}^{(r)} \right)^{1/k}$$
   - Jalankan `compute(A_AIJ)` untuk memperoleh vektor bobot $w^{\text{AIJ}}$ beserta konsistensi agregat $CR^{\text{AIJ}}$.
   - Referensi akademik: Aczél & Saaty (1983), *Procedures for synthesizing ratio judgements*, Journal of Mathematical Psychology.

**Ruang Lingkup Teknis:**
1. **Data Responden Terstruktur (`data/clean/group_ahp_respondents.json`):**
   - Menyediakan dataset responden awal (**5 responden × 4 persona = 20 responden**) yang realistis, beragam per sub-profil (misal Mahasiswa: *Mahasiswa TI Coding, Mahasiswa Desain Ringan, Mahasiswa Ekonomi/Skripsi, Mahasiswa Mobilitas Tinggi, Mahasiswa Budget Ketat*), dengan seluruh responden terverifikasi konsisten ($CR^{(r)} \le 0,10$).
   - Catatan penting: Tim disarankan mengisi/memvalidasi data ini bersama 5 responden nyata per kategori (teman kuliah/komunitas sesuai persona) agar 100% sah secara empiris untuk paper jurnal SINTA 3/4.
2. **Backend Service (`AhpService.php` & `lab-streamlit/engine/ahp.py`):**
   - Tambahkan metode `aggregateGroupAip(array $respondentMatrices): array` dan `aggregateGroupAij(array $respondentMatrices): array` di kedua engine.
   - Kembalikan metrik lengkap: rincian bobot & $CR^{(r)}$ tiap responden, jumlah responden konsisten vs inkonsisten, vektor bobot $w^{\text{AIP}}$, vektor bobot $w^{\text{AIJ}}$, $CR^{\text{AIJ}}$, deviasi maksimum $|\Delta w|$ antara AIP vs AIJ, dan standar deviasi antar responden.
3. **Antarmuka Web Laravel (`wizard.blade.php` — Mode ke-4: *Group AHP Multi-Responden* + Halaman/Tab Khusus):**
   - Pengguna dapat memilih salah satu persona untuk melihat tabel **5 Responden** (nama/peran responden, $CR^{(r)}$ badge hijau, dan bobot per kriteria), menambah/mengedit responden secara dinamis (skala Saaty 1–9), memilih metode agregasi aktif (**AIP** sebagai default sesuai saran dosen, atau **AIJ Geometric Mean**), lalu langsung mengirim bobot agregasi tersebut ke **Tahap 2 & 3 TOPSIS**.
4. **Pengujian Kontrak Numerik (`McdmContractTest.php` & `verify_cross_engine.py`):**
   - Tambahkan *unit test* paritas PHP $\leftrightarrow$ Python untuk `aggregateGroupAip` dan `aggregateGroupAij` dengan toleransi tetap $< 10^{-6}$.

---

### REQ-03 (Prioritas P1 — Tinggi): Pelabelan Peran EDA & Panel Ringkasan Sensitivitas di Streamlit
**Tujuan:** Memastikan tidak ada lagi kesalahpahaman tentang fungsi visualisasi Streamlit dan mempermudah pengambilan angka kuantitatif untuk paper.

**Ruang Lingkup Teknis (`lab-streamlit/app.py`):**
1. **Tab 1 (Eksplorasi Katalog & EDA):**
   - Tambahkan *info banner* eksplisit: **"Peran Modul Ini: Exploratory Data Analysis (EDA) & Pemetaan Karakteristik Dataset (949 Laptop) — Bukan Tahap Perankingan. Perankingan dilakukan murni oleh Hibrida AHP $\rightarrow$ TOPSIS pada Tab 2."**
   - Ubah judul grafik *scatter plot* menjadi lebih jelas: *"Pemetaan Sebaran Harga vs Performa GPU per Kategori Laptop (EDA Profil Dataset)"*.
2. **Tab 3 (Komparasi Metode & Uji Sensitivitas):**
   - Tampilkan **kotak rumus matematis Uji Sensitivitas** secara eksplisit:
     $$w'_k = w_k (1 + \delta), \quad \delta \in \{-20\%, -10\%, +10\%, +20\%\}, \quad w'_j = \frac{w_j}{\sum_{t=1}^{9} w'_t}$$
   - Tampilkan **Kartu Metrik Siap Kutip Paper**:
     - Persentase Stabilitas Top-1 (*Top-1 Stability Rate* pada 36 skenario perturbaasi: 9 kriteria × 4 level $\delta$).
     - *Rank Reversal Rate* Top-5 (%) dan rata-rata korelasi Spearman ($\bar{\rho}$).
     - Tombol **Unduh Tabel Ringkasan Sensitivitas (CSV)** dan **Ringkasan Teks Angka untuk Abstrak**.

---

### REQ-04 (Prioritas P1 — Tinggi): Utilitas Gambar Komposit Multi-Panel untuk Paper Jurnal
**Tujuan:** Memenuhi permintaan dosen agar tampilan implementasi sistem di paper diringkas menjadi **1–2 gambar komposit rapi** (AHP + TOPSIS + Hasil Gabungan) tanpa memakan banyak halaman.

**Ruang Lingkup Teknis (`tools/build_paper_figures.py`):**
- Membuat skrip Python (menggunakan `Pillow` / `matplotlib`) yang menyusun tangkapan layar aplikasi v2.0 menjadi 2 gambar komposit resolusi **300 DPI** berlabel panel `(a)`, `(b)`, `(c)`:
  1. `assets/paper_figures/fig_composite_1_hybrid_system.png`:
     - Panel `(a)`: Modul Group AHP Multi-Responden (AIP & AIJ, validasi $CR_r \le 0,10$).
     - Panel `(b)`: Jembatan Transfer Bobot AHP $\rightarrow$ TOPSIS & Podium Rekomendasi Top-3.
     - Panel `(c)`: Transparansi Matriks Terbobot ($Y = w_{\text{AHP}} \cdot R$) & Radar Chart Top-4.
  2. `assets/paper_figures/fig_composite_2_analytics_sensitivity.png`:
     - Panel `(a)`: Streamlit EDA Pemetaan Kategori Dataset (949 Laptop).
     - Panel `(b)`: Uji Sensitivitas $\pm 10\% / \pm 20\%$ & Komparasi TOPSIS vs SAW vs WP.

---

## 5. Spesifikasi Kebutuhan Revisi Paper Jurnal SINTA 3/4 (Deadline Kamis 24.00)

Selain perbaikan sistem di atas, dokumen ini menetapkan standar wajib naskah publikasi berdasarkan arahan langsung dosen:

### 5.1 Administrasi & Integritas Publikasi
- [ ] **Pemilihan Jurnal Target:** Pilih jurnal terakreditasi **SINTA 3 atau SINTA 4 yang GRATIS** (tanpa biaya APC seperti SINTEKCOM Rp 1,5 jt). Konfirmasi nama jurnal & tautannya ke **Ibu Dosen via WhatsApp sebelum mengunduh template**.
- [ ] **Urutan Penulis (*Authorship*):** Nama-nama anggota tim mahasiswa di depan, **nama Ibu Dosen di urutan paling belakang dengan status *Corresponding Author***.
- [ ] **Batas Integritas Turnitin (Wajib Lulus Sebelum Submit):**
  - **Plagiarisme / *Similarity Index*:** **< 10%**
  - **AI Detection:** **< 20%**
  - *Catatan Dosen:* Tulis dan sunting kalimat secara organik oleh manusia; **jangan** mengandalkan *humanizer*/parafrase otomatis seperti QuillBot secara mentah karena tetap terdeteksi atau merusak makna akademik.

### 5.2 Checklist Struktur & Isi Naskah Jurnal

| Bagian Paper | Ketentuan Wajib dari Ibu Dosen | Sumber Data dari LapPick v2.0 |
| :--- | :--- | :--- |
| **1. Abstrak** | Harus ringkas namun lengkap memuat: (1) latar belakang masalah, (2) *research gap*, (3) 9 kriteria yang digunakan, (4) peran metode AHP + **angka bobot tertinggi**, (5) peran TOPSIS + **nama laptop peringkat #1 & skor $C_i$**, (6) metode & **hasil angka uji sensitivitas** pada 949 alternatif, (7) manfaat praktis sistem. | Output Group AHP (AIP), output TOPSIS v2.0, dan kartu metrik Sensitivitas Streamlit Tab 3. |
| **2. Pendahuluan** | Kedalaman setara Bab 1 skripsi dengan **referensi 5 tahun terakhir (2021–2026)**: (1) masalah nyata konsumen (misal mahasiswa hanya butuh baca PDF/mengetik tapi konsumtif membeli laptop gaming sehingga *overpriced* & tidak optimal), (2) ulasan studi terdahulu & *research gap* spesifik, (3) **alasan ilmiah memilih Hibrida AHP + TOPSIS** dibanding AHP + VIKOR, AHP + SAW, atau metode tunggal. | Kajian literatur 2021–2026 + bukti komparasi empiris TOPSIS vs SAW vs WP dari Streamlit Tab 3. |
| **3. Metodologi** | (1) **Tabel 9 Kriteria wajib punya kolom Referensi** (2–3 sitasi jurnal yang mendasari pemilihan tiap kriteria & pemetaan persona); (2) **Flowchart Hibrida eksplisit 4 tahap**: *Data Preprocessing* (pembersihan *typo*, *missing value*, duplikat, ekstraksi regex *refresh rate* — sertakan sitasi teknik preprocessing) $\rightarrow$ *Group AHP* (AIP/AIJ & uji $CI/CR \le 0,10$) $\rightarrow$ *TOPSIS* (menerima langsung vektor bobot $w_{\text{AHP}}$ ke matriks terbobot $Y$) $\rightarrow$ *Uji Sensitivitas* (cantumkan rumus matematisnya). | `05_DATASET_DAN_METODE_SPK_LAPTOP.md`, `notebooks/01` & `02`, dan modul Group AHP v2.0. |
| **4. Hasil & Pembahasan** | Disajikan **berurutan persis mengikuti Flowchart**: (4.1) Hasil *Preprocessing* (1.275 $\rightarrow$ 949 baris, audit imputasi `is_imputed`), (4.2) Hasil Pembobotan *Group AHP* (matriks/bobot 5 responden per persona, $CR$, agregasi AIP vs AIJ), (4.3) Hasil Perankingan *TOPSIS* (menunjukkan injeksi bobot AHP ke $Y_{ij}$, $A^+/A^-$, $D^+/D^-$, Top-10 tiap persona), (4.4) Hasil *Uji Sensitivitas* ($\pm 10\%/\pm 20\%$) & pembanding SAW/WP, (4.5) Implementasi Sistem (**1–2 gambar komposit** + narasi peran EDA Streamlit). **Wajib:** Setiap tabel dan setiap gambar harus dijelaskan maknanya dalam paragraf narasi. | Export CSV/JSON v2.0 + `assets/paper_figures/fig_composite_*.png`. |
| **5. Kesimpulan & Daftar Pustaka** | Kesimpulan menjawab tujuan secara kuantitatif; Daftar Pustaka mayoritas **2021–2026** (kecuali rujukan klasik fondasi metode seperti Saaty 1980, Hwang & Yoon 1981, Aczél & Saaty 1983, Forman & Peniwati 1998) sesuai gaya sitasi template jurnal SINTA 3/4 terpilih. | Referensi terverifikasi (DOI / Google Scholar / SINTA). |

---

## 6. Roadmap Eksekusi Jalur Cepat (Menuju Kamis 24.00)

| Tahap | Fokus Pekerjaan | Deliverable Utama | Target Selesai |
| :--- | :--- | :--- | :--- |
| **9.1 — Data Group AHP & Validasi Jurnal** | (A) Kumpulkan/validasi kuesioner skala Saaty dari **5 responden per persona** (atau gunakan matriks terkalibrasi terverifikasi tim) ke `group_ahp_respondents.json`. (B) Riset 3 kandidat jurnal **SINTA 3/4 gratis** & konfirmasi via WA ke Ibu Dosen. | `data/clean/group_ahp_respondents.json` + Jurnal target disetujui dosen | Hari 1 |
| **9.2 — Upgrade Mesin & UX Hibrida (Laravel + Streamlit)** | Implementasi **REQ-01** (Alur Staged AHP $\rightarrow$ TOPSIS + *Hybrid Bridge Panel* + hapus slider manual non-AHP di Streamlit), **REQ-02** (Modul *Group AHP* AIP & AIJ di PHP & Python), dan **REQ-03** (Label EDA + kartu rumus/angka Sensitivitas). | `AhpService.php`, `SpkController.php`, `wizard.blade.php`, `lab-streamlit/app.py`, `engine/ahp.py` | Hari 1–2 |
| **9.3 — Pengujian Kontrak & Gambar Komposit** | Jalankan `php artisan test`, `pytest`, dan `verify_cross_engine.py` (memastikan paritas PHP $\leftrightarrow$ Python `< 1e-6` termasuk AIP & AIJ). Jalankan **REQ-04** untuk menghasilkan 2 gambar komposit 300 DPI. | Semua test HIJAU + `assets/paper_figures/fig_composite_1 & 2.png` + update `Laporan_UAS_SPK_LapPick.html` | Hari 2 |
| **9.4 — Penulisan & Uji Turnitin Paper SINTA 3/4** | Susun naskah mengikuti template jurnal terpilih (Abstrak, Pendahuluan 2021–2026, Metodologi + Flowchart + Tabel Referensi, Hasil berurutan + narasi tiap tabel/gambar). Cek Turnitin (**Plagiarisme < 10%**, **AI < 20%**) dan submit sebelum **Kamis 24.00 WIB**. | Naskah final `.docx` sesuai template + laporan bukti Turnitin lulus | Sebelum Kamis 24.00 |

---

## 7. Kriteria Penerimaan (*Acceptance Criteria* — LapPick v2.0)

1. **Integritas Alur Hibrida (Zero Disconnection):** Tidak ada lagi fitur pengubah bobot manual non-AHP pada jalur rekomendasi utama Laravel maupun Streamlit; panel *Hybrid Bridge* menampilkan vektor $w_{\text{AHP}}$ yang aktif masuk ke rumus $Y_{ij} = w_j^{\text{AHP}} \cdot r_{ij}$.
2. **Validitas Group AHP Multi-Responden:** Sistem mampu memproses $\ge 5$ responden per persona, memvalidasi $CR_r \le 0,10$ untuk tiap responden, menghitung agregasi **AIP** dan **AIJ (*Geometric Mean*)**, serta meneruskannya langsung ke mesin TOPSIS.
3. **Paritas Numerik Lintas-Engine (`< 1e-6`):** Seluruh perhitungan AHP tunggal, Group AHP (AIP & AIJ), dan TOPSIS antara PHP 8.3 (`lappick-laravel`) dan Python NumPy (`lab-streamlit`) tetap identik dengan toleransi $< 10^{-6}$ dan seluruh unit test (`php artisan test`, `test_engine_contract.py`) lulus 100%.
4. **Kesiapan Demo & Publikasi:** Tersedia 2 gambar komposit 300 DPI siap pakai, ringkasan angka uji sensitivitas siap kutip untuk Abstrak, dan alur demo dari pilih/agregasi Group AHP $\rightarrow$ kunci bobot $\rightarrow$ ranking TOPSIS tetap tuntas di bawah **2 menit**.
