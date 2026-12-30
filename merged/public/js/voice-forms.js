(function () {
  var nameRx = /^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ '\-]{1,49}$/;
  var phraseRx = /^[A-Za-zÀ-ÿ0-9 '\-\?\!]{2,120}$/;
  var patientRx = /^[A-Za-zÀ-ÿ\s'\-\.]{2,100}$/;
  var phoneRx = /^[0-9+\s().\-]{6,20}$/;
  var dateRx = /^\d{4}-\d{2}-\d{2}$/;

  function setErr(form, id, msg) {
    var errEl = form.querySelector('[data-for="' + id + '"]');
    if (errEl) errEl.textContent = msg || '';
    var input = form.querySelector('#' + id);
    if (input) input.classList.toggle('invalid', !!msg);
    return !msg;
  }

  function val(form, id) {
    var el = form.querySelector('#' + id);
    return el ? el.value.trim() : '';
  }

  function announceErrors(messages) {
    if (window.MediXVoice && typeof window.MediXVoice.speak === 'function' && messages.length) {
      window.MediXVoice.speak('Erreur de saisie : ' + messages.join(' '), true);
    }
  }

  // Front Office: Voice Profile Form (non-HTML JS validation)
  var profileForm = document.getElementById('voiceProfileForm');
  if (profileForm) {
    profileForm.addEventListener('submit', function (ev) {
      var errors = [];
      var ok = true;

      function check(id, cond, msg) {
        if (!setErr(profileForm, id, cond ? '' : msg)) {
          ok = false;
          errors.push(msg);
        }
      }

      var nom = val(profileForm, 'vp_nom');
      var prenom = val(profileForm, 'vp_prenom');
      var langue = val(profileForm, 'vp_langue');
      var contraste = val(profileForm, 'vp_contraste');
      var vitesse = parseFloat(val(profileForm, 'vp_vitesse').replace(',', '.'));
      var tonalite = parseFloat(val(profileForm, 'vp_tonalite').replace(',', '.'));

      check('vp_nom', nameRx.test(nom), 'Le nom doit contenir 2 à 50 lettres valides.');
      check('vp_prenom', nameRx.test(prenom), 'Le prénom doit contenir 2 à 50 lettres valides.');
      check('vp_langue', ['fr-FR', 'en-US', 'ar-TN'].indexOf(langue) !== -1, 'Langue vocale invalide.');
      check('vp_contraste', ['normal', 'haut_contraste', 'sombre_contraste'].indexOf(contraste) !== -1, 'Mode de contraste invalide.');
      check('vp_vitesse', !isNaN(vitesse) && vitesse >= 0.5 && vitesse <= 2.0, 'La vitesse doit être comprise entre 0.5 et 2.0.');
      check('vp_tonalite', !isNaN(tonalite) && tonalite >= 0.5 && tonalite <= 1.8, 'La tonalité doit être comprise entre 0.5 et 1.8.');

      if (!ok) {
        ev.preventDefault();
        announceErrors(errors);
      }
    });
  }

  // Front Office: Voice Command Console Form
  var frontCmdForm = document.getElementById('voiceCommandFrontForm');
  if (frontCmdForm) {
    frontCmdForm.addEventListener('submit', function (ev) {
      var cmd = val(frontCmdForm, 'front_commande').replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '');
      var msg = '';
      if (!cmd) msg = 'Veuillez prononcer ou saisir une commande.';
      else if (cmd.length < 2) msg = 'La commande doit contenir au moins 2 caractères.';
      else if (cmd.length > 500) msg = 'La commande ne doit pas dépasser 500 caractères.';

      if (!setErr(frontCmdForm, 'front_commande', msg)) {
        ev.preventDefault();
        announceErrors([msg]);
      }
    });
  }

  // Front Office: Accessible Module Action Forms (non-HTML JS validation)
  document.querySelectorAll('.mxv-action-form').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      var action = f.getAttribute('data-action-form');
      var errors = [];
      var ok = true;

      function check(id, cond, msg) {
        if (!setErr(f, id, cond ? '' : msg)) {
          ok = false;
          errors.push(msg);
        }
      }

      if (action === 'create_group') {
        var gNom = val(f, 'cg_nom');
        var gDesc = val(f, 'cg_desc');
        var gRegles = val(f, 'cg_regles');
        check('cg_nom', gNom.length >= 3 && gNom.length <= 50, 'Le nom du groupe doit contenir 3 à 50 caractères.');
        check('cg_desc', gDesc.length >= 10 && gDesc.length <= 300, 'La description doit contenir 10 à 300 caractères.');
        check('cg_regles', gRegles.length >= 10 && gRegles.length <= 500, 'Les règles doivent contenir 10 à 500 caractères.');
      } else if (action === 'publish_post') {
        var ppGrp = val(f, 'pp_groupe');
        var ppTit = val(f, 'pp_titre');
        var ppCon = val(f, 'pp_contenu');
        check('pp_groupe', ppGrp !== '', 'Veuillez choisir un groupe.');
        check('pp_titre', ppTit.length >= 5 && ppTit.length <= 150, 'Le titre doit contenir 5 à 150 caractères.');
        check('pp_contenu', ppCon.length >= 10, 'Le contenu doit contenir au moins 10 caractères.');
      } else if (action === 'add_comment') {
        var acPost = val(f, 'ac_post');
        var acCon = val(f, 'ac_contenu');
        check('ac_post', acPost !== '', 'Veuillez sélectionner une publication.');
        check('ac_contenu', acCon.length >= 2 && acCon.length <= 1000, 'Le commentaire doit contenir au moins 2 caractères.');
      } else if (action === 'save_dossier') {
        var t = val(f, 'dm_taille');
        var p = val(f, 'dm_poids').replace(',', '.');
        var tel = val(f, 'dm_tel');
        check('dm_taille', t === '' || (/^\d+$/.test(t) && parseInt(t, 10) >= 30 && parseInt(t, 10) <= 250), 'Taille invalide (30 à 250 cm).');
        check('dm_poids', p === '' || (/^\d+(\.\d+)?$/.test(p) && parseFloat(p) >= 1 && parseFloat(p) <= 500), 'Poids invalide (1 à 500 kg).');
        check('dm_tel', tel === '' || (phoneRx.test(tel) && tel.replace(/\D/g, '').length >= 6), 'Numéro de téléphone invalide.');
      } else if (action === 'add_antecedent') {
        var aTit = val(f, 'ant_titre');
        var aDate = val(f, 'ant_date');
        check('ant_titre', aTit.length >= 2 && aTit.length <= 150, 'Le titre doit contenir 2 à 150 caractères.');
        check('ant_date', aDate === '' || (dateRx.test(aDate) && new Date(aDate) <= new Date()), 'Date invalide (AAAA-MM-JJ non future).');
      } else if (action === 'create_glycemie_carnet') {
        var gn = val(f, 'gly_nom');
        var gmin = parseFloat(val(f, 'gly_min').replace(',', '.'));
        var gmax = parseFloat(val(f, 'gly_max').replace(',', '.'));
        check('gly_nom', patientRx.test(gn), 'Nom du patient invalide (2 à 100 lettres).');
        check('gly_min', !isNaN(gmin) && gmin >= 0.3 && gmin <= 2.0, 'Objectif minimum entre 0.30 et 2.00.');
        check('gly_max', !isNaN(gmax) && gmax >= 0.3 && gmax <= 3.0 && (isNaN(gmin) || gmax > gmin), 'Objectif maximum invalide (doit dépasser le minimum).');
      } else if (action === 'book_rdv') {
        var rMed = val(f, 'rdv_med');
        var rDate = val(f, 'rdv_date');
        var rMotif = val(f, 'rdv_motif');
        check('rdv_med', rMed !== '', 'Veuillez choisir un médecin.');
        check('rdv_date', dateRx.test(rDate), 'Date invalide (format AAAA-MM-JJ).');
        check('rdv_motif', rMotif.length >= 5, 'Le motif doit contenir au moins 5 caractères.');
      }

      if (!ok) {
        ev.preventDefault();
        announceErrors(errors);
      }
    });
  });

  // Back Office: Add / Edit Voice Command Form
  var adminForm = document.getElementById('voiceCommandAdminForm');
  if (adminForm) {
    adminForm.addEventListener('submit', function (ev) {
      var errors = [];
      var ok = true;

      function check(id, cond, msg) {
        if (!setErr(adminForm, id, cond ? '' : msg)) {
          ok = false;
          errors.push(msg);
        }
      }

      var phrase = val(adminForm, 'vc_phrase');
      var actionType = val(adminForm, 'vc_action_type');
      var roleCible = val(adminForm, 'vc_role_cible');
      var cible = val(adminForm, 'vc_cible');
      var desc = val(adminForm, 'vc_description');

      check('vc_phrase', phraseRx.test(phrase), 'La phrase doit contenir 2 à 120 caractères valides.');
      check('vc_action_type', ['navigation', 'lecture', 'theme', 'interaction', 'reponse'].indexOf(actionType) !== -1, 'Type d’action invalide.');
      check('vc_role_cible', ['all', 'patient', 'doctor', 'admin'].indexOf(roleCible) !== -1, 'Rôle cible invalide.');

      var cibleOk = cible.length >= 1 && cible.length <= 255;
      var cibleMsg = 'La cible est obligatoire (255 caractères maximum).';
      if (cibleOk && actionType === 'navigation' && cible.indexOf('index.php?') !== 0 && cible.indexOf('/') !== 0) {
        cibleOk = false;
        cibleMsg = 'Pour une navigation, la cible doit commencer par index.php? ou /.';
      }
      check('vc_cible', cibleOk, cibleMsg);
      check('vc_description', desc.length >= 5 && desc.length <= 255, 'La description doit contenir entre 5 et 255 caractères.');

      if (!ok) {
        ev.preventDefault();
        announceErrors(errors);
      }
    });
  }

  // Front Office interactive buttons
  document.querySelectorAll('[data-mxv-action]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!window.MediXVoice) return;
      var act = btn.getAttribute('data-mxv-action');
      if (act === 'read-page') window.MediXVoice.readPage();
      else if (act === 'toggle-mic') window.MediXVoice.listen();
      else if (act === 'read-links') window.MediXVoice.readLinks();
      else if (act === 'read-forms') window.MediXVoice.readForms();
      else if (act === 'stop-speech') window.MediXVoice.stop();
      else if (act === 'help') window.MediXVoice.execute('aide');
    });
  });

  document.querySelectorAll('.mxv-wizard-trigger').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var w = btn.getAttribute('data-wizard');
      if (window.MediXVoice && w) window.MediXVoice.startWizard(w);
    });
  });

  document.querySelectorAll('[data-mxv-speak-cmd]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cmd = btn.getAttribute('data-mxv-speak-cmd');
      if (window.MediXVoice && cmd) window.MediXVoice.execute(cmd);
    });
  });

  document.querySelectorAll('.mxv-try-cmd').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cmd = btn.getAttribute('data-cmd') || '';
      if (window.MediXVoice && cmd) window.MediXVoice.execute(cmd);
    });
  });

  var testVoiceBtn = document.getElementById('frontTestVoiceBtn');
  if (testVoiceBtn) {
    testVoiceBtn.addEventListener('click', function () {
      var nom = document.getElementById('vp_nom') ? document.getElementById('vp_nom').value.trim() : '';
      var prenom = document.getElementById('vp_prenom') ? document.getElementById('vp_prenom').value.trim() : '';
      var who = (prenom + ' ' + nom).trim() || 'utilisateur';
      if (window.MediXVoice) {
        window.MediXVoice.speak('Bonjour ' + who + ', voici un test de lecture vocale sur The MediX.', true);
      }
    });
  }

  var dictateBtn = document.getElementById('frontDictateBtn');
  if (dictateBtn) {
    dictateBtn.addEventListener('click', function () {
      var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition || null;
      var target = document.getElementById('front_commande');
      if (!SpeechRec || !target) {
        if (window.MediXVoice) window.MediXVoice.speak('Dictée vocale indisponible sur ce navigateur.', true);
        return;
      }
      var rec = new SpeechRec();
      rec.lang = (document.getElementById('vp_langue') || {}).value || 'fr-FR';
      rec.onresult = function (ev) {
        if (ev.results && ev.results[0] && ev.results[0][0]) {
          target.value = ev.results[0][0].transcript || '';
          if (window.MediXVoice) window.MediXVoice.speak('Commande dictée : ' + target.value, true);
        }
      };
      rec.start();
    });
  }

  document.querySelectorAll('.mxv-confirm-delete').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm('Confirmer la suppression de cette commande vocale ?')) {
        ev.preventDefault();
      }
    });
  });
})();
