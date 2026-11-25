# XeroShop - fondasi (PHP native + PDO)

## Setup (XAMPP, Windows)
1. Salin folder `xeroshop` ke `C:\xampp\htdocs\xeroshop`
2. Start Apache + MySQL di XAMPP
3. phpMyAdmin > Import > pilih `aas_shop.sql`
4. Letakkan logo toko di `assets/logobrand.jpg` (ditampilkan di navbar, login, register)
5. Buka http://localhost/xeroshop/  -> diarahkan ke halaman login
   Akun uji: admin@toko.test / Admin#2026, pegawai@toko.test / Pegawai#2026, customer@toko.test / Customer#2026
6. (Disarankan) buat user DB dengan hak minimal, lalu ganti DB_USER/DB_PASS di `config/config.php`:

```sql
CREATE USER 'aas_app'@'localhost' IDENTIFIED BY 'GantiPasswordKuat!123';
GRANT SELECT, INSERT, UPDATE, DELETE ON aas_shop.* TO 'aas_app'@'localhost';
FLUSH PRIVILEGES;
```

## Pola pakai di setiap halaman
```php
<?php
require_once __DIR__ . '/../includes/bootstrap.php';   // path menyesuaikan folder
$user = require_role(ROLE_ADMIN);                       // atau ROLE_ADMIN, ROLE_PEGAWAI
```
Form POST: tambahkan `<?= csrf_field() ?>`.  Output: `<?= e($nilai) ?>`.  Query: selalu `prepare()` + `execute([...])`.
