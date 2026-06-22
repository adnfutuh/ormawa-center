<?php // includes/form_prestasi.php ?>
<div class="row g-3">
  <div class="col-12">
    <label class="form-label-custom">Nama Prestasi <span class="text-danger">*</span></label>
    <input type="text" name="judul" class="form-control form-control-custom" required placeholder="Juara 1 Kompetisi...">
  </div>
  <div class="col-12">
    <label class="form-label-custom">Organisasi</label>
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
  <div class="col-md-6">
    <label class="form-label-custom">Tingkat</label>
    <select name="tingkat" class="form-select form-select-custom">
      <?php foreach(['Kampus','Kota','Provinsi','Nasional','Internasional'] as $t): ?>
      <option value="<?= $t ?>"><?= $t ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Tahun</label>
    <input type="number" name="tahun" class="form-control form-control-custom" value="<?= date('Y') ?>" min="2000" max="<?= date('Y')+1 ?>">
  </div>
  <div class="col-12">
    <label class="form-label-custom">Keterangan</label>
    <textarea name="keterangan" class="form-control form-control-custom" rows="2" placeholder="Keterangan tambahan..."></textarea>
  </div>
</div>
