(function () {
  const boxes = Array.from(document.querySelectorAll('.otp-box'));
  const hidden = document.getElementById('fullCode');
  const form = document.getElementById('otpForm');

  function syncCode() {
    if (!hidden) return;
    hidden.value = boxes.map(function (b) { return b.value.replace(/\D/g, ''); }).join('');
  }

  if (boxes.length) {
    boxes.forEach(function (box, idx) {
      box.addEventListener('input', function () {
        const clean = box.value.replace(/\D/g, '');
        if (clean.length > 1) {
          clean.slice(0, 6).split('').forEach(function (ch, offset) {
            if (boxes[idx + offset]) boxes[idx + offset].value = ch;
          });
          const next = boxes[Math.min(idx + clean.length, boxes.length - 1)];
          if (next) next.focus();
        } else {
          box.value = clean;
          if (clean !== '' && boxes[idx + 1]) {
            boxes[idx + 1].focus();
          }
        }
        syncCode();
      });

      box.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && box.value === '' && boxes[idx - 1]) {
          boxes[idx - 1].value = '';
          boxes[idx - 1].focus();
          syncCode();
        }
      });

      box.addEventListener('paste', function (e) {
        const text = (e.clipboardData || window.clipboardData).getData('text');
        const digits = text.replace(/\D/g, '').slice(0, 6);
        if (digits.length > 0) {
          e.preventDefault();
          digits.split('').forEach(function (ch, i) {
            if (boxes[i]) boxes[i].value = ch;
          });
          const target = boxes[Math.min(digits.length, boxes.length) - 1];
          if (target) target.focus();
          syncCode();
        }
      });
    });

    if (form) {
      form.addEventListener('submit', syncCode);
    }
  }

  const countdownEl = document.getElementById('otpCountdown');
  if (countdownEl) {
    let sec = parseInt(countdownEl.dataset.seconds || '300', 10);
    const renderTime = function () {
      const m = Math.floor(sec / 60);
      const s = sec % 60;
      countdownEl.textContent = m + ':' + String(s).padStart(2, '0');
    };
    renderTime();
    const timer = setInterval(function () {
      if (sec <= 0) {
        clearInterval(timer);
        countdownEl.textContent = '0:00 (expiré)';
        return;
      }
      sec -= 1;
      renderTime();
    }, 1000);
  }

  const resendBtn = document.getElementById('resendBtn');
  if (resendBtn) {
    let cd = parseInt(resendBtn.dataset.cooldown || '0', 10);
    const baseLabel = resendBtn.dataset.label || 'Renvoyer le code';
    const updateResend = function () {
      if (cd > 0) {
        resendBtn.disabled = true;
        resendBtn.textContent = baseLabel + ' (' + cd + ' s)';
      } else {
        resendBtn.disabled = false;
        resendBtn.textContent = baseLabel;
      }
    };
    updateResend();
    if (cd > 0) {
      const cdTimer = setInterval(function () {
        cd -= 1;
        updateResend();
        if (cd <= 0) clearInterval(cdTimer);
      }, 1000);
    }
  }
})();
