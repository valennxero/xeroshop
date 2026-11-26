<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$user = require_role(ROLE_CUSTOMER);
$pdo  = db();
const KRJ_PATH = 'customer/keranjang.php';

if (is_post()) {
    $do   = post_str('do');
    $cart = cart_get();

    if ($do === 'hapus') {
        $id = int_or_null($_POST['id_barang'] ?? null);
        if ($id !== null) {
            unset($cart[$id]);
            cart_set($cart);
        }
        redirect(KRJ_PATH);
    }

    if ($do === 'update') {
        $stokMap = [];
        foreach (cart_items($cart) as $it) {
            $stokMap[(int)$it['id_barang']] = (int)$it['stok'];
        }
        $posted = $_POST['qty'] ?? [];
        $errors = [];
        if (is_array($posted)) {
            foreach ($posted as $id => $qty) {
                $id  = int_or_null($id);
                $qty = filter_var($qty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => CART_MAX_QTY]]);
                if ($id === null || !isset($cart[$id])) {
                    continue;
                }
                if ($qty === false) {
                    $errors[] = 'Jumlah tidak valid.';
                } elseif ($qty === 0) {
                    unset($cart[$id]);
                } elseif ($qty > ($stokMap[$id] ?? 0)) {
                    $errors[] = 'Jumlah melebihi stok yang tersedia (maks ' . ($stokMap[$id] ?? 0) . ').';
                } else {
                    $cart[$id] = $qty;
                }
            }
        }
        cart_set($cart);
        foreach (array_unique($errors) as $m) {
            flash('error', $m);
        }
        if (!$errors) {
            flash('success', 'Keranjang diperbarui.');
        }
        redirect(KRJ_PATH);
    }

    if ($do === 'checkout') {
        $alamat  = post_str('alamat_kirim');
        $catatan = post_str('catatan');
        $errors  = [];
        if (mb_strlen($alamat) < 10 || mb_strlen($alamat) > 500) {
            $errors[] = 'Alamat kirim harus 10-500 karakter.';
        }
        if (mb_strlen($catatan) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }
        if ($errors) {
            set_old($_POST);
            foreach ($errors as $m) {
                flash('error', $m);
            }
            redirect(KRJ_PATH);
        }
        $res = create_pemesanan($user['id_user'], $cart, $alamat, $catatan);   // harga dihitung ulang di server
        if (!$res['ok']) {
            set_old($_POST);
            flash('error', $res['error']);
            redirect(KRJ_PATH);
        }
        cart_clear();
        clear_old();
        flash('success', 'Pemesanan ' . $res['no'] . ' berhasil dibuat dan menunggu persetujuan.');
        redirect('customer/pesanan.php?id=' . (int)$res['id']);
    }

    abort(404);
}

$items = cart_items(cart_get());
$total = 0;
foreach ($items as $it) {
    $total += $it['subtotal_cents'];
}
$st = $pdo->prepare('SELECT alamat FROM users WHERE id_user = ?');
$st->execute([$user['id_user']]);
$defaultAlamat = (string)$st->fetchColumn();

render_header('Keranjang');
?>
<div class="page-head"><h1>Keranjang</h1>
  <a class="btn btn-secondary" href="<?= e(url('customer/katalog.php')) ?>">&larr; Lanjut belanja</a></div>

<?php if (!$items): ?>
  <p class="empty">Keranjang masih kosong.</p>
<?php else: ?>
<form method="post" action="<?= e(url(KRJ_PATH)) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="do" value="update">
  <div class="table-wrap"><table>
    <thead><tr><th>Barang</th><th class="num">Harga</th><th>Jumlah</th><th class="num">Subtotal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= e($it['nama_barang']) ?>
          <?php if (!(int)$it['is_active'] || (int)$it['stok'] < $it['qty']): ?><br><small class="text-danger">Stok/ketersediaan berubah, mohon sesuaikan jumlah.</small><?php endif; ?></td>
        <td class="num"><?= e(rupiah($it['harga_jual'])) ?></td>
        <td><input type="number" class="qty" name="qty[<?= (int)$it['id_barang'] ?>]" value="<?= (int)$it['qty'] ?>" min="0" max="<?= CART_MAX_QTY ?>" aria-label="Jumlah <?= e($it['nama_barang']) ?>"></td>
        <td class="num"><?= e(rupiah(from_cents($it['subtotal_cents']))) ?></td>
        <td class="actions">
          <button type="submit" form="hapus-<?= (int)$it['id_barang'] ?>" class="btn btn-small btn-danger">Hapus</button>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3" class="num">Total</th><th class="num"><?= e(rupiah(from_cents($total))) ?></th><th></th></tr></tfoot>
  </table></div>
  <button type="submit" class="btn btn-secondary">Perbarui jumlah</button>
</form>
<?php foreach ($items as $it): ?>
  <form method="post" id="hapus-<?= (int)$it['id_barang'] ?>" action="<?= e(url(KRJ_PATH)) ?>" class="hidden-form">
    <?= csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id_barang" value="<?= (int)$it['id_barang'] ?>">
  </form>
<?php endforeach; ?>

<section class="card" style="margin-top:20px">
  <h2 style="margin-top:0">Buat Pemesanan (PO)</h2>
  <p class="muted">Harga dan total dihitung ulang oleh server saat pemesanan dibuat. PO akan menunggu persetujuan pegawai.</p>
  <form method="post" action="<?= e(url(KRJ_PATH)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="checkout">
    <label for="alamat_kirim">Alamat kirim</label>
    <textarea id="alamat_kirim" name="alamat_kirim" maxlength="500" required><?= field('alamat_kirim', ['alamat_kirim' => $defaultAlamat]) ?></textarea>
    <label for="catatan">Catatan (opsional)</label>
    <input type="text" id="catatan" name="catatan" maxlength="255" value="<?= field('catatan') ?>">
    <button type="submit" class="btn">Buat PO</button>
  </form>
</section>
<?php endif; ?>
<?php clear_old(); render_footer();