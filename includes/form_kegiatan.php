<?php // includes/form_kegiatan.php ?>
<div class="row g-3">
  <div class="col-12">
    <label class="form-label-custom">Judul Kegiatan <span class="text-danger">*</span></label>
    <input type="text" name="judul" class="form-control form-control-custom" required placeholder="Judul kegiatan...">
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Organisasi <span class="text-danger">*</span></label>
    <select name="organisasi_id" class="form-select form-select-custom" required>
  <option value="">— Pilih Organisasi —</option>

  <?php if (isset($orgs_list)): ?>
      <?php while ($o = $orgs_list->fetch_assoc()): ?>
          <option value="<?= $o['id'] ?>">
              <?= htmlspecialchars($o['nama']) ?>
          </option>
      <?php endwhile; ?>
  <?php endif; ?>
</select>
  </div>
  <div class="col-md-3">
    <label class="form-label-custom">Tanggal <span class="text-danger">*</span></label>
    <input type="date" name="tanggal" class="form-control form-control-custom" required>
  </div>
  <div class="col-md-3">
    <label class="form-label-custom">Kuota</label>
    <input type="number" name="kuota" class="form-control form-control-custom" placeholder="0 = tidak terbatas" min="0">
  </div>
  <div class="col-md-3">
    <label class="form-label-custom">Waktu Mulai</label>
    <input type="time" name="waktu_mulai" class="form-control form-control-custom">
  </div>
  <div class="col-md-3">
    <label class="form-label-custom">Waktu Selesai</label>
    <input type="time" name="waktu_selesai" class="form-control form-control-custom">
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Lokasi</label>
    <input type="text" name="lokasi" class="form-control form-control-custom" placeholder="Nama lokasi / venue">
  </div>
  <div class="col-md-4">
    <label class="form-label-custom">Status</label>
    <select name="status" class="form-select form-select-custom">
      <option value="upcoming">Akan Datang</option>
      <option value="ongoing">Berlangsung</option>
      <option value="selesai">Selesai</option>
      <option value="dibatalkan">Dibatalkan</option>
    </select>
  </div>
  <div class="col-md-8">
    <label class="form-label-custom">Poster</label>
    <input type="file" name="poster" class="form-control form-control-custom" accept="image/*">
    <small class="text-muted">Format: JPG, PNG, WEBP.</small>
  </div>
  <div class="col-12">
    <label class="form-label-custom">Deskripsi</label>
    <textarea name="deskripsi" class="form-control form-control-custom" rows="3" placeholder="Deskripsi kegiatan..."></textarea>
  </div>
</div>
