const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

// ---- dark / light (remembered) ----
$('#theme')?.addEventListener('click', () => localStorage.setItem('d', document.documentElement.classList.toggle('d') ? '1' : '0'));

// ---- SweetAlert2 helpers ----
const swalTarget = () => $('dialog[open]') || document.body;
const toast = (icon, title, text = '') => Swal.fire({
  toast: true, position: 'bottom-end', icon, title, text: text || undefined,
  showConfirmButton: false, showCloseButton: icon === 'warning',
  timer: icon === 'warning' ? 6000 : 3200, timerProgressBar: true, target: swalTarget()
});

const flash = $('#flash-data');
if (flash?.dataset.ok) toast('success', flash.dataset.ok);
if (flash?.dataset.err) Swal.fire({ icon: 'error', title: 'Action impossible', text: flash.dataset.err, confirmButtonText: 'OK', target: swalTarget() });

const alerts = $$('[data-swal-alert]').map(el => el.dataset.swalAlert).filter(Boolean);
if (alerts.length) toast('warning', alerts.length > 1 ? `${alerts.length} rappels médicaux en attente` : 'Rappel de votre médecin', alerts[0]);

// ---- dialogs ----
$$('[data-open]').forEach(b => b.onclick = () => document.getElementById(b.dataset.open).showModal());
$$('[data-close]').forEach(b => b.onclick = () => b.closest('dialog').close());
$$('dialog').forEach(d => {
  d.addEventListener('mousedown', e => { if (e.target === d) d.close(); });
  d.addEventListener('close', () => {            // clean error highlights & forget ?edit_vac=.. in the address bar
    $$('.f.bad', d).forEach(b => { b.classList.remove('bad'); const err = $('.err', b); if (err) err.textContent = ''; });
    const u = new URL(location); if (u.searchParams.has('edit_vac') || u.searchParams.has('edit_carnet')) { u.searchParams.delete('edit_vac'); u.searchParams.delete('edit_carnet'); history.replaceState(null, '', u); }
  });
});
$$('dialog[data-autoopen]').forEach(d => d.showModal());

// ---- SweetAlert2 confirmations ----
document.addEventListener('submit', e => {
  const f = e.target, m = f.dataset.confirm;
  if (!m || f.dataset.confirmed === '1') return;
  e.preventDefault();
  Swal.fire({
    icon: 'warning', title: 'Confirmation', text: m,
    showCancelButton: true, confirmButtonText: 'Confirmer', cancelButtonText: 'Annuler', reverseButtons: true,
    target: swalTarget()
  }).then(r => {
    if (r.isConfirmed) { f.dataset.confirmed = '1'; HTMLFormElement.prototype.submit.call(f); }
  });
});
$$('[data-autosubmit]').forEach(s => s.onchange = () => s.form.submit());

// ---- input validation: the red message appears under the exact field ----
const nameRx = /^[\p{L}][\p{L}' -]{0,48}[\p{L}]$/u;
const today = () => { const d = new Date(); return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };
const R = {
  nom: v => nameRx.test(v) || 'Nom invalide (lettres, 2 à 50 caractères).',
  prenom: v => nameRx.test(v) || 'Prénom invalide (lettres, 2 à 50 caractères).',
  naissance: v => (v && v >= '1900-01-01' && v <= today()) || 'Date de naissance invalide.',
  telephone: v => /^(\+216)?[0-9]{8}$/.test(v) || 'Téléphone invalide (8 chiffres).',
  patient_id: v => !!v || 'Choisissez un patient dans la liste, ou créez-en un nouveau.',
  groupe: v => !!v || 'Choisissez un groupe sanguin.',
  allergies: v => v.length <= 150 || 'Allergies : 150 caractères maximum.',
  carnet_id: v => !!v || 'Choisissez un carnet.',
  vaccin: v => (v.length >= 2 && v.length <= 60) || 'Nom du vaccin invalide (2 à 60 caractères).',
  dose: v => (v !== '' && v >= 1 && v <= 5) || 'La dose doit être entre 1 et 5.',
  date_vaccin: (v, f) => !v ? 'Date de vaccination invalide.' : (f.elements.fait && f.elements.fait.checked && v > today() ? 'Une vaccination future ne peut pas être « effectuée ».' : true),
  prochaine: (v, f) => !v || v > f.elements.date_vaccin.value || 'La prochaine dose doit être après la date de vaccination.',
  preuve: (v, f, el) => { const x = el.files[0]; return !x || (x.size <= 2097152 && /\.(pdf|jpe?g|png)$/i.test(x.name)) || 'PDF, JPG ou PNG, 2 Mo max.'; }
};
function check(el, f) {
  if (!R[el.name] || el.closest('[hidden]')) return true;
  const r = R[el.name](el.type === 'file' ? '' : el.value.trim(), f, el), ok = r === true, box = el.closest('.f');
  if (box) { box.classList.toggle('bad', !ok); box.querySelector('.err').textContent = ok ? '' : r; }
  return ok;
}
$$('form[data-v]').forEach(f => {
  f.addEventListener('submit', e => {
    const bad = [...f.elements].filter(el => !check(el, f));
    if (bad.length) {
      e.preventDefault(); bad[0].focus?.();
      toast('error', 'Veuillez corriger les champs indiqués.');
    }
  });
  f.addEventListener('focusout', e => check(e.target, f));
  f.addEventListener('input', e => { if (e.target.closest('.f.bad')) check(e.target, f); });
});

// ---- patient autocomplete (data comes from the database) ----
const pq = $('#pq');
if (pq) {
  const list = $('.ac-list'), pid = $('#pid'), flag = $('#newflag'), fb = $('#findblock'), nb = $('#newblock'); let tm, ac;
  const setNew = (on, name = '') => {
    flag.value = on ? 1 : ''; fb.hidden = on; nb.hidden = !on; list.hidden = true;
    if (on) { const w = name.trim().split(/\s+/); if (name) { nb.querySelector('[name=prenom]').value = w[0] || ''; nb.querySelector('[name=nom]').value = w.slice(1).join(' '); } nb.querySelector('input').focus(); }
  };
  const item = (cls, html) => Object.assign(document.createElement('div'), { className: 'ac-it ' + cls, innerHTML: html });
  const esc = s => Object.assign(document.createElement('i'), { textContent: s }).innerHTML;
  pq.addEventListener('input', () => {
    pid.value = ''; clearTimeout(tm); ac?.abort();
    tm = setTimeout(async () => {
      const q = pq.value.trim(); if (!q) { list.hidden = true; return; }
      ac = new AbortController();
      try {
        const rows = await (await fetch('index.php?page=thamer_vaccination&ajax=patients&q=' + encodeURIComponent(q), { signal: ac.signal })).json();
        list.replaceChildren();
        rows.forEach(p => {
          const it = item(p.has ? 'off' : '', `<span class="av" style="--h:${(p.id * 47) % 360}">${esc(p.name.split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase())}</span><div><b>${esc(p.name)}</b><small>${p.has ? 'a déjà un carnet' : 'né(e) le ' + esc(p.naissance)}</small></div>`);
          if (!p.has) it.onclick = () => { pq.value = p.name; pid.value = p.id; list.hidden = true; check(pid, pid.form); };
          list.append(it);
        });
        const nw = item('new', '+ Créer le patient « ' + esc(q) + ' »'); nw.onclick = () => setNew(true, q); list.append(nw);
        list.hidden = false;
      } catch (err) { if (err.name !== 'AbortError') list.hidden = true; }
    }, 150);
  });
  document.addEventListener('click', e => { if (!e.target.closest('.ac')) list.hidden = true; });
  $('#newp').onclick = () => setNew(true, pq.value); $('#backp').onclick = () => setNew(false);
}
