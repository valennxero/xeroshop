<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$staff = require_role(ROLE_ADMIN, ROLE_PEGAWAI);
$pdo   = db();
const PO_PATH = 'staff/pemesanan.php';
const PO_STATUSES = ['menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'selesai'];
const BAYAR_FILTERS = ['belum' => 'Belum bayar', 'verifikasi' => 'Menunggu verifikasi', 'lunas' => 'Lunas'];
// Pembayaran terakhir pada faktur sebuah PO (subquery dipakai di SELECT dan WHERE)
const LAST_PAY_SQL = '(SELECT b.status FROM pembayaran b WHERE b.id_penjualan = pj.id_penjualan ORDER BY b.id_pembayaran DESC LIMIT 1)';

/** Ringkasan status bayar dari status faktur + pembayaran terakhir. @return array{0:string,1:string} [label, kelas badge] */
function bayar_label(?string $statusFaktur, ?string $bayarTerakhir): array
{
    if ($statusFaktur === null) {
        return ['-', 'none'];                       // PO belum disetujui / ditolak / dibatalkan: belum ada faktur
    }
    if ($statusFaktur === 'dibayar') {
        return ['Lunas', 'badge-on'];
    }
    if ($statusFaktur === 'batal') {
        return ['Faktur batal', 'badge-off'];
    }
    if ($bayarTerakhir === 'menunggu_verifikasi') {
        return ['Menunggu verifikasi', ''];
    }
    if ($bayarTerakhir === 'ditolak') {
        return ['Bukti ditolak, belum bayar', 'badge-off'];
    }
    return ['Belum bayar', 'badge-off'];
}

function bayar_badge(?string $statusFaktur, ?string $bayarTerakhir): string
{
    [$label, $cls] = bayar_label($statusFaktur, $bayarTerakhir);
    return $cls === 'none' ? '<span class="muted">-</span>' : '<span class="badge ' . $cls . '">' . e($label) . '</span>';
}

/* ---------- POST: setujui / tolak ---------- */
if (is_post()) {
    $do = post_str('do');
    $id = int_or_null($_POST['id'] ?? null);
    if ($id === null || !in_array($do, ['setujui', 'tolak'], true)) {
        abort(404);
    }
    if ($do === 'setujui') {
        $res = approve_pemesanan($id, $staff['id_user']);
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'PO disetujui. Stok dikurangi dan faktur dibuat.' : $res['error']);
    } else {
        $ok = close_pemesanan($id, 'ditolak');
        flash($ok ? 'success' : 'error', $ok ? 'PO ditolak.' : 'PO tidak dapat ditolak (sudah diproses).');
    }
    redirect(PO_PATH . '?id=' . $id);
}

/* ---------- GET: detail ---------- */
$id = int_or_null($_GET['id'] ?? null);
if ($id !== null) {
    $po = load_po($id);
    if (!$po) {
        abort(404);
    }
    $items = load_po_items($id);
    $pj    = load_penjualan_for_po($id);
    render_header('Detail PO');
    ?>
    <div class="page-head"><h1>Detail Pemesanan</h1>
      <a class="btn btn-secondary" href="<?= e(url(PO_PATH)) ?>">&larr; Kembali</a></div>
    <?php render_po_detail($po, $items, $pj, true); ?>
    <?php
    $bayarRows = [];
    if ($pj) {
        $stb = $pdo->prepare('SELECT id_pembayaran, jumlah_bayar, status, tanggal_bayar, catatan_verifikasi FROM pembayaran WHERE id_penjualan = ? ORDER BY id_pembayaran DESC');
        $stb->execute([(int)$pj['id_penjualan']]);
        $bayarRows = $stb->fetchAll();
    }
    $lastPay = $bayarRows ? $bayarRows[0]['status'] : null;
    ?>
    <section class="card" style="margin-top:20px">
      <div class="page-head"><h2 style="margin:0">Status pembayaran</h2><?= bayar_badge($pj['status'] ?? null, $lastPay) ?></div>
      <?php if (!$pj): ?>
        <p class="muted">Belum ada faktur. Faktur dibuat otomatis saat PO disetujui.</p>
      <?php elseif (!$bayarRows): ?>
        <p class="muted">Customer belum mengunggah bukti pembayaran.</p>
      <?php else: ?>
        <div class="table-wrap"><table>
          <thead><tr><th>Dikirim</th><th class="num">Jumlah</th><th>Status</th><th>Catatan admin</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($bayarRows as $b): ?>
            <tr><td><?= e($b['tanggal_bayar']) ?></td><td class="num"><?= e(rupiah($b['jumlah_bayar'])) ?></td>
              <td><?= status_badge($b['status']) ?></td><td><?= e($b['catatan_verifikasi']) ?></td>
              <td class="actions"><?php if ($staff['role'] === ROLE_ADMIN): ?>
                <a class="btn btn-small <?= $b['status'] === 'menunggu_verifikasi' ? '' : 'btn-secondary' ?>" href="<?= e(url('admin/pembayaran.php?id=' . (int)$b['id_pembayaran'])) ?>"><?= $b['status'] === 'menunggu_verifikasi' ? 'Periksa' : 'Detail' ?></a>
              <?php endif; ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <?php if ($staff['role'] !== ROLE_ADMIN && $lastPay === 'menunggu_verifikasi'): ?>
          <p class="muted" style="margin-top:10px">Bukti pembayaran menunggu verifikasi administrator.</p>
        <?php endif; ?>
      <?php endif; ?>
    </section>
    <?php if ($po['status'] === 'menunggu'): ?>
      <div class="toolbar">
        <form method="post" action="<?= e(url(PO_PATH)) ?>" class="inline" data-confirm="Setujui PO ini? Stok akan dikurangi dan faktur dibuat.">
          <?= csrf_field() ?><input type="hidden" name="do" value="setujui"><input type="hidden" name="id" value="<?= (int)$po['id_pemesanan'] ?>">
          <button type="submit" class="btn">Setujui</button></form>
        <form method="post" action="<?= e(url(PO_PATH)) ?>" class="inline" data-confirm="Tolak PO ini?">
          <?= csrf_field() ?><input type="hidden" name="do" value="tolak"><input type="hidden" name="id" value="<?= (int)$po['id_pemesanan'] ?>">
          <button type="submit" class="btn btn-danger">Tolak</button></form>
      </div>
    <?php endif; ?>
    <?php
    render_footer();
    exit;
}

/* ---------- GET: daftar ---------- */
$q       = trim((string)($_GET['q'] ?? ''));
$fStatus = (string)($_GET['status'] ?? '');
if (!in_array($fStatus, PO_STATUSES, true)) {
    $fStatus = '';
}
$fBayar = (string)($_GET['bayar'] ?? '');
if (!array_key_exists($fBayar, BAYAR_FILTERS)) {
    $fBayar = '';
}
$where  = [];
$params = [];
if ($fBayar === 'belum') {
    $where[] = "pj.status = 'belum_bayar' AND COALESCE(" . LAST_PAY_SQL . ", '') <> 'menunggu_verifikasi'";
} elseif ($fBayar === 'verifikasi') {
    $where[] = "pj.status = 'belum_bayar' AND " . LAST_PAY_SQL . " = 'menunggu_verifikasi'";
} elseif ($fBayar === 'lunas') {
    $where[] = "pj.status = 'dibayar'";
}
if ($q !== '') {
    $like    = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
    $where[] = '(p.no_pemesanan LIKE ? OR u.nama LIKE ?)';
    array_push($params, $like, $like);
}
if ($fStatus !== '') {
    $where[]  = 'p.status = ?';
    $params[] = $fStatus;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare('SELECT COUNT(*) FROM pemesanan p JOIN users u ON u.id_user = p.id_customer LEFT JOIN penjualan pj ON pj.id_pemesanan = p.id_pemesanan ' . $whereSql);
$st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());

$st = $pdo->prepare('SELECT p.id_pemesanan, p.no_pemesanan, p.tanggal, p.status, p.total, u.nama,
                            pj.status AS status_faktur, ' . LAST_PAY_SQL . ' AS bayar_terakhir
                       FROM pemesanan p JOIN users u ON u.id_user = p.id_customer
                       LEFT JOIN penjualan pj ON pj.id_pemesanan = p.id_pemesanan ' . $whereSql
                    . ' ORDER BY (p.status = \'menunggu\') DESC, p.id_pemesanan DESC LIMIT 10 OFFSET ' . (int)$offset);
$st->execute($params);
$rows = $st->fetchAll();

render_header('Pemesanan (PO)');
?>
<div class="page-head"><h1>Pemesanan (PO)</h1></div>
<form method="get" class="toolbar" action="<?= e(url(PO_PATH)) ?>">
  <input type="text" name="q" placeholder="Cari no. PO / customer" value="<?= e($q) ?>" maxlength="100">
  <select name="status"><option value="">Semua status</option>
    <?php foreach (PO_STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select>
  <select name="bayar"><option value="">Semua pembayaran</option>
    <?php foreach (BAYAR_FILTERS as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $fBayar === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Cari</button>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>No. PO</th><th>Tanggal</th><th>Customer</th><th>Status PO</th><th>Pembayaran</th><th class="num">Total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['no_pemesanan']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['nama']) ?></td>
      <td><?= status_badge($r['status']) ?></td><td><?= bayar_badge($r['status_faktur'], $r['bayar_terakhir']) ?></td><td class="num"><?= e(rupiah($r['total'])) ?></td>
      <td class="actions"><a class="btn btn-small btn-secondary" href="<?= e(url(PO_PATH . '?id=' . (int)$r['id_pemesanan'])) ?>">Detail</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">Belum ada pemesanan.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, ['q' => $q, 'status' => $fStatus, 'bayar' => $fBayar]); ?>
<?php render_footer();