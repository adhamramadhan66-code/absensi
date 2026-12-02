/* Kamera, deteksi wajah, dan lokasi untuk halaman absen dan daftar wajah.
   Memakai face-api (assets/vendor/face-api.js). Kamera dan GPS hanya jalan di HTTPS atau localhost. */
(function () {
  'use strict';
  var A = window.APP, MODELS = A.base + '/assets/models';
  var mode = document.body.getAttribute('data-mode'); // 'absen' | 'enroll'
  var $ = function (id) { return document.getElementById(id); };

  var video = $('video'), cam = $('cam'), msg = $('cam-msg');
  var chipCam = $('chip-cam'), chipFace = $('chip-face'), chipGeo = $('chip-geo');
  var btn = $('submit'), result = $('result');

  var state = { cam: false, face: false, faceAt: 0, geo: null, busy: false, models: false };
  var opts;

  function setChip(el, text, kind) { el.textContent = text; el.className = 'chip ' + (kind || 'muted'); }
  function say(t) { msg.textContent = t; }
  function showResult(ok, text) {
    result.hidden = false;
    result.className = 'alert ' + (ok ? 'ok' : 'bad');
    result.textContent = text;
    result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
  function haversine(a, b, c, d) {
    var R = 6371000, r = Math.PI / 180, dp = (c - a) * r, dl = (d - b) * r;
    var h = Math.sin(dp / 2) * Math.sin(dp / 2) + Math.cos(a * r) * Math.cos(c * r) * Math.sin(dl / 2) * Math.sin(dl / 2);
    return Math.round(2 * R * Math.asin(Math.min(1, Math.sqrt(h))));
  }
  function post(path, body) {
    return fetch(A.base + '/' + path, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': A.csrf },
      body: JSON.stringify(body)
    }).then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Respon server tidak terbaca.' }; }); });
  }

  /* ---------- tombol ---------- */
  function refreshButton() {
    var faceFresh = state.face && (Date.now() - state.faceAt) < 1500;
    var geoOk = true;
    if (mode === 'absen' && !A.ipKantor) geoOk = !!state.geo && state.geo.acc <= A.akurasiMaks && (Date.now() - state.geo.t) < 60000;
    btn.disabled = state.busy || !state.cam || !state.models || !faceFresh || !geoOk;
    cam.classList.toggle('found', faceFresh);
  }

  /* ---------- lokasi ---------- */
  function startGeo() {
    if (!navigator.geolocation) { setChip(chipGeo, 'Lokasi tidak didukung', 'bad'); return; }
    if (A.ipKantor) {
      setChip(chipGeo, 'Wi-Fi kantor terverifikasi', 'ok');
      $('geo-coord').textContent = 'Terhubung ke jaringan kantor';
      $('geo-jarak').textContent = 'Lokasi diverifikasi lewat Wi-Fi kantor';
    } else setChip(chipGeo, 'Mencari lokasi…', 'warn');
    function onGeo(p) {
      var c = p.coords;
      state.geo = { lat: c.latitude, lng: c.longitude, acc: Math.round(c.accuracy), t: Date.now() };
      var jarak = haversine(c.latitude, c.longitude, A.kantor.lat, A.kantor.lng);
      state.geo.jarak = jarak;
      $('geo-coord').textContent = c.latitude.toFixed(6) + ', ' + c.longitude.toFixed(6);
      $('geo-acc').textContent = 'Akurasi ±' + state.geo.acc + ' m';
      var dalam = jarak <= A.kantor.radius_m;
      $('geo-jarak').textContent = jarak + ' m dari kantor · ' + (dalam ? 'di dalam area absen' : 'di luar area absen (batas ' + A.kantor.radius_m + ' m)');
      if (A.ipKantor) setChip(chipGeo, 'Wi-Fi kantor terverifikasi', 'ok');
      else if (state.geo.acc > A.akurasiMaks) setChip(chipGeo, 'GPS kurang akurat', 'warn');
      else setChip(chipGeo, dalam ? 'Lokasi di area kantor' : 'Di luar area kantor', dalam ? 'ok' : 'bad');
      refreshButton();
    }
    function onGeoErr(err) {
      if (A.ipKantor) { state.geo = null; refreshButton(); return; }
      var t = err.code === 1 ? 'Izin lokasi ditolak' : 'Lokasi tidak tersedia';
      setChip(chipGeo, t, 'bad');
      $('geo-coord').textContent = err.code === 1 ? 'Izinkan akses lokasi di pengaturan browser, lalu muat ulang.' : 'Nyalakan GPS lalu muat ulang.';
      state.geo = null; refreshButton();
    }
    var opt = { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 };
    navigator.geolocation.watchPosition(onGeo, onGeoErr, opt);
    // watchPosition hanya memanggil saat posisi berubah; perangkat yang diam (mis. laptop)
    // akan dianggap "basi" setelah 60 detik. Baca ulang berkala agar data tetap segar.
    setInterval(function () { navigator.geolocation.getCurrentPosition(onGeo, function () {}, opt); }, 15000);
  }

  /* ---------- kamera & model ---------- */
  async function startCamera() {
    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setChip(chipCam, 'Butuh HTTPS', 'bad');
      say('Kamera hanya bisa dipakai lewat https:// atau localhost.');
      return false;
    }
    try {
      var stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
      video.srcObject = stream;
      await video.play();
      state.cam = true;
      setChip(chipCam, 'Kamera aktif', 'ok');
      return true;
    } catch (e) {
      setChip(chipCam, e && e.name === 'NotAllowedError' ? 'Izin kamera ditolak' : 'Kamera tidak tersedia', 'bad');
      say('Izinkan akses kamera di pengaturan browser, lalu muat ulang halaman.');
      return false;
    }
  }
  async function loadModels() {
    say('Memuat model wajah…');
    await faceapi.tf.ready();
    await faceapi.nets.tinyFaceDetector.loadFromUri(MODELS);
    await faceapi.nets.faceLandmark68Net.loadFromUri(MODELS);
    await faceapi.nets.faceRecognitionNet.loadFromUri(MODELS);
    opts = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
    state.models = true;
  }
  async function loop() {
    if (!state.cam || !state.models || state.busy) { setTimeout(loop, 400); return; }
    try {
      var det = await faceapi.detectSingleFace(video, opts);
      var big = det && det.box.width > video.videoWidth * 0.22;
      state.face = !!big;
      if (big) state.faceAt = Date.now();
      setChip(chipFace, big ? 'Wajah terdeteksi' : (det ? 'Dekatkan wajah' : 'Wajah belum terlihat'), big ? 'ok' : 'warn');
      say(big ? 'Wajah terdeteksi. Tahan sebentar lalu tekan tombol.' : 'Hadapkan wajah ke kamera, di dalam bingkai.');
    } catch (e) { state.face = false; }
    refreshButton();
    setTimeout(loop, 350);
  }
  async function descriptor() {
    var r = await faceapi.detectSingleFace(video, opts).withFaceLandmarks().withFaceDescriptor();
    return r ? Array.prototype.slice.call(r.descriptor) : null;
  }

  /* ---------- foto bukti: gambar + cap waktu dan koordinat ---------- */
  function snapshot(label) {
    var c = document.createElement('canvas');
    c.width = video.videoWidth || 640; c.height = video.videoHeight || 480;
    var g = c.getContext('2d');
    g.drawImage(video, 0, 0, c.width, c.height);
    var now = new Date();
    var pad = function (n) { return String(n).padStart(2, '0'); };
    var t = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate()) + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
    var lines = [label + ' · ' + t];
    if (A.ipKantor) lines.push('Wi-Fi kantor');
    if (state.geo) lines.push(state.geo.lat.toFixed(6) + ', ' + state.geo.lng.toFixed(6) + ' (±' + state.geo.acc + ' m)');
    var h = 22 * lines.length + 14;
    g.fillStyle = 'rgba(0,0,0,.6)'; g.fillRect(0, c.height - h, c.width, h);
    g.fillStyle = '#fff'; g.font = '600 ' + Math.max(14, Math.round(c.width / 38)) + 'px sans-serif'; g.textBaseline = 'top';
    lines.forEach(function (l, i) { g.fillText(l, 10, c.height - h + 8 + i * 22); });
    return c.toDataURL('image/jpeg', 0.8);
  }

  /* ---------- aksi ---------- */
  async function doAbsen() {
    var tipe = document.body.getAttribute('data-tipe');
    state.busy = true; refreshButton();
    btn.textContent = 'Memeriksa wajah…';
    try {
      var d = await descriptor();
      if (!d) { showResult(false, 'Wajah tidak terbaca jelas. Coba lagi.'); return; }
      var foto = snapshot(tipe === 'masuk' ? 'ABSEN MASUK' : 'ABSEN KELUAR');
      var res = await post('api/absen.php', { tipe: tipe, lat: state.geo.lat, lng: state.geo.lng, akurasi: state.geo.acc, descriptor: d, foto: foto });
      if (res.ok) {
        showResult(true, res.pesan + ' Status: ' + res.status + '.' + (res.via_ip ? ' Diverifikasi lewat Wi-Fi kantor.' : ' Jarak ke kantor ' + res.jarak + ' m.'));
        btn.hidden = true;
        setTimeout(function () { location.href = A.base + '/mahasiswa/index.php'; }, 2500);
        return;
      }
      showResult(false, res.error || 'Absen gagal.');
    } catch (e) {
      showResult(false, 'Terjadi kesalahan: ' + (e && e.message ? e.message : e));
    } finally {
      state.busy = false;
      btn.textContent = btn.getAttribute('data-label');
      refreshButton();
    }
  }

  async function doEnroll() {
    state.busy = true; refreshButton();
    var samples = [];
    try {
      for (var i = 0; i < 4; i++) {
        btn.textContent = 'Merekam wajah ' + (i + 1) + '/4… tahan posisi';
        var d = await descriptor();
        if (!d) { showResult(false, 'Wajah hilang dari kamera. Ulangi dan jangan banyak bergerak.'); return; }
        samples.push(d);
        await new Promise(function (r) { setTimeout(r, 700); });
      }
      var res = await post('api/enroll.php', { descriptors: samples });
      if (res.ok) {
        showResult(true, res.pesan + ' Mengalihkan ke beranda…');
        btn.hidden = true;
        setTimeout(function () { location.href = A.base + '/mahasiswa/index.php'; }, 2000);
        return;
      }
      showResult(false, res.error || 'Pendaftaran gagal.');
    } catch (e) {
      showResult(false, 'Terjadi kesalahan: ' + (e && e.message ? e.message : e));
    } finally {
      state.busy = false;
      btn.textContent = btn.getAttribute('data-label');
      refreshButton();
    }
  }

  /* ---------- mulai ---------- */
  btn.setAttribute('data-label', btn.textContent);
  btn.disabled = true;
  btn.addEventListener('click', function () { mode === 'enroll' ? doEnroll() : doAbsen(); });

  (async function init() {
    if (mode === 'absen') startGeo();
    var camOk = await startCamera();
    if (!camOk) return;
    try { await loadModels(); } catch (e) { say('Model wajah gagal dimuat: ' + (e && e.message ? e.message : e)); setChip(chipFace, 'Model gagal dimuat', 'bad'); return; }
    setChip(chipFace, 'Wajah belum terlihat', 'warn');
    loop();
  })();

  window.addEventListener('pagehide', function () {
    if (video.srcObject) video.srcObject.getTracks().forEach(function (t) { t.stop(); });
  });
})();
