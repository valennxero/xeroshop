// Konfirmasi sebelum submit form yang punya atribut data-confirm.
// Dipisah ke file sendiri karena CSP melarang inline script.
document.addEventListener('submit', function (ev) {
  var msg = ev.target && ev.target.getAttribute && ev.target.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) {
    ev.preventDefault();
  }
});

// Tambah / hapus baris pada tabel dinamis (mis. form pembelian).
document.addEventListener('click', function (ev) {
  var t = ev.target;
  var add = t.closest ? t.closest('[data-add-row]') : null;
  if (add) {
    var body = document.querySelector(add.getAttribute('data-add-row'));
    var max = parseInt(add.getAttribute('data-max') || '20', 10);
    if (body && body.rows.length < max) {
      var clone = body.rows[body.rows.length - 1].cloneNode(true);
      Array.prototype.forEach.call(clone.querySelectorAll('input'), function (i) { i.value = ''; });
      Array.prototype.forEach.call(clone.querySelectorAll('select'), function (s) { s.selectedIndex = 0; });
      body.appendChild(clone);
    }
    return;
  }
  var rm = t.closest ? t.closest('[data-remove-row]') : null;
  if (rm) {
    var tr = rm.closest('tr');
    if (tr && tr.parentNode.rows.length > 1) {
      tr.parentNode.removeChild(tr);
    }
  }
});