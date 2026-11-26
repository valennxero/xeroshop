<?php
declare(strict_types=1);
/**
 * Logika transaksi (keranjang, PO, persetujuan). Dipakai halaman customer/ dan staff/.
 * Semua harga/total dihitung di SERVER dari database, tidak pernah dari input form (A06).
 */

const CART_MAX_QTY = 999;

/* ---------- Uang (hitung dalam sen supaya tidak ada selisih pembulatan) ---------- */
function to_cents($v): int
{
    return (int)round((float)$v * 100);
}

function from_cents(int $c): string
{
    return number_format($c / 100, 2, '.', '');
}

/* ---------- Keranjang (disimpan di session: id_barang => qty) ---------- */
function cart_get(): array
{
    $raw = $_SESSION['cart'] ?? [];
    $out = [];
    if (!is_array($raw)) {
        return $out;
    }
    foreach ($raw as $id => $qty) {
        $id  = (int)$id;
        $qty = (int)$qty;
        if ($id > 0 && $qty >= 1 && $qty <= CART_MAX_QTY) {
            $out[$id] = $qty;
        }
    }
    return $out;
}

function cart_set(array $cart): void
{
    $_SESSION['cart'] = $cart;
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/** Baris keranjang lengkap dengan data terkini dari DB. */
function cart_items(array $cart): array
{
    if (!$cart) {
        return [];
    }
    $ids = array_keys($cart);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = db()->prepare('SELECT id_barang, kode_barang, nama_barang, harga_jual, stok, gambar, is_active
                            FROM barang WHERE id_barang IN (' . $in . ') ORDER BY nama_barang');
    $st->execute($ids);
    $rows = [];
    foreach ($st->fetchAll() as $r) {
        $r['qty']            = $cart[(int)$r['id_barang']];
        $r['subtotal_cents'] = to_cents($r['harga_jual']) * $r['qty'];
        $rows[] = $r;
    }
    return $rows;
}

/* ---------- Tampilan status ---------- */
function status_badge(string $status): string
{
    $cls = match ($status) {
        'disetujui', 'dibayar', 'selesai', 'diterima' => 'badge-on',
        'ditolak', 'dibatalkan', 'batal'              => 'badge-off',
        default                                        => '',
    };
    return '<span class="badge ' . $cls . '">' . e(str_replace('_', ' ', $status)) . '</span>';
}

/* ---------- Pemesanan (PO) ---------- */
/** @return array{ok:bool, error:?string, id:?int, no:?string} */
function create_pemesanan(int $idCustomer, array $cart, string $alamat, string $catatan): array
{
    $fail = static function (string $m): array {
        return ['ok' => false, 'error' => $m, 'id' => null, 'no' => null];
    };
    if (!$cart) {
        return $fail('Keranjang masih kosong.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $ids = array_keys($cart);
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st  = $pdo->prepare('SELECT id_barang, nama_barang, harga_jual, stok, is_active FROM barang WHERE id_barang IN (' . $in . ')');
        $st->execute($ids);
        $barang = [];
        foreach ($st->fetchAll() as $b) {
            $barang[(int)$b['id_barang']] = $b;
        }

        $lines = [];
        $total = 0;
        foreach ($cart as $idB => $qty) {
            $b = $barang[$idB] ?? null;
            if ($b === null || (int)$b['is_active'] !== 1) {
                $pdo->rollBack();
                return $fail('Ada barang di keranjang yang sudah tidak tersedia. Mohon periksa keranjang.');
            }
            if ($qty > (int)$b['stok']) {
                $pdo->rollBack();
                return $fail('Stok "' . $b['nama_barang'] . '" tidak mencukupi (tersedia ' . (int)$b['stok'] . ').');
            }
            $price = to_cents($b['harga_jual']);
            $sub   = $price * $qty;
            $total += $sub;
            $lines[] = [$idB, $qty, $price, $sub];
        }

        $no = generate_number('PO');
        $pdo->prepare('INSERT INTO pemesanan (no_pemesanan, id_customer, status, alamat_kirim, catatan, total) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$no, $idCustomer, 'menunggu', $alamat, $catatan !== '' ? $catatan : null, from_cents($total)]);
        $idPo = (int)$pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO detail_pemesanan (id_pemesanan, id_barang, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)');
        foreach ($lines as [$idB, $qty, $price, $sub]) {
            $ins->execute([$idPo, $idB, $qty, from_cents($price), from_cents($sub)]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    audit('CREATE_PO', $no . ' total=' . from_cents($total), $idCustomer);
    return ['ok' => true, 'error' => null, 'id' => $idPo, 'no' => $no];
}

/**
 * Setujui PO: kunci baris, cek stok, kurangi stok, buat penjualan (faktur) - semua atomik.
 * @return array{ok:bool, error:?string}
 */
function approve_pemesanan(int $idPo, int $idPegawai): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id_pemesanan, id_customer, status, total, no_pemesanan FROM pemesanan WHERE id_pemesanan = ? FOR UPDATE');
        $st->execute([$idPo]);
        $po = $st->fetch();
        if (!$po) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Pemesanan tidak ditemukan.'];
        }
        if ($po['status'] !== 'menunggu') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Pemesanan ini sudah diproses.'];
        }

        $st = $pdo->prepare('SELECT id_barang, jumlah, harga_satuan, subtotal FROM detail_pemesanan WHERE id_pemesanan = ? ORDER BY id_barang');
        $st->execute([$idPo]);
        $details = $st->fetchAll();
        if (!$details) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Pemesanan tidak memiliki item.'];
        }

        // Kunci stok dengan urutan id yang konsisten (hindari deadlock)
        $ids = array_map(static function ($d) { return (int)$d['id_barang']; }, $details);
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st  = $pdo->prepare('SELECT id_barang, nama_barang, stok FROM barang WHERE id_barang IN (' . $in . ') ORDER BY id_barang FOR UPDATE');
        $st->execute($ids);
        $stok = [];
        foreach ($st->fetchAll() as $b) {
            $stok[(int)$b['id_barang']] = $b;
        }
        foreach ($details as $d) {
            $b = $stok[(int)$d['id_barang']] ?? null;
            if ($b === null || (int)$b['stok'] < (int)$d['jumlah']) {
                $pdo->rollBack();
                $nama = $b['nama_barang'] ?? ('#' . $d['id_barang']);
                return ['ok' => false, 'error' => 'Stok "' . $nama . '" tidak mencukupi untuk menyetujui PO ini.'];
            }
        }

        $upd = $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?');
        foreach ($details as $d) {
            $upd->execute([(int)$d['jumlah'], (int)$d['id_barang']]);
        }

        $faktur = generate_number('INV');
        $pdo->prepare('INSERT INTO penjualan (no_faktur, id_pemesanan, id_customer, id_pegawai, status, total) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$faktur, $idPo, (int)$po['id_customer'], $idPegawai, 'belum_bayar', $po['total']]);
        $idPj = (int)$pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO detail_penjualan (id_penjualan, id_barang, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)');
        foreach ($details as $d) {
            $ins->execute([$idPj, (int)$d['id_barang'], (int)$d['jumlah'], $d['harga_satuan'], $d['subtotal']]);
        }

        $pdo->prepare("UPDATE pemesanan SET status = 'disetujui' WHERE id_pemesanan = ?")->execute([$idPo]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    audit('APPROVE_PO', $po['no_pemesanan'] . ' -> ' . $faktur, $idPegawai);
    return ['ok' => true, 'error' => null];
}

/** Ubah status PO dari 'menunggu' saja (tolak oleh staff / batal oleh pemilik). */
function close_pemesanan(int $idPo, string $newStatus, ?int $onlyCustomerId = null): bool
{
    if (!in_array($newStatus, ['ditolak', 'dibatalkan'], true)) {
        throw new InvalidArgumentException('status tidak valid');
    }
    $sql    = "UPDATE pemesanan SET status = ? WHERE id_pemesanan = ? AND status = 'menunggu'";
    $params = [$newStatus, $idPo];
    if ($onlyCustomerId !== null) {
        $sql .= ' AND id_customer = ?';
        $params[] = $onlyCustomerId;
    }
    $st = db()->prepare($sql);
    $st->execute($params);
    $ok = $st->rowCount() === 1;
    if ($ok) {
        audit(strtoupper($newStatus) . '_PO', 'id=' . $idPo);
    }
    return $ok;
}

/* ---------- Ambil data ---------- */
function load_po(int $id): ?array
{
    $st = db()->prepare('SELECT p.*, u.nama AS nama_customer, u.email AS email_customer
                           FROM pemesanan p JOIN users u ON u.id_user = p.id_customer WHERE p.id_pemesanan = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function load_po_items(int $id): array
{
    $st = db()->prepare('SELECT d.jumlah, d.harga_satuan, d.subtotal, b.kode_barang, b.nama_barang
                           FROM detail_pemesanan d JOIN barang b ON b.id_barang = d.id_barang
                          WHERE d.id_pemesanan = ? ORDER BY b.nama_barang');
    $st->execute([$id]);
    return $st->fetchAll();
}

function load_penjualan_for_po(int $idPo): ?array
{
    $st = db()->prepare('SELECT id_penjualan, no_faktur, status, total FROM penjualan WHERE id_pemesanan = ?');
    $st->execute([$idPo]);
    $r = $st->fetch();
    return $r ?: null;
}

/** Tampilan rincian PO (dipakai customer dan staff). */
function render_po_detail(array $po, array $items, ?array $pj, bool $staff): void
{
    ?>
    <section class="card">
      <div class="page-head"><h2 style="margin:0"><?= e($po['no_pemesanan']) ?></h2><?= status_badge($po['status']) ?></div>
      <p class="muted">Tanggal: <?= e($po['tanggal']) ?>
        <?php if ($staff): ?> &middot; Customer: <b><?= e($po['nama_customer']) ?></b> (<?= e($po['email_customer']) ?>)<?php endif; ?></p>
      <p><b>Alamat kirim:</b><br><?= nl2br(e($po['alamat_kirim'])) ?></p>
      <?php if (!empty($po['catatan'])): ?><p><b>Catatan:</b> <?= e($po['catatan']) ?></p><?php endif; ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Kode</th><th>Barang</th><th class="num">Harga</th><th class="num">Jumlah</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?>
          <tr><td><?= e($i['kode_barang']) ?></td><td><?= e($i['nama_barang']) ?></td>
            <td class="num"><?= e(rupiah($i['harga_satuan'])) ?></td><td class="num"><?= (int)$i['jumlah'] ?></td>
            <td class="num"><?= e(rupiah($i['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4" class="num">Total</th><th class="num"><?= e(rupiah($po['total'])) ?></th></tr></tfoot>
      </table></div>
      <?php if ($pj): ?>
        <p style="margin-top:16px"><b>Faktur:</b> <?= e($pj['no_faktur']) ?> <?= status_badge($pj['status']) ?>
          <?php if (!$staff && $pj['status'] === 'belum_bayar'): ?>
            <a class="btn btn-small" href="<?= e(url('customer/pembayaran.php?id=' . (int)$pj['id_penjualan'])) ?>">Bayar sekarang</a>
          <?php endif; ?></p>
      <?php endif; ?>
    </section>
    <?php
}


/* ================= PEMBAYARAN ================= */

/**
 * Customer mengirim bukti bayar. Jumlah SELALU = total faktur dari DB (bukan input user).
 * Pemilik faktur dicek di query (id_customer) => customer lain tidak bisa membayar/mengunggah.
 * @return array{ok:bool, error:?string}
 */
function submit_bukti_bayar(int $idPenjualan, int $idCustomer, string $buktiFile): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id_penjualan, status, total, no_faktur FROM penjualan WHERE id_penjualan = ? AND id_customer = ? FOR UPDATE');
        $st->execute([$idPenjualan, $idCustomer]);
        $pj = $st->fetch();
        if (!$pj) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Tagihan tidak ditemukan.'];
        }
        if ($pj['status'] !== 'belum_bayar') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Tagihan ini sudah dibayar atau dibatalkan.'];
        }
        $st = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE id_penjualan = ? AND status = 'menunggu_verifikasi'");
        $st->execute([$idPenjualan]);
        if ((int)$st->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Bukti bayar sebelumnya masih menunggu verifikasi admin.'];
        }
        $pdo->prepare("INSERT INTO pembayaran (id_penjualan, metode, jumlah_bayar, bukti_bayar, status) VALUES (?, 'transfer', ?, ?, 'menunggu_verifikasi')")
            ->execute([$idPenjualan, $pj['total'], $buktiFile]);
        $idBayar = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    audit('UPLOAD_BUKTI', $pj['no_faktur'] . ' bayar_id=' . $idBayar, $idCustomer);
    return ['ok' => true, 'error' => null];
}

/**
 * Admin memverifikasi pembayaran.
 * Terima  => pembayaran 'diterima' (dana masuk), penjualan 'dibayar', pemesanan 'selesai'.
 * Tolak   => pembayaran 'ditolak' + alasan; faktur tetap 'belum_bayar' agar customer bisa unggah ulang.
 * @return array{ok:bool, error:?string}
 */
function verify_pembayaran(int $idBayar, int $idAdmin, bool $terima, string $catatan): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // urutan kunci konsisten: penjualan -> pembayaran (sama dengan submit_bukti_bayar)
        $st = $pdo->prepare('SELECT id_penjualan FROM pembayaran WHERE id_pembayaran = ?');
        $st->execute([$idBayar]);
        $idPj = $st->fetchColumn();
        if ($idPj === false) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Pembayaran tidak ditemukan.'];
        }

        $st = $pdo->prepare('SELECT id_penjualan, id_pemesanan, status, total, no_faktur FROM penjualan WHERE id_penjualan = ? FOR UPDATE');
        $st->execute([(int)$idPj]);
        $pj = $st->fetch();

        $st = $pdo->prepare('SELECT id_pembayaran, status, jumlah_bayar FROM pembayaran WHERE id_pembayaran = ? FOR UPDATE');
        $st->execute([$idBayar]);
        $by = $st->fetch();

        if (!$pj || !$by) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Data pembayaran tidak lengkap.'];
        }
        if ($by['status'] !== 'menunggu_verifikasi') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Pembayaran ini sudah diverifikasi.'];
        }
        if ($pj['status'] !== 'belum_bayar') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Faktur tidak dalam status belum bayar.'];
        }

        if ($terima) {
            if (to_cents($by['jumlah_bayar']) !== to_cents($pj['total'])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Jumlah pembayaran tidak sama dengan total faktur.'];
            }
            $pdo->prepare("UPDATE pembayaran SET status = 'diterima', id_verifikator = ?, tanggal_verifikasi = NOW(), catatan_verifikasi = ? WHERE id_pembayaran = ?")
                ->execute([$idAdmin, $catatan !== '' ? $catatan : null, $idBayar]);
            $pdo->prepare("UPDATE penjualan SET status = 'dibayar' WHERE id_penjualan = ?")->execute([(int)$pj['id_penjualan']]);
            if ($pj['id_pemesanan'] !== null) {
                $pdo->prepare("UPDATE pemesanan SET status = 'selesai' WHERE id_pemesanan = ? AND status = 'disetujui'")
                    ->execute([(int)$pj['id_pemesanan']]);
            }
        } else {
            $pdo->prepare("UPDATE pembayaran SET status = 'ditolak', id_verifikator = ?, tanggal_verifikasi = NOW(), catatan_verifikasi = ? WHERE id_pembayaran = ?")
                ->execute([$idAdmin, $catatan, $idBayar]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    audit($terima ? 'PAYMENT_ACCEPTED' : 'PAYMENT_REJECTED', $pj['no_faktur'] . ' bayar_id=' . $idBayar, $idAdmin);
    return ['ok' => true, 'error' => null];
}