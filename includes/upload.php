<?php
declare(strict_types=1);

/**
 * Upload gambar aman (A05/A02/A08).
 * - Tipe ditentukan dari ISI file (finfo + getimagesize), bukan dari nama/ekstensi/Content-Type client
 * - Ekstensi dipilih server, nama file acak
 * - Gambar di-encode ulang via GD (membuang payload tersembunyi/EXIF)
 * - Folder tujuan di-whitelist
 *
 * @param array  $file    entri dari $_FILES['nama_field']
 * @param string $subdir  'barang' | 'profil' | 'bukti'
 * @return string|null    nama file tersimpan, atau null jika tidak ada file diunggah
 * @throws RuntimeException pesan aman untuk ditampilkan ke pengguna
 */
function save_image_upload(array $file, string $subdir): ?string
{
    static $allowedDirs = ['barang', 'profil', 'bukti'];
    static $mimeToExt   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!in_array($subdir, $allowedDirs, true)) {
        throw new RuntimeException('Tujuan upload tidak valid.');
    }

    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE
            ? 'Ukuran file terlalu besar.' : 'Upload gagal, coba lagi.');
    }

    $tmp = (string)($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp)) {
        throw new RuntimeException('File upload tidak valid.');
    }
    if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES || filesize($tmp) > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('Ukuran file maksimal ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!isset($mimeToExt[$mime])) {
        throw new RuntimeException('Hanya file JPG, PNG, atau WEBP yang diizinkan.');
    }

    $info = @getimagesize($tmp);
    if ($info === false || $info['mime'] !== $mime) {
        throw new RuntimeException('File bukan gambar yang valid.');
    }
    if ($info[0] * $info[1] > UPLOAD_MAX_PIXELS) {
        throw new RuntimeException('Dimensi gambar terlalu besar.');
    }

    $dir = UPLOAD_DIR . '/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $mimeToExt[$mime];
    $dest = $dir . '/' . $name;

    if (function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring((string)file_get_contents($tmp));
        if ($img === false) {
            throw new RuntimeException('File bukan gambar yang valid.');
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($img, $dest, 85),
            'image/png'  => imagepng($img, $dest, 6),
            'image/webp' => imagewebp($img, $dest, 85),
        };
        if (!$ok) {
            throw new RuntimeException('Gagal menyimpan gambar.');
        }
    } elseif (!move_uploaded_file($tmp, $dest)) {
        throw new RuntimeException('Gagal menyimpan gambar.');
    }

    @chmod($dest, 0644);
    return $name;
}

function upload_url(string $subdir, ?string $name): string
{
    if ($name === null || $name === '') {
        return url('assets/no-image.png');
    }
    return url('uploads/' . rawurlencode($subdir) . '/' . rawurlencode(basename($name)));
}

function delete_upload(string $subdir, ?string $name): void
{
    if ($name === null || $name === '' || !in_array($subdir, ['barang', 'profil', 'bukti'], true)) {
        return;
    }
    $path = UPLOAD_DIR . '/' . $subdir . '/' . basename($name);   // basename: cegah path traversal
    if (is_file($path)) {
        @unlink($path);
    }
}
