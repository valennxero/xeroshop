// Konfirmasi sebelum submit form yang punya atribut data-confirm.
// Dipisah ke file sendiri karena CSP melarang inline script.
document.addEventListener('submit', function (ev) {
  var msg = ev.target && ev.target.getAttribute && ev.target.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) {
    ev.preventDefault();
  }
});
 