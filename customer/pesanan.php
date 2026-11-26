<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$user = require_role(ROLE_CUSTOMER);
$pdo  = db();
const PSN_PATH = 'customer/pesanan.php';

/* ---------- POST: batalkan PO milik sendiri ---------- */
if (is_post()) {
    if (post_str('do') !== 'batal') {
        abort(404);
    }
    $id = int_or_null($_POST['id'] ?? null);
    if ($id === null) {
        abort(404);
    }
    // Kondisi id_customer di query = pemilik saja yang bisa membatalkan (cegah IDOR)
    if (close_pemesanan($id, 'dibatalkan', $user['id_user'])) {
        flash('success', 'Pemesanan dibatalkan.');
        redirect(PSN_PATH . '?id=' . $id);
    }
    flash('error', 'Pemesanan tidak dapat dibatalkan (sudah diproses atau bukan milik Anda).');
    redirect(PSN_PATH);   // ke daftar sendiri, bukan ke detail milik orang lain
}

/* ---------- GET: detail ---------- */
$id = int_or_null($_GET['id'] ?? null);
if ($id !== null) {
    $po = load_po($id);
    if (!$po) {
        abort(404);
    }
    require_owner_or_staff((int)$po['id_customer']);   // customer lain => 404
    $items = load_po_items($id);
    $pj    = load_penjualan_for_po($id);
    render_header('Detail Pesanan');
    ?>
    <div class="page-head"><h1>Detail Pesanan</h1>
      <a class="btn btn-secondary" href="<?= e(url(PSN_PATH)) ?>">&larr; Kembali</a></div>
    <?php render_po_detail($po, $items, $pj, false); ?>
    <?php if ($po['status'] === 'menunggu'): ?>
      <form method="post" action="<?= e(url(PSN_PATH)) ?>" data-confirm="Batalkan pemesanan ini?">
        <?= csrf_field() ?><input type="hidden" name="do" value="batal"><input type="hidden" name="id" value="<?= (int)$po['id_pemesanan'] ?>">
        <button type="submit" class="btn btn-danger">Batalkan pemesanan</button>
      </form>
    <?php endif; ?>
    <?php
    render_footer();
    exit;
}

/* ---------- GET: daftar milik sendiri ---------- */
$st = $pdo->prepare('SELECT COUNT(*) FROM pemesanan WHERE id_customer = ?');
$st->execute([$user['id_user']]);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());

$st = $pdo->prepare('SELECT id_pemesanan, no_pemesanan, tanggal, status, total FROM pemesanan WHERE id_customer = ?
                      ORDER BY id_pemesanan DESC LIMIT 10 OFFSET ' . (int)$offset);
$st->execute([$user['id_user']]);
$rows = $st->fetchAll();

render_header('Pesanan Saya');
?>
<div class="page-head"><h1>Pesanan Saya</h1>
  <a class="btn" href="<?= e(url('customer/katalog.php')) ?>">Belanja</a></div>
<div class="table-wrap"><table>
  <thead><tr><th>No. PO</th><th>Tanggal</th><th>Status</th><th class="num">Total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['no_pemesanan']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= status_badge($r['status']) ?></td>
      <td class="num"><?= e(rupiah($r['total'])) ?></td>
      <td class="actions"><a class="btn btn-small btn-secondary" href="<?= e(url(PSN_PATH . '?id=' . (int)$r['id_pemesanan'])) ?>">Detail</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada pesanan.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, []); ?>
<?php render_footer();