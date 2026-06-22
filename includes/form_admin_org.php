<?php // includes/form_admin_org.php ?>
<div class="row g-3">
  <div class="col-12">
    <label class="form-label-custom">Nama Lengkap <span class="text-danger">*</span></label>
    <input type="text" name="nama" class="form-control form-control-custom" required placeholder="Nama lengkap admin">
  </div>
  <div class="col-12">
    <label class="form-label-custom">Email <span class="text-danger">*</span></label>
    <input type="email" name="email" class="form-control form-control-custom" required placeholder="email@admin.com">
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
    <label class="form-label-custom">Jabatan</label>
    <input type="text" name="jabatan" class="form-control form-control-custom" placeholder="Ketua, Admin, dll" value="Admin">
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Status</label>
    <select name="status" class="form-select form-select-custom">
      <option value="aktif">Aktif</option>
      <option value="nonaktif">Non-Aktif</option>
    </select>
  </div>
</div>
