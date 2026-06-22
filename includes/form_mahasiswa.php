<?php // includes/form_mahasiswa.php ?>
<div class="row g-3">
  <div class="col-md-4">
    <label class="form-label-custom">NIM <span class="text-danger">*</span></label>
    <input type="text" name="nim" class="form-control form-control-custom" required placeholder="22.51.0001">
  </div>
  <div class="col-md-8">
    <label class="form-label-custom">Nama Lengkap <span class="text-danger">*</span></label>
    <input type="text" name="nama" class="form-control form-control-custom" required placeholder="Nama lengkap mahasiswa">
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Email <span class="text-danger">*</span></label>
    <input type="email" name="email" class="form-control form-control-custom" required placeholder="email@mhs.ac.id">
  </div>
  <div class="col-md-3">
    <label class="form-label-custom">Jenis Kelamin</label>
    <select name="gender" class="form-select form-select-custom">
      <option value="Laki-Laki">Laki-Laki</option>
      <option value="Perempuan">Perempuan</option>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label-custom">No. Telepon</label>
    <input type="text" name="notelp" class="form-control form-control-custom" placeholder="08xxxxxxxxxx">
  </div>
  <div class="col-md-5">
    <label class="form-label-custom">Program Studi</label>
    <input type="text" name="prodi" class="form-control form-control-custom" placeholder="Teknik Informatika">
  </div>
  <div class="col-md-4">
    <label class="form-label-custom">Kelas</label>
    <input type="text" name="kelas" class="form-control form-control-custom" placeholder="22.3A.01">
  </div>
  <div class="col-md-3">
    <label class="form-label-custom">Angkatan</label>
    <input type="number" name="angkatan" class="form-control form-control-custom" placeholder="<?= date('Y') ?>" min="2000" max="<?= date('Y') ?>">
  </div>
  <div class="col-12">
    <label class="form-label-custom">Alamat</label>
    <textarea name="alamat" class="form-control form-control-custom" rows="2" placeholder="Alamat lengkap..."></textarea>
  </div>
  <?php if (isset($orgs_list)): ?>
  <div class="col-12">
    <label class="form-label-custom">Daftarkan ke Organisasi</label>
    <select name="organisasi_id" class="form-select form-select-custom">
      <option value="">— Tidak ada —</option>
      <?php while ($o = $orgs_list->fetch_assoc()): ?>
      <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['nama']) ?></option>
      <?php endwhile; ?>
    </select>
  </div>
  <?php endif; ?>
</div>
