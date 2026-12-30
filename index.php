<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoOil  Azzahra Aliya Husna (2559201035)</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playwrite+ID:wght@100..400&family=Satisfy&display=swap" rel="stylesheet">
</head>
<body>
  <!-- Header -->
  <header>
    <h1>EcoOil  Sistem Pembelian Minyak Jelantah</h1>
    <nav>
      <ul>
        <li><a href="mitra.php">Data Mitra</a></li>
        <li><a href="kategori.php">Kategori</a></li>
        <li><a href="jenis_minyak.php">Jenis Minyak</a></li>
        <li><a href="pembelian.php">Pembelian</a></li>
        <li><a href="detail_pembelian.php">Detail Pembelian</a></li>
        <li><a href="pembayaran.php">Pembayaran</a></li>
      </ul>
    </nav>
  </header>

  <!-- Main -->
  <main>
    <section id="Home">
      <h2>Home</h2>
      <p>
        Selamat datang di portal studi kasus <strong>EcoOil</strong> (database <code>db_ecooil_2559201035</code>) untuk mata kuliah
        Perancangan Basis Data Kelas 3B. Aplikasi ini mendukung pencatatan mitra penghasil minyak jelantah, kategori dan jenis minyak,
        transaksi pembelian beserta detail volume/tarif, serta pembayaran langsung maupun bertahap.
      </p>
      <a href="#StudiKasus" class="btn">Lihat Ringkasan Studi Kasus</a>
    </section>

    <section id="StudiKasus">
      <h2>Studi Kasus EcoOil</h2>
      <p>
        EcoOil membeli minyak jelantah dari rumah tangga, restoran, pedagang makanan, dan industri kecil untuk disalurkan kepada
        mitra pengolahan limbah. Mitra terdaftar dapat menyerahkan beberapa jenis minyak dalam satu transaksi dengan pembedaan
        berdasarkan jenis dan kondisi penyaringan.
      </p>
      <ul>
        <li><strong>Minyak kelapa tersaring</strong> (Kategori: Minyak kelapa)  Rp7.000/liter</li>
        <li><strong>Minyak sawit tersaring</strong> (Kategori: Minyak sawit)  Rp6.000/liter</li>
        <li><strong>Minyak campuran tersaring</strong> (Kategori: Minyak campuran)  Rp5.500/liter</li>
        <li><strong>Minyak kelapa belum tersaring</strong> (Kategori: Minyak kelapa) Rp5.000/liter</li>
        <li><strong>Minyak sawit belum tersaring</strong> (Kategori: Minyak sawit) Rp4.500/liter</li>
        <li><strong>Minyak campuran belum tersaring</strong> (Kategori: Minyak campuran) Rp3.500/liter</li>
      </ul>
      <p>
        Ketentuan perhitungan: <em>Subtotal</em> = volume liter &times; harga per liter; <em>Total transaksi</em> = jumlah seluruh subtotal;
        <em>Total pembayaran</em> = jumlah seluruh pembayaran; <em>Sisa utang</em> = total pembelian &minus; total pembayaran.
      </p>
    </section>

    <section id="About">
      <h2>About</h2>
      <p>
        Website ini dibuat sebagai media dokumentasi proyek UAS Perancangan Basis Data sekaligus portofolio akademik di Program Studi
        Sistem dan Teknologi Informasi, Fakultas Teknik dan Ilmu Komputer, Universitas Muhammadiyah Kotabumi.
      </p>
      <p>
        Seluruh tabel menggunakan awalan <code>tbl_ecooil_035</code> sesuai ketentuan NPM (<code>2559201035</code>) dengan relasi antar-entitas
        untuk menjaga konsistensi data transaksi dan riwayat pembayaran.
      </p>
    </section>

    <section id="Profile">
      <h2>Profile</h2>
      <div class="Profile-container">
        <div class="Profile-photo">
          <img src="aseet/foto/WhatsApp Image 2026-12-29 at 21.21.16.jpeg" alt="Foto Profil Azzahra Aliya Husna" />
        </div>
        <p>
          Saya Azzahra Aliya Husna (NPM 2559201035), mahasiswa Program Studi Sistem dan Teknologi Informasi, Universitas Muhammadiyah Kotabumi. 
          Website ini dibuat untuk memenuhi tugas UAS mata kuliah Perancangan Basis Data dengan studi kasus EcoOil, yaitu sistem pengelolaan data 
          pembelian minyak jelantah yang mencakup
          pencatatan mitra, kategori dan jenis minyak, transaksi pembelian, detail volume, hingga pembayaran dalam satu basis data terstruktur.
        </p>
      </div>
    </section>

    <section id="Galery">
      <h2>Gallery</h2>
      <ul>
        <li>
          <figure class="foto-card">
            <span class="caption1">Mitra 1</span>
            <img src="aseet/foto/WhatsApp Image 2026-12-29 at 21.18.05.jpeg" />
            <figcaption>
              <h3>Minyak Kelapa Tersaring</h3>
              <p>minyak kelapa tersaring.</p>
            </figcaption>
          </figure>
        </li>
        <li>
          <figure class="foto-card">
            <span class="caption1">Mitra 2</span>
            <img src="aseet/foto/WhatsApp Image 2026-12-29 at 21.18.02.jpeg" />
            <figcaption>
              <h3>Minyak Sawit Tersaring</h3>
              <p>minyak sawit tersaring.</p>
            </figcaption>
          </figure>
        </li>
        <li>
          <figure class="foto-card">
            <span class="caption1">Mitra 3</span>
            <img src="aseet/foto/WhatsApp Image 2026-12-29 at 21.18.01.jpeg" alt="Minyak campuran" />
            <figcaption>
              <h3>Minyak Campuran</h3>
              <p>minyak campuran.</p>
            </figcaption>
          </figure>
        </li>
      </ul>
    </section>

    <section id="Video">
      <h2>Video  EcoOil</h2>
      <ul>
        <li>
          <figure>
            <video controls width="250">
              <source src="aseet/vidio/WhatsApp Video 2026-12-29 at 21.42.32.mp4" type="video/mp4" />
            </video>
            <figcaption>
              <p>vidio ecooil</p>
            </figcaption>
          </figure>
        </li>
      </ul>
    </section>

    <section id="Bukutamu">
      <h2>Buku Tamu</h2>
      <div class="guestbook">
        <form action="bukutamu.php" method="post">
          <div class="form-group">
            <label for="nama">Nama Lengkap</label>
            <input id="nama" name="nama" type="text" placeholder="Masukkan nama lengkap" required />
          </div>
          <div class="form-group">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="Masukkan email" required />
          </div>
          <div class="form-group">
            <label for="instansi">Instansi</label>
            <input id="instansi" name="instansi" type="text" placeholder="Masukkan instansi / mitra" />
          </div>
          <div class="form-group">
            <label for="pesan">Pesan</label>
            <textarea id="pesan" name="pesan" rows="5" placeholder="Tulis pesan atau catatan evaluasi"></textarea>
          </div>
          <button type="submit">Kirim Pesan</button>
        </form>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer>
    <p>
      <a href="https://www.instagram.com/honeyydreamm_?fqnt=MWtuNnc3Z29nbng5cw==" target="_blank" rel="noopener noreferrer">Instagram</a>
      <a href="https://www.tiktok.com/@itssmeaera?_r=1&_t=ZS-973q6nyEPrd" target="_blank" rel="noopener noreferrer">TikTok</a>
      <a href="https://youtube.com/@shnchannel1889?si=_hDm72cOMQi5jOr5" target="_blank" rel="noopener noreferrer">YouTube</a>
    </p>
    <p>Contact: <a href="mailto:ktbzahra031@gmail.com">ktbzahra031@gmail.com</a></p>
    <p>&copy; 2026 EcoOil Azzahra Aliya Husna (2559201035). All rights reserved.</p>
  </footer>
</body>
</html>