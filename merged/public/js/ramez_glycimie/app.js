// Thème clair / sombre (Nébula Care)
document.getElementById('theme')?.addEventListener('click', () => {
  localStorage.setItem('d', document.documentElement.classList.toggle('d') ? '1' : '0');
});

// SweetAlert de confirmation (style identique à la maquette)
const SwalConfirm = (() => {
  let modal, titleEl, textEl, cancelBtn, confirmBtn, pendingForm = null, pendingSubmitter = null;

  function ensureModal() {
    if (modal) return;
    modal = document.createElement('div');
    modal.className = 'swal-backdrop';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.innerHTML = `
      <div class="swal-box">
        <div class="swal-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M12 7v7"/><circle cx="12" cy="17.5" r=".7" fill="currentColor" stroke="none"/></svg>
        </div>
        <h2 class="swal-title">Confirmation</h2>
        <p class="swal-text"></p>
        <div class="swal-actions">
          <button type="button" class="swal-cancel">Annuler</button>
          <button type="button" class="swal-confirm">Confirmer</button>
        </div>
      </div>`;
    document.body.appendChild(modal);
    titleEl = modal.querySelector('.swal-title');
    textEl = modal.querySelector('.swal-text');
    cancelBtn = modal.querySelector('.swal-cancel');
    confirmBtn = modal.querySelector('.swal-confirm');

    cancelBtn.addEventListener('click', close);
    modal.addEventListener('click', e => { if (e.target === modal) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('open')) close(); });
    confirmBtn.addEventListener('click', () => {
      const form = pendingForm;
      const submitter = pendingSubmitter;
      close();
      if (form) {
        form.dataset.confirmed = '1';
        if (typeof form.requestSubmit === 'function') {
          if (submitter && submitter.form === form) form.requestSubmit(submitter);
          else form.requestSubmit();
        } else {
          form.submit();
        }
      }
    });
  }

  function open(message, title = 'Confirmation', form = null, submitter = null) {
    ensureModal();
    pendingForm = form;
    pendingSubmitter = submitter;
    titleEl.textContent = title;
    textEl.textContent = message;
    modal.classList.add('open');
    confirmBtn.focus();
  }

  function close() {
    if (!modal) return;
    modal.classList.remove('open');
    pendingForm = null;
    pendingSubmitter = null;
  }

  return { open, close };
})();

document.addEventListener('submit', e => {
  const form = e.target;
  if (!(form instanceof HTMLFormElement)) return;
  const confirmMsg = form.dataset.confirm;
  if (confirmMsg && form.dataset.confirmed === '1') {
    delete form.dataset.confirmed;
    return;
  }
  if (confirmMsg) {
    e.preventDefault();
    SwalConfirm.open(confirmMsg, form.dataset.confirmTitle || 'Confirmation', form, e.submitter || null);
  }
});

// Contrôle de saisie JS pur (aucune validation HTML5)
(() => {
  const NAME_RE = /^[\p{L}\s'\-.]+$/u;
  const NUM_RE = /^-?\d+(?:\.\d+)?$/;
  const DT_RE = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?$/;

  function isValidDateTime(str) {
    const m = DT_RE.exec(str);
    if (!m) return false;
    const y = +m[1], mo = +m[2], d = +m[3], h = +m[4], mi = +m[5], s = +(m[6] || 0);
    if (mo < 1 || mo > 12 || d < 1 || d > 31 || h > 23 || mi > 59 || s > 59) return false;
    const dt = new Date(y, mo - 1, d, h, mi, s);
    return dt.getFullYear() === y && dt.getMonth() === mo - 1 && dt.getDate() === d;
  }

  function validateField(el, form) {
    const name = el.name;
    const type = el.dataset.vtype || 'text';
    const label = el.dataset.label || name;
    const req = el.dataset.required === '1';
    const min = el.dataset.min !== undefined ? parseFloat(el.dataset.min) : null;
    const max = el.dataset.max !== undefined ? parseFloat(el.dataset.max) : null;
    const minlen = el.dataset.minlen !== undefined ? parseInt(el.dataset.minlen, 10) : null;
    const maxlen = el.dataset.maxlen !== undefined ? parseInt(el.dataset.maxlen, 10) : null;
    const val = el.value.trim();

    if (val === '') {
      return req ? `Le champ « ${label} » est obligatoire.` : '';
    }

    if (type === 'number') {
      const norm = val.replace(',', '.');
      if (!NUM_RE.test(norm)) return `Le champ « ${label} » doit être un nombre valide.`;
      const num = parseFloat(norm);
      if ((min !== null && num < min) || (max !== null && num > max)) {
        return `Le champ « ${label} » doit être compris entre ${min} et ${max}.`;
      }
      if (name === 'objectif_max') {
        const minEl = form.querySelector('[name="objectif_min"]');
        if (minEl) {
          const minNorm = minEl.value.trim().replace(',', '.');
          if (NUM_RE.test(minNorm) && num <= parseFloat(minNorm)) {
            return `L'objectif maximum doit être supérieur à l'objectif minimum.`;
          }
        }
      }
    } else if (type === 'datetime') {
      if (!isValidDateTime(val)) {
        return `La date et l'heure pour « ${label} » doivent être valides (AAAA-MM-JJ HH:MM).`;
      }
    } else if (type === 'fk') {
      if (!/^\d+$/.test(val) || parseInt(val, 10) <= 0) {
        return `Veuillez sélectionner une option valide pour « ${label} ».`;
      }
    } else if (type === 'select') {
      const allowed = (el.dataset.options || '').split('||').filter(Boolean);
      if (allowed.length && !allowed.includes(val)) {
        return `La sélection pour « ${label} » est invalide.`;
      }
    } else {
      if (minlen !== null && val.length < minlen) {
        return `Le champ « ${label} » doit contenir au moins ${minlen} caractères.`;
      }
      if (maxlen !== null && val.length > maxlen) {
        return `Le champ « ${label} » ne doit pas dépasser ${maxlen} caractères.`;
      }
      if (el.dataset.pattern === 'name' && !NAME_RE.test(val)) {
        return `Le nom du patient ne doit contenir que des lettres, espaces, tirets ou apostrophes.`;
      }
    }
    return '';
  }

  function showError(form, el, msg) {
    const field = el.closest('.field');
    const errBox = form.querySelector(`[data-err-for="${CSS.escape(el.name)}"]`);
    if (field) field.classList.toggle('has-err', !!msg);
    if (errBox) errBox.textContent = msg;
  }

  document.querySelectorAll('form[data-validate="1"]').forEach(form => {
    const inputs = [...form.querySelectorAll('[data-vtype]')];

    inputs.forEach(el => {
      const run = () => {
        const msg = validateField(el, form);
        showError(form, el, msg);
        if (el.name === 'objectif_min') {
          const maxEl = form.querySelector('[name="objectif_max"]');
          if (maxEl && maxEl.value.trim() !== '') showError(form, maxEl, validateField(maxEl, form));
        }
      };
      el.addEventListener('blur', run);
      el.addEventListener('input', () => {
        if (el.closest('.field')?.classList.contains('has-err')) run();
      });
      if (el.tagName === 'SELECT') el.addEventListener('change', run);
    });

    form.addEventListener('submit', e => {
      let firstInvalid = null;
      inputs.forEach(el => {
        const msg = validateField(el, form);
        showError(form, el, msg);
        if (msg && !firstInvalid) firstInvalid = el;
      });
      if (firstInvalid) {
        e.preventDefault();
        firstInvalid.focus();
      }
    });
  });
})();
