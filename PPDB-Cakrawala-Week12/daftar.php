<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$g = gelombang_aktif();
$errors = [];
$old = $_POST;

if ($g && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $errors = validasi_pendaftaran($_POST);
    if (!$errors && nik_sudah_terdaftar((string)$_POST['nik'])) {
        $errors[] = 'NIK ini sudah terdaftar pada sistem PPDB Cakrawala.';
    }

    if (!$errors) {
        $saved = [];
        $pdo = db();
        try {
            foreach (JENIS_DOKUMEN as $jenis => $_) {
                $saved[$jenis] = simpan_upload($_FILES[$jenis] ?? [], $jenis);
            }

            $pdo->beginTransaction();
            $no = buat_no_pendaftaran();
            $token = bin2hex(random_bytes(5));
            q(
                "INSERT INTO pendaftar (no_pendaftaran, token_akses, nama, nik, tempat_lahir, tgl_lahir, jenis_kelamin, agama, alamat, no_hp, email, sekolah_asal, nilai_rata, jurusan_id, gelombang_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [
                    $no,
                    $token,
                    trim((string)$_POST['nama']),
                    (string)$_POST['nik'],
                    trim((string)$_POST['tempat_lahir']),
                    (string)$_POST['tgl_lahir'],
                    (string)$_POST['jenis_kelamin'],
                    (string)$_POST['agama'],
                    trim((string)$_POST['alamat']),
                    (string)$_POST['no_hp'],
                    (string)$_POST['email'],
                    trim((string)$_POST['sekolah_asal']),
                    (string)$_POST['nilai_rata'],
                    (int)$_POST['jurusan_id'],
                    (int)$g['id'],
                ]
            );
            $pid = (int)$pdo->lastInsertId();
            foreach ($saved as $jenis => $f) {
                q(
                    "INSERT INTO dokumen (pendaftar_id, jenis, nama_file, nama_asli, mime, ukuran) VALUES (?,?,?,?,?,?)",
                    [$pid, $jenis, $f['nama_file'], $f['nama_asli'], $f['mime'], $f['ukuran']]
                );
            }
            $pdo->commit();
            redirect('bayar.php?no=' . urlencode($no) . '&t=' . urlencode($token));
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($saved as $f) {
                @unlink(UPLOAD_DIR . '/' . $f['nama_file']);
            }
            $errors[] = $ex->getMessage();
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($saved as $f) {
                @unlink(UPLOAD_DIR . '/' . $f['nama_file']);
            }
            throw $t;
        }
    }
}

$jurusan = q("SELECT * FROM jurusan WHERE aktif = 1 ORDER BY id")->fetchAll();
function old_val(string $k): string
{
    global $old;
    return e($old[$k] ?? '');
}

page_header('Formulir Pendaftaran');
?>
<div class="page-intro">
  <h2>Formulir Pendaftaran Calon Peserta Didik</h2>
  <?php if ($g): ?>
    <p><?= e($g['nama']) ?> · Periode <?= e(format_tanggal_id($g['tgl_mulai'])) ?> – <?= e(format_tanggal_id($g['tgl_selesai'])) ?> · Biaya pendaftaran <strong><?= e(rupiah($g['biaya'])) ?></strong></p>
  <?php endif; ?>
</div>

<?php if (!$g): ?>
  <div class="alert alert-err">Pendaftaran sedang ditutup. Tidak ada gelombang pendaftaran yang aktif hari ini.</div>
<?php else: ?>
  <?php if ($errors): ?>
    <div class="alert alert-err" role="alert">
      <strong>Periksa kembali data pendaftaran Anda:</strong>
      <ul>
        <?php foreach ($errors as $m): ?>
          <li><?= e($m) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="surface">
    <form method="POST" enctype="multipart/form-data" autocomplete="off">
      <?= csrf_field() ?>

      <section class="form-section">
        <h3 class="form-section-title">1. Identitas Pribadi</h3>
        <p class="form-section-desc">Isi identitas sesuai Kartu Keluarga dan dokumen resmi lainnya.</p>
        <div class="row2">
          <div class="field">
            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" value="<?= old_val('nama') ?>" placeholder="Sesuai ijazah / KK" required>
          </div>
          <div class="field">
            <label for="nik">NIK (16 Digit)</label>
            <input type="text" id="nik" name="nik" value="<?= old_val('nik') ?>" maxlength="16" inputmode="numeric" placeholder="3578xxxxxxxxxxxx" required>
          </div>
          <div class="field">
            <label for="tempat_lahir">Tempat Lahir</label>
            <input type="text" id="tempat_lahir" name="tempat_lahir" value="<?= old_val('tempat_lahir') ?>" required>
          </div>
          <div class="field">
            <label for="tgl_lahir">Tanggal Lahir</label>
            <input type="date" id="tgl_lahir" name="tgl_lahir" value="<?= old_val('tgl_lahir') ?>" required>
            <span class="label-hint">Usia per 1 Juli <?= tahun_mulai() ?> wajib <?= USIA_MIN ?>–<?= USIA_MAX ?> tahun.</span>
          </div>
          <div class="field">
            <label for="jenis_kelamin">Jenis Kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin" required>
              <option value="L" <?= ($old['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
              <option value="P" <?= ($old['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
            </select>
          </div>
          <div class="field">
            <label for="agama">Agama</label>
            <select id="agama" name="agama" required>
              <?php foreach (AGAMA as $a): ?>
                <option value="<?= e($a) ?>" <?= ($old['agama'] ?? '') === $a ? 'selected' : '' ?>><?= e($a) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field">
          <label for="alamat">Alamat Lengkap</label>
          <textarea id="alamat" name="alamat" rows="3" placeholder="Jalan, RT/RW, Kelurahan/Desa, Kecamatan, Kota/Kabupaten" required><?= old_val('alamat') ?></textarea>
        </div>
      </section>

      <section class="form-section">
        <h3 class="form-section-title">2. Kontak, Sekolah Asal &amp; Pilihan Jurusan</h3>
        <p class="form-section-desc">Pastikan nomor HP dan email aktif untuk keperluan informasi seleksi.</p>
        <div class="row2">
          <div class="field">
            <label for="no_hp">No. HP (08xx / 628xx)</label>
            <input type="text" id="no_hp" name="no_hp" value="<?= old_val('no_hp') ?>" placeholder="081234567890" required>
          </div>
          <div class="field">
            <label for="email">Alamat Email</label>
            <input type="email" id="email" name="email" value="<?= old_val('email') ?>" placeholder="nama@email.com" required>
          </div>
          <div class="field">
            <label for="sekolah_asal">Sekolah Asal (SMP / MTs)</label>
            <input type="text" id="sekolah_asal" name="sekolah_asal" value="<?= old_val('sekolah_asal') ?>" required>
          </div>
          <div class="field">
            <label for="nilai_rata">Nilai Rata-rata Rapor (0–100)</label>
            <input type="number" id="nilai_rata" step="0.01" min="0" max="100" name="nilai_rata" value="<?= old_val('nilai_rata') ?>" placeholder="87.50" required>
          </div>
        </div>
        <div class="field">
          <label for="jurusan_id">Pilihan Kompetensi Keahlian</label>
          <select id="jurusan_id" name="jurusan_id" required>
            <option value="">— Pilih Kompetensi Keahlian —</option>
            <?php foreach ($jurusan as $j): ?>
              <option value="<?= (int)$j['id'] ?>" <?= (int)($old['jurusan_id'] ?? 0) === (int)$j['id'] ? 'selected' : '' ?>>
                <?= e($j['kode'] . ' — ' . $j['nama']) ?> (Kuota <?= (int)$j['kuota'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </section>

      <section class="form-section">
        <h3 class="form-section-title">3. Pas Foto 3x4 (Smart Photo Upload)</h3>
        <p class="form-section-desc">Foto akan diperiksa otomatis di browser dan diproses ulang di server menjadi standar 3x4.</p>
        <div class="photo-uploader">
          <div class="photo-frame-wrap">
            <div class="photo-frame" id="foto-frame">
              <img id="foto-preview" class="foto34" alt="Pratinjau pas foto 3x4" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7">
              <div class="photo-placeholder">Pratinjau<br>Pas Foto 3x4</div>
            </div>
            <span class="photo-ratio-tag">Output: <?= FOTO_LEBAR ?> &times; <?= FOTO_TINGGI ?> px</span>
          </div>
          <div>
            <label for="foto">Unggah Pas Foto (JPG/JPEG/PNG)</label>
            <input type="file" name="foto" id="foto" data-foto accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
            <ul class="photo-rules">
              <li>Format file <strong>JPG/JPEG atau PNG</strong>, ukuran maksimal <strong>2 MB</strong>.</li>
              <li>Resolusi minimum <strong><?= FOTO_MIN_LEBAR ?> &times; <?= FOTO_MIN_TINGGI ?> piksel</strong>.</li>
              <li>Orientasi <strong>portrait 3:4</strong> (toleransi rasio 15%), wajah terlihat jelas dengan latar polos.</li>
              <li>Sistem memperbaiki orientasi EXIF, memotong terpusat, dan mengubah ukuran menjadi <strong><?= FOTO_LEBAR ?> &times; <?= FOTO_TINGGI ?> px (JPEG)</strong>.</li>
            </ul>
            <div id="foto-pesan" class="foto-pesan" aria-live="polite"></div>
            <div id="foto-meta" class="foto-meta"></div>
          </div>
        </div>
      </section>

      <section class="form-section">
        <h3 class="form-section-title">4. Dokumen Pendukung</h3>
        <p class="form-section-desc">Unggah berkas format JPG, PNG, atau PDF dengan ukuran maksimal 2 MB per file.</p>
        <div class="row2">
          <?php foreach (JENIS_DOKUMEN as $k => $lbl):
            if ($k === 'foto') {
                continue;
            }
          ?>
            <div class="field">
              <label for="doc-<?= e($k) ?>"><?= e($lbl) ?></label>
              <input type="file" id="doc-<?= e($k) ?>" name="<?= e($k) ?>" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="form-section">
        <div class="field">
          <label class="checkbox-row">
            <input type="checkbox" name="setuju" value="1" <?= !empty($old['setuju']) ? 'checked' : '' ?> required>
            <span>Saya menyatakan seluruh data dan dokumen yang diisi adalah benar dan dapat dipertanggungjawabkan.</span>
          </label>
        </div>
        <p class="muted">Biaya pendaftaran gelombang ini sebesar <strong><?= e(rupiah($g['biaya'])) ?></strong> dan dibayarkan pada tahap berikutnya setelah formulir terkirim.</p>
        <div class="actions-row">
          <button type="submit" class="btn-teal btn-lg">Kirim Formulir &amp; Lanjut Pembayaran</button>
          <a class="btn btn-outline" href="<?= e(url('')) ?>">Batal</a>
        </div>
      </section>
    </form>
  </div>
<?php endif; ?>
<?php page_footer();
