// Tampilkan / sembunyikan password (checkbox [data-show-pw]), isi otomatis akun contoh, tombol salin.
(function () {
  var box = document.querySelector('[data-show-pw]');
  var field = document.getElementById('password');
  var dots = '••••••••';

  function render() {
    var on = box && box.checked;
    if (field && box && box.closest('form')) field.type = on ? 'text' : 'password';
    document.querySelectorAll('.pw-mask').forEach(function (el) {
      el.textContent = on ? el.getAttribute('data-pw') : dots;
    });
  }
  if (box) box.addEventListener('change', render);

  // Login: ketuk akun contoh untuk mengisi form.
  document.querySelectorAll('.demo-row').forEach(function (b) {
    b.addEventListener('click', function () {
      var u = document.getElementById('username');
      if (u) u.value = b.getAttribute('data-user');
      if (field) { field.value = b.getAttribute('data-pass'); field.focus(); }
    });
  });

  // Salin ke papan klip.
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy'), old = b.textContent;
      function done() { b.textContent = 'Tersalin'; setTimeout(function () { b.textContent = old; }, 1200); }
      if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done); return; }
      var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select();
      try { document.execCommand('copy'); done(); } catch (e) {} document.body.removeChild(t);
    });
  });

  // Checkbox lain di halaman (ganti password) menampilkan semua kolom password di form-nya.
  document.querySelectorAll('[data-show-pw-form]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      cb.closest('form').querySelectorAll('input[data-pw-input]').forEach(function (i) { i.type = cb.checked ? 'text' : 'password'; });
    });
  });
  render();
})();
