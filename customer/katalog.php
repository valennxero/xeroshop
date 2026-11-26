<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$user = require_role(ROLE_CUSTOMER);
$pdo  = db();
const KTL_PATH = 'customer/katalog.php';

/* ---------- POST: tambah ke keranjang ---------- */
if (is_post()) {
    if (post_str('do') !== 'tambah') {
        abort(404);
    }
    $bq = array_filter([
        'q'        => mb_substr(post_str('q'), 0, 100),
        'kategori' => int_or_null(post_str('kategori')),
        'page'     => int_or_null(post_str('page')),
    ], static function ($v) { return $v !== null && $v !== ''; });
    $back = KTL_PATH . ($bq ? '?' . http_build_query($bq) : '');

    $idB = int_or_null($_POST['id_barang'] ?? null);
    $qty = filter_var(post_str('qty'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => CART_MAX_QTY]]);
    if ($idB === null || $qty === false) {
        flash('error', 'Jumlah harus bilangan bulat antara 1 dan ' . CART_MAX_QTY . '.');
        redirect($back);
    }

    $st = $pdo->prepare('SELECT id_barang, nama_barang, stok FROM barang WHERE id_barang = ? AND is_active = 1');
    $st->execute([$idB]);
    $b = $st->fetch();
    if (!$b || (int)$b['stok'] < 1) {
        flash('error', 'Barang tidak tersedia.');
        redirect($back);
    }

    $cart   = cart_get();
    $newQty = ($cart[$idB] ?? 0) + $qty;
    if ($newQty > (int)$b['stok']) {
        flash('error', 'Stok "' . $b['nama_barang'] . '" tidak cukup (tersedia ' . (int)$b['stok'] . ', di keranjang ' . ($cart[$idB] ?? 0) . ').');
        redirect($back);
    }
    $cart[$idB] = $newQty;
    cart_set($cart);
    flash('success', '"' . $b['nama_barang'] . '" ditambahkan ke keranjang.');
    redirect($back);
}

/* ---------- GET: daftar ---------- */
$kategori = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
$q     = trim((string)($_GET['q'] ?? ''));
$fKat  = int_or_null($_GET['kategori'] ?? null);
$where = ['b.is_active = 1', 'b.stok > 0'];
$params = [];
if ($q !== '') {
    $like    = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
    $where[] = '(b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
    array_push($params, $like, $like);
}
if ($fKat !== null) {
    $where[]  = 'b.id_kategori = ?';
    $params[] = $fKat;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$st = $pdo->prepare('SELECT COUNT(*) FROM barang b ' . $whereSql);
$st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 12, page_param());

$st = $pdo->prepare('SELECT b.id_barang, b.nama_barang, b.deskripsi, b.harga_jual, b.stok, b.gambar, k.nama_kategori
                       FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori ' . $whereSql
                    . ' ORDER BY b.nama_barang LIMIT 12 OFFSET ' . (int)$offset);
$st->execute($params);
$rows = $st->fetchAll();

render_header('Katalog');
?>
<div class="page-head"><h1>Katalog Barang</h1>
  <a class="btn btn-secondary" href="<?= e(url('customer/keranjang.php')) ?>">Lihat keranjang</a></div>
<form method="get" class="toolbar" action="<?= e(url(KTL_PATH)) ?>">
  <input type="text" name="q" placeholder="Cari barang" value="<?= e($q) ?>" maxlength="100">
  <select name="kategori"><option value="">Semua kategori</option>
    <?php foreach ($kategori as $k): ?>
      <option value="<?= (int)$k['id_kategori'] ?>" <?= $fKat === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Cari</button>
</form>

<?php if (!$rows): ?>
  <p class="empty">Tidak ada barang yang cocok.</p>
<?php else: ?>
<div class="product-grid">
  <?php foreach ($rows as $b): ?>
  <article class="product">
    <?php if ($b['gambar']): ?>
      <img src="<?= e(upload_url('barang', $b['gambar'])) ?>" alt="<?= e($b['nama_barang']) ?>">
    <?php else: ?>
      <div class="noimg">Tanpa gambar</div>
    <?php endif; ?>
    <div class="product-body">
      <span class="muted"><?= e($b['nama_kategori']) ?></span>
      <h3><?= e($b['nama_barang']) ?></h3>
      <div class="price"><?= e(rupiah($b['harga_jual'])) ?></div>
      <small class="muted">Stok: <?= (int)$b['stok'] ?></small>
      <form method="post" action="<?= e(url(KTL_PATH)) ?>" class="add-form">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="tambah">
        <input type="hidden" name="id_barang" value="<?= (int)$b['id_barang'] ?>">
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <input type="hidden" name="kategori" value="<?= $fKat !== null ? (int)$fKat : '' ?>">
        <input type="hidden" name="page" value="<?= (int)$page ?>">
        <input type="number" name="qty" value="1" min="1" max="<?= min((int)$b['stok'], CART_MAX_QTY) ?>" required aria-label="Jumlah">
        <button type="submit" class="btn btn-small">+ Keranjang</button>
      </form>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php render_pager($page, $pages, ['q' => $q, 'kategori' => $fKat ?? '']); ?>
<?php render_footer();