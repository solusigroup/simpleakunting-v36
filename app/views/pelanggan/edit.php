    <div class="card shadow-sm">
        <div class="card-header"><h3>Form Edit Pelanggan</h3></div>
        <div class="card-body">
            <form action="<?php echo BASEURL; ?>/pelanggan/update" method="post">
            <?php echo csrf_field(); ?>
                <input type="hidden" name="id_pelanggan" value="<?php echo htmlspecialchars($data['pelanggan']['id_pelanggan'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="mb-3">
                    <label for="nama_pelanggan" class="form-label">Nama Pelanggan <span class="text-danger">*</span></label>
                    <input type="text" id="nama_pelanggan" name="nama_pelanggan" class="form-control" value="<?php echo htmlspecialchars($data['pelanggan']['nama_pelanggan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="id_unit" class="form-label">Unit Usaha</label>
                    <select name="id_unit" id="id_unit" class="form-select">
                        <option value="">-- Umum / Semua Unit Usaha --</option>
                        <?php foreach ($data['units'] ?? [] as $u): ?>
                            <option value="<?php echo htmlspecialchars($u['id_unit'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo ((string)($data['pelanggan']['id_unit'] ?? '') === (string)$u['id_unit']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['nama_unit'], ENT_QUOTES, 'UTF-8'); ?><?php echo !empty($u['kode_unit']) ? ' (' . htmlspecialchars($u['kode_unit'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?><?php echo !empty($u['is_default']) ? ' - Unit Utama' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Pilih unit usaha terkait pelanggan ini, atau biarkan "Umum" jika berlaku untuk semua unit.</div>
                </div>
                <div class="mb-3">
                    <label for="alamat" class="form-label">Alamat</label>
                    <textarea id="alamat" name="alamat" class="form-control" rows="2"><?php echo htmlspecialchars($data['pelanggan']['alamat'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="telepon" class="form-label">Telepon</label>
                    <input type="text" id="telepon" name="telepon" class="form-control" value="<?php echo htmlspecialchars($data['pelanggan']['telepon'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($data['pelanggan']['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="mb-3">
                    <label for="saldo_awal_piutang" class="form-label">Saldo Awal Piutang</label>
                    <input type="number" step="0.01" id="saldo_awal_piutang" name="saldo_awal_piutang" class="form-control" value="<?php echo htmlspecialchars($data['pelanggan']['saldo_awal_piutang'] ?? '0', ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <hr>
                <a href="<?php echo BASEURL; ?>/pelanggan" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>
    

