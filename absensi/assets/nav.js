// Label menu bawah yang kepanjangan bergeser pelan (kiri-kanan); label yang muat tetap diam.
(function () {
  function atur() {
    document.querySelectorAll('.nav a span').forEach(function (s) {
      var i = s.querySelector('i');
      if (!i) {
        i = document.createElement('i');
        i.textContent = s.textContent;
        s.textContent = '';
        s.appendChild(i);
      }
      var lebih = i.offsetWidth - s.clientWidth;
      if (lebih > 1) {
        s.classList.add('marq');
        s.style.setProperty('--geser', '-' + Math.ceil(lebih) + 'px');
        s.style.setProperty('--dur', Math.max(3, lebih / 14 + 2).toFixed(1) + 's');
      } else {
        s.classList.remove('marq');
        s.style.removeProperty('--geser');
      }
    });
  }
  var t;
  window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(atur, 150); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(atur);
  atur();
})();
