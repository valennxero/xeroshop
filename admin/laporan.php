<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$admin = require_role(ROLE_ADMIN);   // laporan keuangan: hanya administrator
$pdo   = db();
const LAP_PATH = 'admin/laporan.php';
const LAP_STATUS = ['dibayar' => 'Lunas (dibayar)', 'belum_bayar' => 'Belum bayar', 'semua' => 'Semua (kecuali batal)'];
const LAP_MAX_ROWS = 2000;

/* ---------- baca & validasi filter ---------- */
$errors = [];
$dari   = date_param(trim((string)($_GET['dari'] ?? '')));
$sampai = date_param(trim((string)($_GET['sampai'] ?? '')));
if (isset($_GET['dari']) && $_GET['dari'] !== '' && $dari === null) {
    $errors[] = 'Format tanggal "Dari" tidak valid.';
}
if (isset($_GET['sampai']) && $_GET['sampai'] !== '' && $sampai === null) {
    $errors[] = 'Format tanggal "Sampai" tidak valid.';
}
$dari   = $dari ?? date('Y-m-01');
$sampai = $sampai ?? date('Y-m-d');
if (!$errors && $dari > $sampai) {
    $errors[] = 'Tanggal "Dari" tidak boleh setelah tanggal "Sampai".';
}
if (!$errors && (strtotime($sampai) - strtotime($dari)) > 366 * 86400) {
    $errors[] = 'Rentang laporan maksimal 1 tahun.';
}
$status = (string)($_GET['status'] ?? 'dibayar');
if (!array_key_exists($status, LAP_STATUS)) {
    $status = 'dibayar';
}

/* ---------- query laporan ---------- */
$whereSql = 'p.tanggal >= ? AND p.tanggal < DATE_ADD(?, INTERVAL 1 DAY)';
$params   = [$dari . ' 00:00:00', $sampai];
if ($status === 'dibayar' || $status === 'belum_bayar') {
    $whereSql .= ' AND p.status = ?';
    $params[]  = $status;
} else {
    $whereSql .= " AND p.status <> 'batal'";
}

$rows = $ringkas = $perBarang = [];
$jumlah = 0;
$totalCents = 0;
if (!$errors) {
    $st = $pdo->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(p.total), 0) AS total FROM penjualan p WHERE ' . $whereSql);
    $st->execute($params);
    $ringkas    = $st->fetch();
    $jumlah     = (int)$ringkas['n'];
    $totalCents = to_cents($ringkas['total']);

    $st = $pdo->prepare('SELECT p.no_faktur, p.tanggal, p.status, p.total, c.nama AS customer, m.no_pemesanan
                           FROM penjualan p JOIN users c ON c.id_user = p.id_customer
                           LEFT JOIN pemesanan m ON m.id_pemesanan = p.id_pemesanan
                          WHERE ' . $whereSql . ' ORDER BY p.tanggal, p.id_penjualan LIMIT ' . (LAP_MAX_ROWS + 1));
    $st->execute($params);
    $rows = $st->fetchAll();

    $st = $pdo->prepare('SELECT b.kode_barang, b.nama_barang, SUM(d.jumlah) AS qty, SUM(d.subtotal) AS omzet
                           FROM detail_penjualan d JOIN penjualan p ON p.id_penjualan = d.id_penjualan
                           JOIN barang b ON b.id_barang = d.id_barang
                          WHERE ' . $whereSql . ' GROUP BY b.id_barang, b.kode_barang, b.nama_barang ORDER BY omzet DESC LIMIT 50');
    $st->execute($params);
    $perBarang = $st->fetchAll();
}
$terpotong = count($rows) > LAP_MAX_ROWS;
if ($terpotong) {
    $rows = array_slice($rows, 0, LAP_MAX_ROWS);
}

/* ---------- PDF ---------- */
if (($_GET['aksi'] ?? '') === 'pdf') {
    if ($errors) {
        flash('error', implode(' ', $errors));
        redirect(LAP_PATH);
    }
    require_once ROOT_PATH . '/lib/dompdf/autoload.inc.php';

    $logo = '';
    $logoPath = ROOT_PATH . '/assets/logobrand.jpg';
    if (is_file($logoPath) && filesize($logoPath) < 2 * 1024 * 1024) {
        $logo = '<img src="data:image/jpeg;base64,' . base64_encode((string)file_get_contents($logoPath)) . '" style="height:42px">';
    }
    $fmtTgl = static function (string $d): string { return date('d/m/Y', strtotime($d)); };

    ob_start();
    ?>
<!doctype html><html><head><meta charset="utf-8">
<style>
  @page { margin: 28mm 14mm 18mm 14mm; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1f2937; }
  .head { position: fixed; top: -22mm; left: 0; right: 0; border-bottom: 1px solid #9ca3af; padding-bottom: 4px; }
  .head table { width: 100%; border-collapse: collapse; } .head td { border: 0; padding: 0; vertical-align: middle; }
  h1 { font-size: 15pt; margin: 0; } .muted { color: #6b7280; font-size: 8pt; }
  table.data { width: 99%; border-collapse: collapse; margin-top: 8px; }
  table.data th { background: #e5e7eb; text-align: left; padding: 5px 6px; border: 1px solid #9ca3af; font-size: 8.5pt; }
  table.data td { padding: 4px 6px; border: 1px solid #d1d5db; font-size: 8.5pt; }
  thead { display: table-header-group; } tr { page-break-inside: avoid; }
  .num { text-align: right; white-space: nowrap; } .nw { white-space: nowrap; } .tot td { font-weight: bold; background: #f3f4f6; }
  h2 { font-size: 11pt; margin: 16px 0 2px; }
  .sum { width: 100%; border-collapse: collapse; margin: 8px 0; } .sum td { border: 1px solid #d1d5db; padding: 6px 8px; width: 50%; }
  .big { font-size: 13pt; font-weight: bold; }
</style></head><body>
<div class="head"><table><tr>
  <td style="width:70px"><?= $logo ?></td>
  <td><h1><?= e(APP_NAME) ?> &mdash; Laporan Penjualan</h1>
      <div class="muted">Periode <?= e($fmtTgl($dari)) ?> s.d. <?= e($fmtTgl($sampai)) ?> &middot; Status: <?= e(LAP_STATUS[$status]) ?></div></td>
  <td class="muted" style="text-align:right">Dicetak: <?= e(date('d/m/Y H:i')) ?><br>Oleh: <?= e($admin['nama']) ?></td>
</tr></table></div>

<table class="sum"><tr>
  <td><span class="muted">Jumlah transaksi</span><br><span class="big"><?= (int)$jumlah ?></span></td>
  <td><span class="muted"><?= $status === 'dibayar' ? 'Total penjualan (lunas)' : 'Total nilai transaksi' ?></span><br><span class="big"><?= e(rupiah(from_cents($totalCents))) ?></span></td>
</tr></table>

<h2>Rincian transaksi</h2>
<table class="data">
  <thead><tr><th style="width:22px">No</th><th class="nw">Tanggal</th><th class="nw">No. Faktur</th><th>Customer</th><th class="nw">Sumber</th><th class="nw">Status</th><th class="num">Total</th></tr></thead>
  <tbody>
  <?php $no = 0; foreach ($rows as $r): $no++; ?>
    <tr><td><?= $no ?></td><td class="nw"><?= e(date('d/m/Y H:i', strtotime($r['tanggal']))) ?></td><td class="nw"><?= e($r['no_faktur']) ?></td>
      <td><?= e($r['customer']) ?></td><td class="nw"><?= $r['no_pemesanan'] ? e($r['no_pemesanan']) : 'Langsung' ?></td>
      <td class="nw"><?= e(str_replace('_', ' ', $r['status'])) ?></td><td class="num"><?= e(rupiah($r['total'])) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;color:#6b7280">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
  </tbody>
  <?php if ($rows): ?><tfoot><tr class="tot"><td colspan="6" class="num">TOTAL</td><td class="num"><?= e(rupiah(from_cents($totalCents))) ?></td></tr></tfoot><?php endif; ?>
</table>
<?php if ($terpotong): ?><p class="muted">Catatan: hanya <?= LAP_MAX_ROWS ?> transaksi pertama yang ditampilkan. Persempit rentang tanggal untuk melihat semuanya.</p><?php endif; ?>

<?php if ($perBarang): ?>
<h2>Penjualan per barang</h2>
<table class="data">
  <thead><tr><th class="nw">Kode</th><th>Barang</th><th class="num">Jumlah terjual</th><th class="num">Nilai penjualan</th></tr></thead>
  <tbody>
  <?php foreach ($perBarang as $b): ?>
    <tr><td><?= e($b['kode_barang']) ?></td><td><?= e($b['nama_barang']) ?></td><td class="num"><?= (int)$b['qty'] ?></td><td class="num"><?= e(rupiah($b['omzet'])) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</body></html>
<?php
    $html = ob_get_clean();

    $opt = new Dompdf\Options();
    $opt->set('isRemoteEnabled', false);        // cegah SSRF / pemuatan resource dari internet
    $opt->set('isPhpEnabled', false);           // tidak mengeksekusi PHP di dalam template
    $opt->set('isJavascriptEnabled', false);
    $opt->set('chroot', ROOT_PATH);             // batasi akses file lokal ke folder proyek
    $opt->set('defaultFont', 'DejaVu Sans');
    $pdf = new Dompdf\Dompdf($opt);
    $pdf->loadHtml($html, 'UTF-8');
    $pdf->setPaper('A4', 'portrait');
    $pdf->render();
    $canvas = $pdf->getCanvas();
    $font   = $pdf->getFontMetrics()->get_font('DejaVu Sans', 'normal');
    $canvas->page_text(500, 820, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $font, 8, [0.42, 0.45, 0.5]);
    $out = $pdf->output();

    audit('EXPORT_LAPORAN', $dari . '..' . $sampai . ' ' . $status . ' n=' . $jumlah);
    $name = 'laporan-penjualan_' . $dari . '_' . $sampai . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $name . '"');
    header('Content-Length: ' . strlen($out));
    header('X-Content-Type-Options: nosniff');
    echo $out;
    exit;
}

/* ---------- tampilan layar ---------- */
$qs = http_build_query(['aksi' => 'pdf', 'dari' => $dari, 'sampai' => $sampai, 'status' => $status]);
render_header('Laporan Penjualan');
?>
<div class="page-head"><h1>Laporan Penjualan</h1>
  <?php if (!$errors): ?><a class="btn" href="<?= e(url(LAP_PATH . '?' . $qs)) ?>" target="_blank" rel="noopener">Cetak PDF</a><?php endif; ?></div>

<form method="get" class="toolbar" action="<?= e(url(LAP_PATH)) ?>">
  <label class="inline-label">Dari <input type="date" name="dari" value="<?= e($dari) ?>" required></label>
  <label class="inline-label">Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>" required></label>
  <select name="status" aria-label="Status">
    <?php foreach (LAP_STATUS as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Tampilkan</button>
</form>

<?php foreach ($errors as $m): ?><div class="alert alert-error"><?= e($m) ?></div><?php endforeach; ?>

<?php if (!$errors): ?>
<div class="stats">
  <div class="stat"><div class="stat-value"><?= (int)$jumlah ?></div><div class="stat-label">Jumlah transaksi</div></div>
  <div class="stat"><div class="stat-value"><?= e(rupiah(from_cents($totalCents))) ?></div><div class="stat-label"><?= $status === 'dibayar' ? 'Total penjualan (lunas)' : 'Total nilai transaksi' ?></div></div>
</div>

<h2>Rincian transaksi</h2>
<div class="table-wrap"><table>
  <thead><tr><th>Tanggal</th><th>No. Faktur</th><th>Customer</th><th>Sumber</th><th>Status</th><th class="num">Total</th></tr></thead>
  <tbody>
  <?php foreach (array_slice($rows, 0, 100) as $r): ?>
    <tr><td><?= e($r['tanggal']) ?></td><td><?= e($r['no_faktur']) ?></td><td><?= e($r['customer']) ?></td>
      <td><?= $r['no_pemesanan'] ? e($r['no_pemesanan']) : 'Langsung' ?></td><td><?= status_badge($r['status']) ?></td><td class="num"><?= e(rupiah($r['total'])) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php if (count($rows) > 100): ?><p class="muted">Menampilkan 100 transaksi pertama. File PDF memuat seluruh transaksi pada periode ini.</p><?php endif; ?>

<?php if ($perBarang): ?>
<h2>Penjualan per barang</h2>
<div class="table-wrap"><table>
  <thead><tr><th>Kode</th><th>Barang</th><th class="num">Jumlah terjual</th><th class="num">Nilai penjualan</th></tr></thead>
  <tbody>
  <?php foreach ($perBarang as $b): ?>
    <tr><td><?= e($b['kode_barang']) ?></td><td><?= e($b['nama_barang']) ?></td><td class="num"><?= (int)$b['qty'] ?></td><td class="num"><?= e(rupiah($b['omzet'])) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php endif; ?>
<?php render_footer();