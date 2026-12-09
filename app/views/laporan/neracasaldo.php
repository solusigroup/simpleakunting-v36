<div class="card shadow-sm">
    <div class="card-header">
        <h3>Neraca Saldo (Trial Balance)</h3>
    </div>
    <div class="card-body">
        <form id="laporan-form" action="<?php echo BASEURL; ?>/laporan/neracaSaldo" method="post">
            <?php echo csrf_field(); ?>
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="tanggal_selesai" class="form-label">Per Tanggal</label>
                    <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control" value="<?php echo $data['tanggal_selesai']; ?>">
                </div>
                <div class="col-md-3">
                    <label for="id_unit" class="form-label fw-bold">Unit Usaha</label>
                    <select name="id_unit" id="id_unit" class="form-select border-primary">
                        <option value="">-- Semua Unit --</option>
                        <?php foreach($data['units'] as $u): ?>
                            <option value="<?php echo $u['id_unit']; ?>" <?php echo ($data['id_unit'] == $u['id_unit']) ? 'selected' : ''; ?>>
                                <?php echo $u['nama_unit']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">Tampilkan</button>
                        <button type="button" id="btn-cetak-estetik" class="btn btn-dark text-nowrap" title="Cetak Dokumen Estetik (PBS-ERP)">
                            <i class="fas fa-print me-1"></i> Cetak
                        </button>
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Ekspor</button>
                            <ul class="dropdown-menu">
                                <li><button type="button" id="export-excel" class="dropdown-item"><i class="fas fa-file-excel text-success me-2"></i>ke Excel</button></li>
                                <li><button type="button" id="export-pdf" class="dropdown-item"><i class="fas fa-file-pdf text-danger me-2"></i>ke PDF (Dompdf)</button></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><button type="button" id="dropdown-cetak-estetik" class="dropdown-item"><i class="fas fa-print text-dark me-2"></i>Cetak Dokumen (Estetik)</button></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Input tersembunyi untuk ekspor -->
            <input type="hidden" name="id_unit_export" id="id_unit_export">
            <input type="hidden" name="tanggal_selesai_export" id="tanggal_selesai_export">
        </form>
    </div>
</div>

<div class="card shadow-sm mt-4">
    <div class="card-header">
        <h5 class="mb-0">Neraca Saldo</h5>
        <small class="text-muted">Periode per tanggal: <?php echo $data['periode_1'] ?></small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Kode Akun</th>
                        <th>Nama Akun</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        $totalDebit = 0;
                        $totalKredit = 0;
                        if (!empty($data['laporan'])):
                            foreach($data['laporan'] as $row):
                                $totalDebit += $row['debit'];
                                $totalKredit += $row['kredit'];
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['kode_akun']) ?></td>
                        <td><?php echo htmlspecialchars($row['nama_akun']) ?></td>
                        <td class="text-end"><?php echo ($row['debit'] > 0) ? number_format($row['debit'], 2, ',', '.') : '-' ?></td>
                        <td class="text-end"><?php echo ($row['kredit'] > 0) ? number_format($row['kredit'], 2, ',', '.') : '-' ?></td>
                    </tr>
                    <?php 
                            endforeach;
                        endif;
                    ?>
                </tbody>
                 <tfoot class="table-dark">
                    <tr>
                        <th colspan="2" class="text-end">Total</th>
                        <th class="text-end"><?php echo number_format($totalDebit, 2, ',', '.') ?></th>
                        <th class="text-end"><?php echo number_format($totalKredit, 2, ',', '.') ?></th>
                    </tr>
                    <tr>
                        <th colspan="2" class="text-end">Status</th>
                        <th colspan="2" class="text-center">
                            <?php if (number_format($totalDebit, 2) == number_format($totalKredit, 2)): ?>
                                <span class="badge text-bg-success">BALANCE</span>
                            <?php else: ?>
                                <span class="badge text-bg-danger">UNBALANCE</span>
                            <?php endif; ?>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="row mt-5" style="page-break-inside: avoid;">
            <div class="col-12 text-start mb-2 fw-semibold">
                <?php echo htmlspecialchars($data['kota_laporan'] ?? 'Mojokerto'); ?>, <?php echo tanggal_indo(date('Y-m-d')); ?>
            </div>
            <div class="col-6 text-center">
                <p><?php echo htmlspecialchars($data['penandatangan_1']['jabatan'] ?? ''); ?></p>
                <br><br><br><br>
                <p class="fw-bold mb-0"><u><?php echo htmlspecialchars($data['penandatangan_1']['nama_user'] ?? ''); ?></u></p>
            </div>
            <div class="col-6 text-center">
                <p><?php echo htmlspecialchars($data['penandatangan_2']['jabatan'] ?? ''); ?></p>
                <br><br><br><br>
                <p class="fw-bold mb-0"><u><?php echo htmlspecialchars($data['penandatangan_2']['nama_user'] ?? ''); ?></u></p>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('laporan-form');
        const exportExcelBtn = document.getElementById('export-excel');
        const exportPdfBtn = document.getElementById('export-pdf');

        function prepareExportData() {
            document.getElementById('id_unit_export').value = document.getElementById('id_unit').value;
            document.getElementById('tanggal_selesai_export').value = document.getElementById('tanggal_selesai').value;
        }

        if (exportExcelBtn) {
            exportExcelBtn.addEventListener('click', function() {
                prepareExportData();
                form.action = "<?php echo BASEURL; ?>/laporan/eksporNeracaSaldo";
                form.submit();
                form.action = "<?php echo BASEURL; ?>/laporan/neracaSaldo";
            });
        }
        
        const cetakEstetikBtn = document.getElementById('btn-cetak-estetik');
        const dropdownCetakBtn = document.getElementById('dropdown-cetak-estetik');

        function triggerCetakEstetik() {
            prepareExportData();
            form.action = "<?php echo BASEURL; ?>/laporan/cetakNeracaSaldo";
            form.target = "_blank";
            form.submit();
            form.action = "<?php echo BASEURL; ?>/laporan/neracaSaldo";
            form.target = "_self";
        }

        if (cetakEstetikBtn) {
            cetakEstetikBtn.addEventListener('click', triggerCetakEstetik);
        }
        if (dropdownCetakBtn) {
            dropdownCetakBtn.addEventListener('click', triggerCetakEstetik);
        }
    });
</script>