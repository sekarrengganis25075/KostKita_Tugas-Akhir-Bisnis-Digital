/* KostKita — JS ringan tanpa dependensi */
(function () {
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var nav = document.getElementById('site-nav');

  // Menu mobile (tombol garis tiga)
  var t = document.getElementById('nav-toggle'), l = document.getElementById('nav-links');
  if (t && l) t.addEventListener('click', function () {
    var o = l.classList.toggle('open'); t.setAttribute('aria-expanded', o ? 'true' : 'false');
    if (nav) nav.classList.toggle('menu-open', o);
  });

  // Navbar: transparan di atas beranda, solid setelah scroll
  function onScroll() { if (nav) nav.classList.toggle('scrolled', window.scrollY > 24); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // Notifikasi/validasi: tombol X + hilang otomatis setelah 5 detik (berhenti saat di-hover)
  document.querySelectorAll('.toast').forEach(function (el) {
    var left = parseInt(el.getAttribute('data-autohide'), 10) || 5000, started = Date.now(), timer;
    function close() { clearTimeout(timer); el.classList.add('leaving'); setTimeout(function () { el.remove(); }, 320); }
    function start() { started = Date.now(); timer = setTimeout(close, left); }
    el.querySelector('.toast-x').addEventListener('click', close);
    el.addEventListener('mouseenter', function () { clearTimeout(timer); left -= Date.now() - started; });
    el.addEventListener('mouseleave', function () { left = Math.max(left, 1200); start(); });
    start();
  });

  // Pesan error di bawah kolom hilang begitu pengguna mulai memperbaiki isiannya
  function clearFieldError(e) {
    var f = e.target.closest && e.target.closest('.field'); if (!f) return;
    f.querySelectorAll('.error-text').forEach(function (x) { x.remove(); });
    f.querySelectorAll('.is-invalid').forEach(function (x) { x.classList.remove('is-invalid'); });
  }
  document.addEventListener('input', clearFieldError); document.addEventListener('change', clearFieldError);

  // Beranda: animasi pembuka (sekali per sesi), hitung naik, dan reveal saat scroll
  var home = document.body.classList.contains('home');
  function counters() {
    document.querySelectorAll('[data-count]').forEach(function (el) {
      var end = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null;
      if (reduce || !end) return;
      function step(ts) { t0 = t0 || ts; var p = Math.min((ts - t0) / 1100, 1); el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(step); }
      el.textContent = '0'; requestAnimationFrame(step);
    });
  }
  function ready() { document.body.classList.add('ready'); setTimeout(counters, 500); }
  if (home) {
    var seen = false; try { seen = sessionStorage.getItem('kk_intro') === '1'; } catch (e) {}
    if (reduce || seen) { ready(); }
    else {
      var ov = document.createElement('div'); ov.className = 'intro'; ov.setAttribute('aria-hidden', 'true');
      ov.innerHTML = '<div class="intro-in"><span class="logo-mark"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span><div class="intro-name">KostKita</div><div class="intro-tag">Cari kost tanpa ribet</div></div>';
      document.body.appendChild(ov);
      try { sessionStorage.setItem('kk_intro', '1'); } catch (e) {}
      setTimeout(function () { ov.classList.add('out'); ready(); setTimeout(function () { ov.remove(); }, 700); }, 1500);
    }
  }
  var rv = document.querySelectorAll('.reveal');
  if (rv.length) {
    if (!('IntersectionObserver' in window) || reduce) rv.forEach(function (n) { n.classList.add('in'); });
    else {
      var io = new IntersectionObserver(function (en) { en.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('in'); io.unobserve(x.target); } }); }, { threshold: .12 });
      rv.forEach(function (n) { io.observe(n); });
    }
  }

  // Tutup dropdown profil saat klik di luar
  document.addEventListener('click', function (e) {
    document.querySelectorAll('details.menu[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
  });

  // Konfirmasi aksi: <form data-confirm="Yakin?" data-confirm-title="Judul" data-confirm-ok="Ya"> -> modal kustom
  var modal;
  function buildModal() {
    if (modal) return modal;
    var ov = document.createElement('div'); ov.className = 'modal-ov'; ov.hidden = true;
    ov.innerHTML = '<div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title"><h3 id="modal-title"></h3><p id="modal-text"></p><div class="modal-actions"><button type="button" class="btn btn-ghost" data-m="no">Batal</button><button type="button" class="btn btn-primary" data-m="ok"></button></div></div>';
    document.body.appendChild(ov); modal = ov; return ov;
  }
  function openConfirm(o, onOk) {
    var ov = buildModal(), ok = ov.querySelector('[data-m=ok]'), no = ov.querySelector('[data-m=no]'), last = document.activeElement;
    ov.querySelector('#modal-title').textContent = o.title; ov.querySelector('#modal-text').textContent = o.text;
    ok.textContent = o.ok; ok.className = 'btn ' + (o.danger ? 'btn-rose' : 'btn-primary');
    ov.hidden = false; requestAnimationFrame(function () { ov.classList.add('show'); }); ok.focus();
    function close() { ov.classList.remove('show'); setTimeout(function () { ov.hidden = true; }, 180); cleanup(); if (last && last.focus) last.focus(); }
    function key(e) { if (e.key === 'Escape') close(); }
    function click(e) { if (e.target === ov || e.target === no) close(); else if (e.target === ok) { cleanup(); ov.hidden = true; ov.classList.remove('show'); onOk(); } }
    function cleanup() { document.removeEventListener('keydown', key); ov.removeEventListener('click', click); }
    document.addEventListener('keydown', key); ov.addEventListener('click', click);
  }
  document.addEventListener('submit', function (e) {
    var f = e.target, m = f.getAttribute && f.getAttribute('data-confirm');
    if (!m) return;
    e.preventDefault();
    openConfirm({
      title: f.getAttribute('data-confirm-title') || 'Konfirmasi',
      text: m, ok: f.getAttribute('data-confirm-ok') || 'Ya, lanjutkan',
      danger: f.getAttribute('data-confirm-tone') === 'danger' || /hapus|batalkan|tangguhkan/i.test(m)
    }, function () { f.submit(); });
  });

  // Hitung mundur batas pembayaran (HH:MM:SS)
  var pt = document.getElementById('pay-timer');
  if (pt) {
    var dl = parseInt(pt.getAttribute('data-deadline'), 10);
    var tick = function () {
      var d = Math.max(0, Math.floor((dl - Date.now()) / 1000)), h = Math.floor(d / 3600), m = Math.floor(d % 3600 / 60), s2 = d % 60;
      pt.textContent = d > 0 ? [h, m, s2].map(function (n) { return String(n).padStart(2, '0'); }).join(':') : 'Waktu habis';
      pt.classList.toggle('expired', d === 0);
    };
    tick(); setInterval(tick, 1000);
  }

  // Tombol salin (nomor VA / kode referensi)
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-copy]'); if (!b) return;
    var txt = b.getAttribute('data-copy');
    function done() { var o = b.textContent; b.textContent = 'Tersalin!'; setTimeout(function () { b.textContent = o; }, 2000); }
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(txt).then(done, done);
    else { var ta = document.createElement('textarea'); ta.value = txt; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); } catch (x) {} ta.remove(); done(); }
  });

  // Cegah klik ganda pada tombol submit
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () {
      if (f.getAttribute('data-confirm')) return;
      f.querySelectorAll('button[type=submit]').forEach(function (b) {
        setTimeout(function () { b.setAttribute('disabled', 'disabled'); }, 10);
      });
    });
  });

  // Panel filter (mobile)
  var ft = document.getElementById('filter-toggle'), fp = document.getElementById('filters-panel');
  if (ft && fp) ft.addEventListener('click', function () { fp.classList.toggle('closed'); });

  // Galeri foto detail
  document.querySelectorAll('[data-thumb]').forEach(function (b) {
    b.addEventListener('click', function () {
      var main = document.getElementById('gallery-main');
      if (main) main.src = b.getAttribute('data-thumb');
      document.querySelectorAll('[data-thumb]').forEach(function (x) { x.classList.remove('active'); });
      b.classList.add('active');
    });
  });

  // Pratinjau foto sebelum unggah + validasi ukuran sisi klien
  var fi = document.getElementById('photos-input'), pv = document.getElementById('preview');
  if (fi && pv) fi.addEventListener('change', function () {
    pv.innerHTML = '';
    Array.prototype.forEach.call(fi.files, function (f) {
      if (f.size > 2 * 1024 * 1024) { alert(f.name + ' lebih dari 2 MB, pilih foto yang lebih kecil.'); fi.value = ''; pv.innerHTML = ''; return; }
      var img = document.createElement('img'); img.src = URL.createObjectURL(f); pv.appendChild(img);
    });
  });

  // Peta Leaflet: tampilan (detail kost) & pemilih lokasi (form pemilik)
  function initMap() {
    if (!window.L) return;
    var view = document.getElementById('map');
    if (view && view.dataset.lat) {
      var lat = parseFloat(view.dataset.lat), lng = parseFloat(view.dataset.lng);
      var m = L.map(view, { scrollWheelZoom: false }).setView([lat, lng], 15);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(m);
      L.marker([lat, lng]).addTo(m).bindPopup(view.dataset.name || 'Lokasi kost');
    }
    var pick = document.getElementById('map-picker');
    if (pick) {
      var la = document.getElementById('latitude'), lo = document.getElementById('longitude');
      var plat = parseFloat(la.value) || -7.1246, plng = parseFloat(lo.value) || 112.7217;
      var pm = L.map(pick).setView([plat, plng], 15);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(pm);
      var mk = L.marker([plat, plng], { draggable: true }).addTo(pm);
      function set(ll) { la.value = ll.lat.toFixed(7); lo.value = ll.lng.toFixed(7); }
      mk.on('dragend', function () { set(mk.getLatLng()); });
      pm.on('click', function (e) { mk.setLatLng(e.latlng); set(e.latlng); });
      [la, lo].forEach(function (el) { el.addEventListener('change', function () {
        var a = parseFloat(la.value), b = parseFloat(lo.value);
        if (!isNaN(a) && !isNaN(b)) { mk.setLatLng([a, b]); pm.setView([a, b]); }
      }); });
    }
  }
  if (document.readyState === 'complete') initMap(); else window.addEventListener('load', initMap);

  // Kalkulator biaya booking (menampilkan estimasi total sewa)
  var dur = document.getElementById('duration_months'), est = document.getElementById('rent-estimate');
  if (dur && est) {
    var price = parseInt(est.dataset.price, 10);
    var fmt = function (n) { return 'Rp' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
    var upd = function () { est.textContent = fmt(price * (parseInt(dur.value, 10) || 1)); };
    dur.addEventListener('input', upd); upd();
  }
})();

// "Real-time" ringan: cek notifikasi & status booking tiap beberapa detik (polling)
(function () {
  var url = document.body.getAttribute('data-live'); if (!url) return;
  var bell = document.getElementById('bell-dot'), seen = {}, lb = document.getElementById('live-booking');
  var unread = parseInt(document.body.getAttribute('data-unread'), 10) || 0, busy = false;
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function toast(n) {
    var box = document.querySelector('.toasts');
    if (!box) { box = document.createElement('div'); box.className = 'toasts'; document.body.appendChild(box); }
    var el = document.createElement('div'); el.className = 'toast toast-success'; el.setAttribute('data-autohide', '7000');
    el.innerHTML = '<a href="' + esc(n.url) + '" style="color:inherit"><b>' + esc(n.title) + '</b><br><span style="font-weight:500">' + esc(n.body) + '</span></a><button type="button" class="toast-x" aria-label="Tutup">×</button>';
    box.appendChild(el);
    var t = setTimeout(close, 7000); function close() { clearTimeout(t); el.remove(); }
    el.querySelector('.toast-x').addEventListener('click', close);
  }
  function tick() {
    if (busy || document.hidden) return; busy = true;
    var q = lb ? '?booking=' + encodeURIComponent(lb.dataset.code) : '';
    fetch(url + q, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        if (bell) { bell.textContent = d.unread > 9 ? '9+' : d.unread; bell.hidden = !d.unread; }
        if (d.unread > unread) {
          d.fresh.slice(0, d.unread - unread).reverse().forEach(function (n) { if (!seen[n.id]) toast(n); });
        }
        d.fresh.forEach(function (n) { seen[n.id] = 1; });
        unread = d.unread;
        if (lb && d.booking && d.booking.status !== lb.dataset.status) { setTimeout(function () { location.reload(); }, 1200); lb.dataset.status = d.booking.status; }
      })
      .catch(function () {})
      .then(function () { busy = false; });
  }
  setInterval(tick, 8000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) tick(); });
})();

// Tombol Back/Forward: jangan tampilkan halaman lama dari cache browser (mis. setelah logout).
window.addEventListener('pageshow', function (e) {
  var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
  if (e.persisted || (nav && nav.type === 'back_forward')) { location.reload(); }
});

// Chat: scroll ke pesan terbaru + polling pesan baru.
(function () {
  var box = document.getElementById('chat-box'); if (!box) return;
  box.scrollTop = box.scrollHeight;
  var count = parseInt(box.getAttribute('data-count') || '0', 10);
  setInterval(function () {
    if (document.hidden) return;
    fetch(box.getAttribute('data-poll'), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d && d.count !== count) { count = d.count; box.innerHTML = d.html; box.scrollTop = box.scrollHeight; } })
      .catch(function () {});
  }, 5000);
})();
