(function () {
  const emailRx = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  function clearErrors(form) {
    form.querySelectorAll('.js-err').forEach(el => el.remove());
    form.querySelectorAll('.invalid').forEach(el => el.classList.remove('invalid'));
  }

  function showErr(el, msg) {
    if (!el || !msg) return;
    el.classList.add('invalid');
    const div = document.createElement('div');
    div.className = 'err js-err';
    div.textContent = msg;
    el.insertAdjacentElement('afterend', div);
  }

  document.querySelectorAll('form[data-abdo-validate]').forEach(form => {
    form.addEventListener('submit', function (e) {
      clearErrors(form);
      let firstBad = null;
      const fail = (el, msg) => {
        showErr(el, msg);
        if (!firstBad) firstBad = el;
      };

      const kind = form.dataset.abdoValidate;
      if (kind === 'article') {
        const titre = form.querySelector('#titre');
        const cat = form.querySelector('#category_id');
        const date = form.querySelector('#date_publication');
        const source = form.querySelector('#source');
        const chapeau = form.querySelector('#chapeau');
        const contenu = form.querySelector('#contenu');
        const statut = form.querySelector('#statut');

        const tv = titre ? titre.value.trim() : '';
        if (tv.length < 5 || tv.length > 150) fail(titre, 'Le titre doit contenir entre 5 et 150 caractères.');
        if (cat && !cat.value) fail(cat, 'Choisissez une catégorie valide.');
        if (date && (!/^\d{4}-\d{2}-\d{2}$/.test(date.value.trim()) || date.value.trim() < '2000-01-01')) {
          fail(date, 'Date de publication invalide.');
        }
        const sv = source ? source.value.trim() : '';
        if (sv.length < 2 || sv.length > 100) fail(source, 'La source doit contenir entre 2 et 100 caractères.');
        if (chapeau && chapeau.value.trim().length > 300) fail(chapeau, 'Le chapeau ne doit pas dépasser 300 caractères.');
        if (contenu && contenu.value.trim().length > 5000) fail(contenu, 'Le contenu ne doit pas dépasser 5000 caractères.');
        if (statut && statut.value === 'pub') {
          if (chapeau && chapeau.value.trim() === '') fail(chapeau, 'Le chapeau est obligatoire pour publier un article.');
          if (contenu && contenu.value.trim() === '') fail(contenu, 'Le contenu est obligatoire pour publier un article.');
        }
      } else if (kind === 'category') {
        const nom = form.querySelector('input[name="nom"]');
        const v = nom ? nom.value.trim() : '';
        if (v.length < 2 || v.length > 60) fail(nom, 'Le nom doit contenir entre 2 et 60 caractères.');
      } else if (kind === 'doctor') {
        const name = form.querySelector('#doctor-name');
        const email = form.querySelector('#doctor-email');
        if (name && (name.value.trim().length < 3 || name.value.trim().length > 150)) {
          fail(name, 'Le nom doit contenir entre 3 et 150 caractères.');
        }
        if (email && !emailRx.test(email.value.trim())) fail(email, 'Adresse e-mail invalide.');
      } else if (kind === 'patient') {
        const name = form.querySelector('#patient-name');
        const doc = form.querySelector('#doctor-id');
        const bd = form.querySelector('#birth-date');
        if (name && (name.value.trim().length < 2 || name.value.trim().length > 150)) {
          fail(name, 'Le nom du patient doit contenir entre 2 et 150 caractères.');
        }
        if (doc && !doc.value) fail(doc, 'Choisissez un médecin valide.');
        if (bd && bd.value.trim() !== '') {
          const today = new Date().toISOString().slice(0, 10);
          if (!/^\d{4}-\d{2}-\d{2}$/.test(bd.value.trim()) || bd.value.trim() > today) {
            fail(bd, 'Date de naissance invalide.');
          }
        }
      } else if (kind === 'mesure') {
        const valEl = form.querySelector('#valeur');
        const unite = form.querySelector('#unite');
        const horo = form.querySelector('#horodatage');
        const vStr = valEl ? valEl.value.trim().replace(',', '.') : '';
        const v = parseFloat(vStr);
        const isMmol = unite && unite.value === 'mmol/L';
        const min = isMmol ? 1.1 : 20, max = isMmol ? 33.3 : 600;
        if (vStr === '' || isNaN(v) || v < min || v > max) {
          fail(valEl, 'La valeur doit être comprise entre ' + min + ' et ' + max + '.');
        }
        if (horo && horo.value.trim() === '') fail(horo, "L'horodatage est obligatoire.");
      } else if (kind === 'target') {
        const minEl = form.querySelector('#min-mg');
        const maxEl = form.querySelector('#max-mg');
        const minV = parseFloat((minEl?.value || '').replace(',', '.'));
        const maxV = parseFloat((maxEl?.value || '').replace(',', '.'));
        if (isNaN(minV) || minV < 20 || minV > 599) fail(minEl, 'Minimum entre 20 et 599 mg/dL.');
        if (isNaN(maxV) || maxV < 21 || maxV > 600 || (!isNaN(minV) && maxV <= minV)) {
          fail(maxEl, 'Maximum supérieur au minimum (≤ 600 mg/dL).');
        }
      } else if (kind === 'recommend') {
        const art = form.querySelector('#article-id');
        const note = form.querySelector('#recommendation-note');
        if (art && !art.value) fail(art, 'Choisissez un article publié.');
        if (note && note.value.trim().length > 300) fail(note, '300 caractères maximum.');
      } else if (kind === 'note-measure') {
        const m = form.querySelector('#measure-id');
        const n = form.querySelector('#measure-note');
        if (m && !m.value) fail(m, 'Choisissez une mesure.');
        if (n && (n.value.trim().length < 1 || n.value.trim().length > 2000)) {
          fail(n, 'La note doit contenir entre 1 et 2000 caractères.');
        }
      } else if (kind === 'note-period') {
        const s = form.querySelector('#period-start');
        const en = form.querySelector('#period-end');
        const n = form.querySelector('#period-note');
        if (s && !/^\d{4}-\d{2}-\d{2}$/.test(s.value.trim())) fail(s, 'Date de début invalide.');
        if (en && (!/^\d{4}-\d{2}-\d{2}$/.test(en.value.trim()) || (s && en.value < s.value))) {
          fail(en, 'Date de fin invalide.');
        }
        if (n && (n.value.trim().length < 1 || n.value.trim().length > 2000)) {
          fail(n, 'La note doit contenir entre 1 et 2000 caractères.');
        }
      }

      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
      }
    });
  });
})();
