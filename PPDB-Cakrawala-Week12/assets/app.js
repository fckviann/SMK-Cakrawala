(function () {
  'use strict';

  var BLANK_IMG = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
  var MAX_BYTES = 2 * 1024 * 1024;
  var MIN_W = 225;
  var MIN_H = 300;
  var TARGET_RATIO = 354 / 472; // 0.75 (3:4 portrait)
  var RATIO_TOLERANCE = 0.15;

  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
    }
  });

  document.addEventListener('click', function (e) {
    var printBtn = e.target.closest('[data-print]');
    if (printBtn) {
      window.print();
      return;
    }

    var copyBtn = e.target.closest('[data-copy]');
    if (copyBtn) {
      var text = copyBtn.getAttribute('data-copy') || '';
      if (navigator.clipboard && text) {
        navigator.clipboard.writeText(text).then(function () {
          var original = copyBtn.textContent;
          copyBtn.textContent = 'Tersalin';
          setTimeout(function () {
            copyBtn.textContent = original;
          }, 1800);
        });
      }
      return;
    }

    var toggleBtn = e.target.closest('[data-sidebar-toggle]');
    if (toggleBtn) {
      var shell = document.getElementById('admin-shell');
      if (shell) shell.classList.toggle('sidebar-open');
      return;
    }

    var closeBtn = e.target.closest('[data-sidebar-close]');
    if (closeBtn) {
      var shellClose = document.getElementById('admin-shell');
      if (shellClose) shellClose.classList.remove('sidebar-open');
    }
  });

  document.addEventListener('change', function (e) {
    var inp = e.target.closest('[data-foto]');
    if (!inp) return;

    var img = document.getElementById('foto-preview');
    var frame = document.getElementById('foto-frame');
    var pesan = document.getElementById('foto-pesan');
    var meta = document.getElementById('foto-meta');

    function resetPreview(stateClass, message, metaText) {
      if (img) img.src = BLANK_IMG;
      if (frame) {
        frame.classList.remove('has-photo', 'has-error');
        if (stateClass === 'error') frame.classList.add('has-error');
      }
      if (pesan) {
        pesan.textContent = message || '';
        pesan.className = 'foto-pesan' + (stateClass === 'error' ? ' salah' : '');
      }
      if (meta) meta.textContent = metaText || '';
    }

    function tolak(msg) {
      inp.value = '';
      resetPreview('error', msg, '');
    }

    var f = inp.files && inp.files[0];
    if (!f) {
      resetPreview('', '', '');
      return;
    }

    if (['image/jpeg', 'image/png'].indexOf(f.type) < 0) {
      tolak('Format file harus JPG/JPEG atau PNG.');
      return;
    }

    if (f.size > MAX_BYTES) {
      tolak('Ukuran file melebihi batas maksimal 2 MB.');
      return;
    }

    var reader = new FileReader();
    reader.onload = function () {
      var probe = new Image();
      probe.onload = function () {
        var w = probe.width;
        var h = probe.height;
        var ratio = w / h;

        if (w < MIN_W || h < MIN_H) {
          tolak('Resolusi terlalu kecil (' + w + 'x' + h + ' px). Minimal 225x300 px.');
          return;
        }

        if (Math.abs(ratio / TARGET_RATIO - 1) > RATIO_TOLERANCE) {
          tolak('Proporsi foto harus portrait mendekati 3:4. Foto Anda ' + w + 'x' + h + ' px.');
          return;
        }

        if (img) img.src = reader.result;
        if (frame) {
          frame.classList.remove('has-error');
          frame.classList.add('has-photo');
        }
        if (pesan) {
          pesan.textContent = 'Foto memenuhi syarat (' + w + 'x' + h + ' px).';
          pesan.className = 'foto-pesan benar';
        }
        if (meta) {
          var kb = Math.max(1, Math.round(f.size / 1024));
          meta.textContent = f.name + ' (' + kb + ' KB) · Akan diproses otomatis menjadi 354x472 px (JPEG).';
        }
      };
      probe.onerror = function () {
        tolak('File bukan gambar yang valid atau rusak.');
      };
      probe.src = reader.result;
    };
    reader.readAsDataURL(f);
  });
})();
