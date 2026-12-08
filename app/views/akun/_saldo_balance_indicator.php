<?php
$summary = $saldoIndicatorSummary ?? [
    'total_debit' => 0.0,
    'total_kredit' => 0.0,
    'selisih' => 0.0,
    'selisih_abs' => 0.0,
    'is_balanced' => true,
    'has_entries' => false,
    'sisi_kurang' => null,
    'filled_count' => 0,
];
$baseSummary = $saldoIndicatorBaseSummary ?? $summary;
$isLiveMode = !empty($saldoIndicatorLiveMode);

$hasEntries = !empty($summary['has_entries']);
$isBalanced = !empty($summary['is_balanced']);

if (!$hasEntries) {
    $alertClass = 'alert-info';
    $borderColor = '#0ea5e9';
    $iconClass = 'bi-info-circle-fill text-info';
    $badgeClass = 'bg-secondary';
    $badgeIcon = 'bi-dash-circle';
    $badgeText = 'BELUM ADA ENTRY';
} elseif ($isBalanced) {
    $alertClass = 'alert-success';
    $borderColor = '#10b981';
    $iconClass = 'bi-check-circle-fill text-success';
    $badgeClass = 'bg-success';
    $badgeIcon = 'bi-check-circle-fill';
    $badgeText = 'SUDAH BALANCE';
} else {
    $alertClass = 'alert-danger';
    $borderColor = '#ef4444';
    $iconClass = 'bi-exclamation-triangle-fill text-danger';
    $badgeClass = 'bg-danger';
    $badgeIcon = 'bi-exclamation-octagon-fill';
    $badgeText = 'BELUM BALANCE';
}

$fmtRp = static function ($amount) {
    return 'Rp ' . number_format((float)$amount, 2, ',', '.');
};
?>

<div id="saldo-awal-balance-card"
     class="alert <?php echo $alertClass; ?> border-0 shadow-sm mb-3 p-3"
     style="border-left: 5px solid <?php echo $borderColor; ?> !important;"
     data-live="<?php echo $isLiveMode ? '1' : '0'; ?>"
     data-base-debit="<?php echo htmlspecialchars((string)(float)$baseSummary['total_debit'], ENT_QUOTES, 'UTF-8'); ?>"
     data-base-kredit="<?php echo htmlspecialchars((string)(float)$baseSummary['total_kredit'], ENT_QUOTES, 'UTF-8'); ?>"
     data-base-filled="<?php echo (int)($baseSummary['filled_count'] ?? 0); ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div class="d-flex align-items-start gap-3">
            <i id="saldo-balance-icon" class="bi <?php echo $iconClass; ?> fs-3 mt-1 flex-shrink-0"></i>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h6 class="fw-bold mb-0">Indikator Keseimbangan Saldo Awal (Balance Check)</h6>
                    <span class="badge bg-dark bg-opacity-75">Wajib Balance: Total Debit = Total Kredit</span>
                </div>
                <p id="saldo-balance-message" class="mb-0 small">
                    <?php if (!$hasEntries): ?>
                        Belum ada saldo awal yang di-entry. Entry saldo awal pada akun <strong>Detail</strong> harus dilakukan hingga mencapai kondisi <strong>Balance</strong> (Total Saldo Awal Debit sama dengan Total Saldo Awal Kredit).
                    <?php elseif ($isBalanced): ?>
                        Saldo awal yang di-entry <strong>sudah balance</strong> (seimbang). Total Saldo Awal Debit sama dengan Total Saldo Awal Kredit (Selisih Rp 0,00).
                    <?php else: ?>
                        Entry saldo awal harus dilakukan hingga mencapai <strong>Balance</strong>. Saat ini saldo awal yang di-entry <strong>belum balance</strong> dengan selisih <strong><?php echo $fmtRp($summary['selisih_abs']); ?></strong> — kurang <strong><?php echo $fmtRp($summary['selisih_abs']); ?></strong> pada sisi <strong><?php echo htmlspecialchars($summary['sisi_kurang']); ?></strong>.
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <span id="saldo-balance-badge" class="badge <?php echo $badgeClass; ?> px-3 py-2 fs-6 text-nowrap align-self-center">
            <i class="bi <?php echo $badgeIcon; ?> me-1"></i> <?php echo $badgeText; ?>
        </span>
    </div>

    <div class="row g-2 mt-2">
        <div class="col-md-4">
            <div class="p-2 rounded bg-body-tertiary border d-flex justify-content-between align-items-center">
                <span class="small text-muted">Total Saldo Awal Debit</span>
                <strong id="saldo-total-debit" class="font-monospace"><?php echo $fmtRp($summary['total_debit']); ?></strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-2 rounded bg-body-tertiary border d-flex justify-content-between align-items-center">
                <span class="small text-muted">Total Saldo Awal Kredit</span>
                <strong id="saldo-total-kredit" class="font-monospace"><?php echo $fmtRp($summary['total_kredit']); ?></strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-2 rounded bg-body-tertiary border d-flex justify-content-between align-items-center">
                <div>
                    <span class="small text-muted d-block">Selisih (Debit - Kredit)</span>
                    <small id="saldo-selisih-ket" class="text-muted">
                        <?php
                        if (!$hasEntries) {
                            echo 'Belum ada entry';
                        } elseif ($isBalanced) {
                            echo 'Seimbang (Rp 0)';
                        } else {
                            echo 'Kurang di sisi ' . htmlspecialchars($summary['sisi_kurang']);
                        }
                        ?>
                    </small>
                </div>
                <strong id="saldo-selisih" class="font-monospace <?php echo (!$isBalanced) ? 'text-danger' : ($hasEntries ? 'text-success' : ''); ?>">
                    <?php echo $fmtRp($summary['selisih_abs']); ?>
                </strong>
            </div>
        </div>
    </div>

    <?php if ($isLiveMode): ?>
        <div id="saldo-header-note" class="small text-muted mt-2 d-none">
            <i class="bi bi-info-circle me-1"></i>
            Akun bertipe <strong>Header</strong> selalu memiliki Saldo Awal <code>0,00</code> karena nilainya otomatis merupakan akumulasi dari akun <strong>Detail</strong> di bawahnya.
        </div>
    <?php endif; ?>
</div>

<?php if ($isLiveMode): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const card = document.getElementById('saldo-awal-balance-card');
    if (!card || card.dataset.live !== '1') return;

    const saldoInput = document.getElementById('saldo_awal');
    const posisiSelect = document.getElementById('posisi_saldo_normal');
    const tipeSelect = document.getElementById('tipe_akun');

    const iconEl = document.getElementById('saldo-balance-icon');
    const msgEl = document.getElementById('saldo-balance-message');
    const badgeEl = document.getElementById('saldo-balance-badge');
    const totalDebitEl = document.getElementById('saldo-total-debit');
    const totalKreditEl = document.getElementById('saldo-total-kredit');
    const selisihEl = document.getElementById('saldo-selisih');
    const selisihKetEl = document.getElementById('saldo-selisih-ket');
    const headerNoteEl = document.getElementById('saldo-header-note');

    const baseDebit = parseFloat(card.dataset.baseDebit) || 0;
    const baseKredit = parseFloat(card.dataset.baseKredit) || 0;
    const baseFilled = parseInt(card.dataset.baseFilled, 10) || 0;

    const rupiahFmt = new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    function formatRp(num) {
        return 'Rp ' + rupiahFmt.format(Math.round((num + Number.EPSILON) * 100) / 100);
    }

    function updateIndicator() {
        const tipe = tipeSelect ? tipeSelect.value : 'Detail';
        const isHeader = tipe === 'Header';
        const posisi = posisiSelect ? posisiSelect.value : 'Debit';
        const rawVal = saldoInput ? (parseFloat(saldoInput.value) || 0) : 0;

        if (saldoInput) {
            saldoInput.readOnly = isHeader;
            saldoInput.classList.toggle('bg-light', isHeader);
        }
        if (headerNoteEl) {
            headerNoteEl.classList.toggle('d-none', !isHeader);
        }

        let currentDebit = 0;
        let currentKredit = 0;
        let currentFilled = 0;

        if (!isHeader) {
            if (Math.abs(rawVal) >= 0.01) {
                currentFilled = 1;
            }
            if ((posisi === 'Debit' && rawVal >= 0) || (posisi === 'Kredit' && rawVal < 0)) {
                currentDebit = Math.abs(rawVal);
            } else {
                currentKredit = Math.abs(rawVal);
            }
        }

        const totalDebit = Math.round((baseDebit + currentDebit) * 100) / 100;
        const totalKredit = Math.round((baseKredit + currentKredit) * 100) / 100;
        const selisih = Math.round((totalDebit - totalKredit) * 100) / 100;
        const selisihAbs = Math.abs(selisih);
        const isBalanced = selisihAbs < 0.01;
        const hasEntries = totalDebit >= 0.01 || totalKredit >= 0.01 || (baseFilled + currentFilled) > 0;
        const sisiKurang = isBalanced ? null : (selisih > 0 ? 'Kredit' : 'Debit');

        totalDebitEl.textContent = formatRp(totalDebit);
        totalKreditEl.textContent = formatRp(totalKredit);
        selisihEl.textContent = formatRp(selisihAbs);

        card.classList.remove('alert-info', 'alert-success', 'alert-danger');
        selisihEl.classList.remove('text-success', 'text-danger');

        if (!hasEntries) {
            card.classList.add('alert-info');
            card.style.setProperty('border-left', '5px solid #0ea5e9', 'important');
            iconEl.className = 'bi bi-info-circle-fill text-info fs-3 mt-1 flex-shrink-0';
            badgeEl.className = 'badge bg-secondary px-3 py-2 fs-6 text-nowrap align-self-center';
            badgeEl.innerHTML = '<i class="bi bi-dash-circle me-1"></i> BELUM ADA ENTRY';
            selisihKetEl.textContent = 'Belum ada entry';
            msgEl.innerHTML = 'Belum ada saldo awal yang di-entry. Entry saldo awal pada akun <strong>Detail</strong> harus dilakukan hingga mencapai kondisi <strong>Balance</strong> (Total Saldo Awal Debit sama dengan Total Saldo Awal Kredit).';
        } else if (isBalanced) {
            card.classList.add('alert-success');
            card.style.setProperty('border-left', '5px solid #10b981', 'important');
            iconEl.className = 'bi bi-check-circle-fill text-success fs-3 mt-1 flex-shrink-0';
            badgeEl.className = 'badge bg-success px-3 py-2 fs-6 text-nowrap align-self-center';
            badgeEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> SUDAH BALANCE';
            selisihEl.classList.add('text-success');
            selisihKetEl.textContent = 'Seimbang (Rp 0)';
            msgEl.innerHTML = 'Saldo awal yang di-entry <strong>sudah balance</strong> (seimbang). Total Saldo Awal Debit sama dengan Total Saldo Awal Kredit (Selisih Rp 0,00).';
        } else {
            card.classList.add('alert-danger');
            card.style.setProperty('border-left', '5px solid #ef4444', 'important');
            iconEl.className = 'bi bi-exclamation-triangle-fill text-danger fs-3 mt-1 flex-shrink-0';
            badgeEl.className = 'badge bg-danger px-3 py-2 fs-6 text-nowrap align-self-center';
            badgeEl.innerHTML = '<i class="bi bi-exclamation-octagon-fill me-1"></i> BELUM BALANCE';
            selisihEl.classList.add('text-danger');
            selisihKetEl.textContent = 'Kurang di sisi ' + sisiKurang;
            msgEl.innerHTML = 'Entry saldo awal harus dilakukan hingga mencapai <strong>Balance</strong>. Saat ini saldo awal yang di-entry <strong>belum balance</strong> dengan selisih <strong>' + formatRp(selisihAbs) + '</strong> — kurang <strong>' + formatRp(selisihAbs) + '</strong> pada sisi <strong>' + sisiKurang + '</strong>.';
        }
    }

    if (saldoInput) saldoInput.addEventListener('input', updateIndicator);
    if (posisiSelect) posisiSelect.addEventListener('change', updateIndicator);
    if (tipeSelect) tipeSelect.addEventListener('change', updateIndicator);

    updateIndicator();
});
</script>
<?php endif; ?>
