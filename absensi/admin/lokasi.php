<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    // Terima desimal berkoma (-7,5561) maupun titik.
    $num = fn($v) => str_replace(',', '.', trim((string)$v));
    $lat = $num($_POST['lat'] ?? ''); $lng = $num($_POST['lng'] ?? ''); $rad = trim((string)($_POST['radius_m'] ?? '')); $aku = trim((string)($_POST['akurasi_maks_m'] ?? ''));
    $ips = array_values(array_filter(array_map('trim', preg_split('/[,\s]+/', (string)($_POST['ip_kantor'] ?? '')))));
    if (!is_numeric($lat) || (float)$lat < -90 || (float)$lat > 90) {
        flash('bad', 'Latitude harus angka antara -90 dan 90.');
    } elseif (!is_numeric($lng) || (float)$lng < -180 || (float)$lng > 180) {
        flash('bad', 'Longitude harus angka antara -180 dan 180.');
    } elseif (!ctype_digit($rad) || (int)$rad < 20 || (int)$rad > 5000) {
        flash('bad', 'Radius harus bilangan bulat 20 sampai 5000 meter.');
    } elseif (!ctype_digit($aku) || (int)$aku < 10 || (int)$aku > 2000) {
        flash('bad', 'Batas akurasi GPS harus bilangan bulat 10 sampai 2000 meter.');
    } elseif (array_filter($ips, fn($ip) => !filter_var($ip, FILTER_VALIDATE_IP))) {
        flash('bad', 'Ada alamat IP yang tidak valid. Pisahkan beberapa IP dengan koma.');
    } else {
        simpan_kantor(round((float)$lat, 7), round((float)$lng, 7), (int)$rad, (int)$aku, implode(',', $ips));
        flash('ok', 'Lokasi kantor disimpan. Berlaku untuk absen berikutnya.');
    }
    redirect('admin/lokasi.php');
}

$k = kantor();
page_start(['title' => 'Lokasi Kantor', 'nav' => 'pengaturan']);
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<section class="section">
  <h2>Titik kantor</h2>
  <p class="lead">Mahasiswa hanya bisa absen jika berada dalam radius dari titik ini. Klik peta, geser pin, tempel koordinat dari Google Maps, atau pakai lokasi Anda saat ini.</p>

  <div id="peta" style="height:340px;border-radius:16px;overflow:hidden;background:#e8ece8" aria-label="Peta lokasi kantor"></div>
  <p id="peta-info" class="lead" style="margin-top:8px;font-size:14px"></p>
  <details id="gm-box" style="margin-top:4px">
    <summary style="cursor:pointer;font-weight:600">Cek di Google Maps</summary>
    <iframe id="gm" title="Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="width:100%;height:300px;border:0;border-radius:16px;margin-top:8px"></iframe>
  </details>
  <p style="margin:6px 0 0"><a id="gm-link" class="btn small ghost" target="_blank" rel="noopener" href="#">Buka di Google Maps</a></p>

  <form method="post" style="margin-top:12px;display:grid;gap:14px">
    <?= csrf_field() ?>
    <div class="field">
      <label for="tempel">Tempel koordinat (opsional)</label>
      <input type="text" id="tempel" placeholder="-7.5561, 110.8316" autocomplete="off">
      <small>Di Google Maps: klik kanan di lokasi kantor, lalu klik angka koordinat untuk menyalinnya.</small>
    </div>
    <div class="grid2">
      <div class="field"><label for="lat">Latitude</label><input type="text" id="lat" name="lat" inputmode="decimal" value="<?= e($k['lat']) ?>" required></div>
      <div class="field"><label for="lng">Longitude</label><input type="text" id="lng" name="lng" inputmode="decimal" value="<?= e($k['lng']) ?>" required></div>
      <div class="field"><label for="radius_m">Radius absen (meter)</label><input type="text" id="radius_m" name="radius_m" inputmode="numeric" value="<?= (int)$k['radius_m'] ?>" required><small>20 sampai 5000 m.</small></div>
      <div class="field"><label for="akurasi_maks_m">Batas akurasi GPS (meter)</label><input type="text" id="akurasi_maks_m" name="akurasi_maks_m" inputmode="numeric" value="<?= (int)$k['akurasi_maks_m'] ?>" required><small>Absen ditolak jika akurasi GPS lebih buruk dari ini. Pakai 50–100 untuk HP; laptop tanpa GPS biasanya butuh 300+ (hanya untuk uji coba).</small></div>
    </div>
    <div class="field">
      <label for="ip_kantor">IP publik Wi-Fi kantor (opsional)</label>
      <input type="text" id="ip_kantor" name="ip_kantor" value="<?= e($k['ip_kantor']) ?>" placeholder="mis. 36.72.10.5" autocomplete="off">
      <small>Mahasiswa yang absen lewat Wi-Fi kantor dengan IP ini lolos pemeriksaan lokasi tanpa GPS (cocok untuk laptop). Pisahkan beberapa IP dengan koma. IP Anda saat ini: <code id="ip-saya"><?= e(ip_klien()) ?></code> <button class="btn small ghost" type="button" id="pakai-ip">Pakai IP ini</button></small>
    </div>
    <div class="row">
      <button class="btn" type="submit">Simpan lokasi</button>
      <button class="btn ghost" type="button" id="pakai-gps"><svg class="i"><use href="#n-pin"/></svg>Pakai lokasi saya sekarang</button>
    </div>
  </form>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var latEl = $('lat'), lngEl = $('lng'), radEl = $('radius_m'), info = $('peta-info');
  var num = function (v) { return parseFloat(String(v).replace(',', '.')); };
  var map, marker, circle;

  function valid() {
    var la = num(latEl.value), ln = num(lngEl.value);
    return isFinite(la) && isFinite(ln) && Math.abs(la) <= 90 && Math.abs(ln) <= 180;
  }
  function refresh(center) {
    gmUpdate();
    if (!map || !valid()) return;
    var p = [num(latEl.value), num(lngEl.value)], r = parseInt(radEl.value, 10);
    marker.setLatLng(p);
    circle.setLatLng(p); circle.setRadius(isFinite(r) && r > 0 ? r : 0);
    if (center) map.setView(p, Math.max(map.getZoom(), 17));
  }
  var gmTimer;
  function gmUpdate() {
    if (!valid()) return;
    var q = num(latEl.value) + ',' + num(lngEl.value);
    $('gm-link').href = 'https://www.google.com/maps?q=' + q;
    clearTimeout(gmTimer);
    gmTimer = setTimeout(function () {
      if ($('gm-box').open) $('gm').src = 'https://maps.google.com/maps?q=' + q + '&z=18&output=embed';
    }, 400);
  }
  $('gm-box').addEventListener('toggle', gmUpdate);
  $('pakai-ip').addEventListener('click', function () {
    var el = $('ip_kantor'), ip = $('ip-saya').textContent.trim();
    if (ip && el.value.split(/[,\s]+/).indexOf(ip) < 0) el.value = el.value.trim() ? el.value.trim() + ', ' + ip : ip;
  });
  function setPos(la, ln, center) {
    latEl.value = la.toFixed(7); lngEl.value = ln.toFixed(7);
    refresh(center);
  }

  if (window.L) {
    map = L.map('peta').setView([num(latEl.value) || -7.5561, num(lngEl.value) || 110.8316], 17);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    marker = L.marker(map.getCenter(), { draggable: true }).addTo(map);
    circle = L.circle(map.getCenter(), { radius: 0, color: '#0b6d18', fillOpacity: .12 }).addTo(map);
    marker.on('dragend', function () { var p = marker.getLatLng(); setPos(p.lat, p.lng, false); });
    map.on('click', function (e) { setPos(e.latlng.lat, e.latlng.lng, false); });
    refresh(true);
  } else {
    gmUpdate();
    $('peta').style.display = 'none';
    info.textContent = 'Peta tidak bisa dimuat (periksa koneksi internet). Isi koordinat secara manual.';
  }

  [latEl, lngEl, radEl].forEach(function (el) { el.addEventListener('input', function () { refresh(el !== radEl); }); });

  $('tempel').addEventListener('input', function () {
    var m = this.value.match(/(-?\d+(?:[.,]\d+)?)\s*[,;\s]\s*(-?\d+(?:[.,]\d+)?)/);
    if (m) setPos(num(m[1]), num(m[2]), true);
  });

  $('pakai-gps').addEventListener('click', function () {
    if (!navigator.geolocation) { info.textContent = 'Browser tidak mendukung lokasi.'; return; }
    info.textContent = 'Membaca lokasi…';
    navigator.geolocation.getCurrentPosition(function (pos) {
      setPos(pos.coords.latitude, pos.coords.longitude, true);
      info.textContent = 'Lokasi terbaca (akurasi ±' + Math.round(pos.coords.accuracy) + ' m). Periksa pin, lalu simpan.';
    }, function () {
      info.textContent = 'Lokasi tidak bisa dibaca. Izinkan akses lokasi (butuh HTTPS atau localhost).';
    }, { enableHighAccuracy: true, timeout: 15000 });
  });
})();
</script>
<?php page_end(); ?>
