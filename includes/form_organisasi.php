<?php // includes/form_organisasi.php — reused in tambah & edit modal ?>
<div class="row g-3">
  <div class="col-md-8">
    <label class="form-label-custom">Nama Organisasi <span class="text-danger">*</span></label>
    <input type="text" name="nama" class="form-control form-control-custom" required placeholder="Nama lengkap organisasi">
  </div>
  <div class="col-md-4">
    <label class="form-label-custom">Singkatan</label>
    <input type="text" name="singkatan" class="form-control form-control-custom" placeholder="misal: HIMA IF">
  </div>
  <div class="col-md-4">
    <label class="form-label-custom">Kategori <span class="text-danger">*</span></label>
    <select name="kategori" class="form-select form-select-custom" required>
      <?php foreach(['HIMA','BEM','UKM','Lainnya'] as $k): ?>
      <option value="<?= $k ?>"><?= $k ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label-custom">Email</label>
    <input type="email" name="email" class="form-control form-control-custom" placeholder="email@org.ac.id">
  </div>
  <div class="col-md-4">
    <label class="form-label-custom">Instagram</label>
    <input type="text" name="instagram" class="form-control form-control-custom" placeholder="@username">
  </div>
  <div class="col-12">
    <label class="form-label-custom">Deskripsi</label>
    <textarea name="deskripsi" class="form-control form-control-custom" rows="3" placeholder="Deskripsi singkat organisasi..."></textarea>
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Visi</label>
    <textarea name="visi" class="form-control form-control-custom" rows="2" placeholder="Visi organisasi..."></textarea>
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Misi</label>
    <textarea name="misi" class="form-control form-control-custom" rows="2" placeholder="Misi organisasi..."></textarea>
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Logo</label>
    <input type="file" name="logo" class="form-control form-control-custom" accept="image/*">
    <small class="text-muted">Format: JPG, PNG, WEBP. Maks 2MB.</small>
  </div>
  <div class="col-md-6">
    <label class="form-label-custom">Status</label>
    <select name="status" class="form-select form-select-custom">
      <option value="aktif">Aktif</option>
      <option value="nonaktif">Non-Aktif</option>
    </select>
  </div>
</div>
