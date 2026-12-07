    <div class="card shadow-sm">
        <div class="card-header"><h3>Form Tambah Pelanggan</h3></div>
        <div class="card-body">
            <form action="<?php echo BASEURL; ?>/pelanggan/simpan" method="post">
            <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label for="nama_pelanggan" class="form-label">Nama Pelanggan <span class="text-danger">*</span></label>
                    <input type="text" id="nama_pelanggan" name="nama_pelanggan" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="id_unit" class="form-label">Unit Usaha</label>
                    <select name="id_unit" id="id_unit" class="form-select">
                        <option value="">-- Umum / Semua Unit Usaha --</option>
                        <?php foreach ($data['units'] ?? [] as $u): ?>
                            <option value="<?php echo htmlspecialchars($u['id_unit'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($u['nama_unit'], ENT_QUOTES, 'UTF-8'); ?><?php echo !empty($u['kode_unit']) ? ' (' . htmlspecialchars($u['kode_unit'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?><?php echo !empty($u['is_default']) ? ' - Unit Utama' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Pilih unit usaha terkait pelanggan ini, atau biarkan "Umum" jika berlaku untuk semua unit.</div>
                </div>
                <div class="mb-3">
                    <label for="alamat" class="form-label">Alamat</label>
                    <textarea id="alamat" name="alamat" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-3">
                    <label for="telepon" class="form-label">Telepon</label>
                    <input type="text" id="telepon" name="telepon" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="saldo_awal_piutang" class="form-label">Saldo Awal Piutang</label>
                    <input type="number" step="0.01" id="saldo_awal_piutang" name="saldo_awal_piutang" class="form-control" value="0.00">
                </div>
                <hr>
                <a href="<?php echo BASEURL; ?>/pelanggan" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>
    

