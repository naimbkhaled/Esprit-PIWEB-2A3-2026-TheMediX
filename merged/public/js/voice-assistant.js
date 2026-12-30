(function () {
  var root = document.getElementById('mxVoiceRoot');
  if (!root) return;

  var micBtn = document.getElementById('mxVoiceMicBtn');
  var readBtn = document.getElementById('mxVoiceReadBtn');
  var toggleBtn = document.getElementById('mxVoiceToggleBtn');
  var panel = document.getElementById('mxVoicePanel');
  var closeBtn = document.getElementById('mxVoiceCloseBtn');
  var stopBtn = document.getElementById('mxVoiceStopBtn');
  var readPageBtn = document.getElementById('mxVoiceReadPageBtn');
  var readLinksBtn = document.getElementById('mxVoiceReadLinksBtn');
  var readFormsBtn = document.getElementById('mxVoiceReadFormsBtn');
  var autoBtn = document.getElementById('mxVoiceAutoBtn');
  var helpBtn = document.getElementById('mxVoiceHelpBtn');
  var statusEl = document.getElementById('mxVoiceStatus');
  var liveEl = document.getElementById('mxVoiceLive');
  var transcriptEl = document.getElementById('mxVoiceTranscript');
  var errEl = document.getElementById('mxVoiceErr');
  var form = document.getElementById('mxVoiceForm');
  var input = document.getElementById('mxVoiceInput');

  var csrf = root.getAttribute('data-csrf') || '';
  var currentPage = root.getAttribute('data-page') || '';
  var synth = window.speechSynthesis || null;
  var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition || null;

  var state = {
    langue: 'fr-FR',
    vitesse: 1.0,
    tonalite: 1.0,
    lectureAuto: false,
    confirmationVocale: true,
    modeContraste: 'normal',
    nom: '',
    prenom: ''
  };

  var recognition = null;
  var isListening = false;
  var lastSpoken = '';
  var lastLinksList = [];
  var speakQueueToken = 0;

  // Element-by-element cursor across ANY element on the page
  var cursorIndex = -1;
  var highlightedEl = null;

  // Active multi-step voice dialogue (wizard or DOM form filler)
  var activeSession = null;
  var chatbotTypeTimer = null;

  function setStatus(msg) {
    if (statusEl) statusEl.textContent = msg;
    if (liveEl) liveEl.textContent = msg;
  }

  function setError(msg) {
    if (errEl) errEl.textContent = msg || '';
    if (input) input.classList.toggle('invalid', !!msg);
    if (msg && state.confirmationVocale) speak(msg, true);
  }

  function appendTranscript(role, text) {
    if (!transcriptEl || !text) return;
    var div = document.createElement('div');
    div.className = 'mxv-msg ' + (role === 'user' ? 'user' : 'bot');
    div.textContent = text;
    transcriptEl.appendChild(div);
    transcriptEl.scrollTop = transcriptEl.scrollHeight;
  }

  function playTone(freq, durationMs) {
    try {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      var ctx = new Ctx();
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = freq;
      gain.gain.value = 0.06;
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      setTimeout(function () {
        osc.stop();
        ctx.close();
      }, durationMs || 110);
    } catch (e) {}
  }

  function applyContrastMode(mode) {
    document.documentElement.classList.remove('mxv-hc', 'mxv-sc');
    if (mode === 'haut_contraste') document.documentElement.classList.add('mxv-hc');
    else if (mode === 'sombre_contraste') document.documentElement.classList.add('mxv-sc');
  }

  function syncAutoButton() {
    if (!autoBtn) return;
    autoBtn.setAttribute('aria-pressed', state.lectureAuto ? 'true' : 'false');
    autoBtn.textContent = 'Lecture auto : ' + (state.lectureAuto ? 'ON' : 'OFF');
  }

  function splitIntoChunks(text) {
    var clean = String(text || '').replace(/\s+/g, ' ').trim();
    if (!clean) return [];
    var parts = clean.split(/(?<=[\.\!\?\;\:])\s+/);
    var chunks = [];
    var buf = '';
    for (var i = 0; i < parts.length; i++) {
      if ((buf + ' ' + parts[i]).length > 190) {
        if (buf) chunks.push(buf.trim());
        buf = parts[i];
      } else {
        buf = buf ? (buf + ' ' + parts[i]) : parts[i];
      }
    }
    if (buf) chunks.push(buf.trim());
    return chunks;
  }

  function stopSpeaking(announce) {
    speakQueueToken++;
    if (synth) synth.cancel();
    if (readBtn) readBtn.classList.remove('is-speaking');
    setStatus('Lecture arrêtée');
    if (announce && state.confirmationVocale) {
      speak('Lecture arrêtée.', true);
    }
  }

  function speak(text, interrupt) {
    if (!text) return;
    lastSpoken = String(text).trim();
    if (liveEl) liveEl.textContent = lastSpoken;
    if (!synth) return;

    if (interrupt !== false) {
      speakQueueToken++;
      synth.cancel();
    }

    var token = speakQueueToken;
    var chunks = splitIntoChunks(lastSpoken);
    if (!chunks.length) return;

    if (readBtn) readBtn.classList.add('is-speaking');

    function speakNext(idx) {
      if (token !== speakQueueToken || idx >= chunks.length) {
        if (readBtn) readBtn.classList.remove('is-speaking');
        return;
      }
      var utt = new SpeechSynthesisUtterance(chunks[idx]);
      utt.lang = state.langue || 'fr-FR';
      utt.rate = Math.min(2.0, Math.max(0.5, Number(state.vitesse) || 1.0));
      utt.pitch = Math.min(1.8, Math.max(0.5, Number(state.tonalite) || 1.0));
      utt.onend = function () { speakNext(idx + 1); };
      utt.onerror = function () {
        if (readBtn) readBtn.classList.remove('is-speaking');
      };
      synth.speak(utt);
    }

    speakNext(0);
  }

  function mainContainer() {
    return document.querySelector('main') || document.querySelector('.app-main') || document.body;
  }

  function isVisible(el) {
    if (!el) return false;
    var style = window.getComputedStyle(el);
    return style.display !== 'none' && style.visibility !== 'hidden' && el.offsetParent !== null;
  }

  function normalizeText(s) {
    return String(s || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^\w\s\-]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function fieldLabel(el) {
    if (!el) return '';
    if (el.id) {
      var l = document.querySelector('label[for="' + el.id + '"]');
      if (l) return (l.innerText || '').trim();
    }
    var wrap = el.closest('label');
    if (wrap) return (wrap.innerText || '').trim();
    return (el.getAttribute('aria-label') || el.getAttribute('placeholder') || el.name || 'champ').trim();
  }

  function describeElement(el) {
    if (!el) return '';
    var tag = el.tagName;
    if (tag === 'A') {
      return 'Lien : ' + (el.getAttribute('aria-label') || el.innerText || el.getAttribute('href') || '').replace(/\s+/g, ' ').trim();
    }
    if (tag === 'BUTTON' || el.getAttribute('role') === 'button') {
      return 'Bouton : ' + (el.getAttribute('aria-label') || el.innerText || '').replace(/\s+/g, ' ').trim();
    }
    if (tag === 'SUMMARY') {
      return 'Menu déroulant : ' + (el.innerText || el.getAttribute('aria-label') || '').replace(/\s+/g, ' ').trim();
    }
    if (tag === 'SELECT') {
      var selOpt = el.options && el.selectedIndex >= 0 ? el.options[el.selectedIndex].text : '';
      return 'Liste déroulante ' + fieldLabel(el) + ', sélection actuelle : ' + (selOpt || 'aucune');
    }
    if (tag === 'INPUT' || tag === 'TEXTAREA') {
      if (el.type === 'checkbox' || el.type === 'radio') {
        return 'Case ' + fieldLabel(el) + ', ' + (el.checked ? 'cochée' : 'non cochée');
      }
      if (el.type === 'submit') {
        return 'Bouton envoyer : ' + (el.value || 'Valider');
      }
      return 'Champ ' + fieldLabel(el) + ', valeur : ' + (el.value ? el.value : 'vide');
    }
    if (/^H[1-4]$/.test(tag)) {
      return 'Titre : ' + (el.innerText || '').replace(/\s+/g, ' ').trim();
    }
    if (tag === 'TR') {
      return 'Ligne : ' + (el.innerText || '').replace(/\s+/g, ' ; ').trim();
    }
    return (el.innerText || '').replace(/\s+/g, ' ').trim().slice(0, 260);
  }

  function getNavigableElements() {
    var selector = 'a[href], button:not([disabled]), summary, input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [role="button"], [role="tab"], h1, h2, h3, table tbody tr';
    var list = [];
    document.querySelectorAll(selector).forEach(function (el) {
      if (el.closest('#mxVoiceRoot, #mxAiRoot')) return;
      if (!isVisible(el)) return;
      var text = describeElement(el);
      if (text && text.length > 1) list.push(el);
    });
    return list;
  }

  function moveElementCursor(delta) {
    var list = getNavigableElements();
    if (!list.length) {
      speak('Aucun élément navigable détecté sur cette page.', true);
      return;
    }
    cursorIndex += delta;
    if (cursorIndex < 0) cursorIndex = list.length - 1;
    if (cursorIndex >= list.length) cursorIndex = 0;

    if (highlightedEl) highlightedEl.classList.remove('mxv-reading-highlight');
    var el = list[cursorIndex];
    highlightedEl = el;
    el.classList.add('mxv-reading-highlight');
    try { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) {}
    if (/^(A|BUTTON|SUMMARY|INPUT|SELECT|TEXTAREA)$/.test(el.tagName)) {
      try { el.focus({ preventScroll: true }); } catch (e) {}
    }
    var msg = 'Élément ' + (cursorIndex + 1) + ' sur ' + list.length + '. ' + describeElement(el);
    setStatus(msg.slice(0, 90));
    appendTranscript('bot', msg);
    speak(msg, true);
  }

  function activateCurrentElement() {
    var list = getNavigableElements();
    var el = highlightedEl || (cursorIndex >= 0 ? list[cursorIndex] : document.activeElement);
    if (!el || el.closest('#mxVoiceRoot')) {
      speak('Aucun élément sélectionné. Dites suivant ou utilisez Alt Flèche Bas.', true);
      return;
    }
    if (/^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) && el.type !== 'submit' && el.type !== 'button' && el.type !== 'checkbox') {
      el.focus();
      speak('Champ sélectionné : ' + fieldLabel(el) + '. Dites remplir suivi de la valeur.', true);
      return;
    }
    speak('Activation : ' + describeElement(el), true);
    el.click();
  }

  function readCurrentPage() {
    var container = mainContainer();
    var chunks = [];
    var pageTitle = document.title || 'MediX';
    chunks.push('Page actuelle : ' + pageTitle + '.');

    var alerts = container.querySelectorAll('.alert, [role="alert"], [role="status"]');
    alerts.forEach(function (al) {
      var t = (al.innerText || '').trim();
      if (t && isVisible(al)) chunks.push('Message : ' + t + '.');
    });

    var nodes = container.querySelectorAll('h1, h2, h3, p, li, th, td, .eyebrow');
    var seen = {};
    nodes.forEach(function (node) {
      if (node.closest('#mxVoiceRoot, #mxAiRoot, .mx-sidebar')) return;
      if (!isVisible(node)) return;
      var txt = (node.innerText || '').replace(/\s+/g, ' ').trim();
      if (!txt || txt.length < 2 || seen[txt]) return;
      seen[txt] = true;
      if (/^H[1-3]$/.test(node.tagName)) chunks.push('Section ' + txt + '.');
      else chunks.push(txt + '.');
    });

    if (chunks.length <= 1) {
      var fallback = (container.innerText || '').replace(/\s+/g, ' ').trim();
      if (fallback) chunks.push(fallback.slice(0, 1200));
    }

    var full = chunks.join(' ');
    setStatus('Lecture de la page en cours...');
    appendTranscript('bot', 'Lecture de la page : ' + pageTitle);
    speak(full, true);
  }

  function readPageLinks() {
    var links = [];
    document.querySelectorAll('a[href], button:not([disabled]), summary').forEach(function (el) {
      if (el.closest('#mxVoiceRoot, #mxAiRoot')) return;
      if (!isVisible(el)) return;
      var label = (el.getAttribute('aria-label') || el.innerText || '').replace(/\s+/g, ' ').trim();
      if (!label || label.length < 2) return;
      links.push({ el: el, label: label });
    });
    lastLinksList = links.slice(0, 30);
    if (!lastLinksList.length) {
      speak('Aucun lien ou bouton actif trouvé sur cette page.', true);
      return;
    }
    var summary = 'Il y a ' + lastLinksList.length + ' éléments cliquables. ';
    lastLinksList.forEach(function (item, idx) {
      summary += (idx + 1) + ' : ' + item.label + '. ';
    });
    summary += 'Dites « ouvrir » suivi du numéro, ou « cliquer » suivi du nom.';
    appendTranscript('bot', summary);
    speak(summary, true);
  }

  function readPageTables() {
    var tables = mainContainer().querySelectorAll('table');
    if (!tables.length) {
      speak('Aucun tableau détecté sur cette page.', true);
      return;
    }
    var out = [];
    tables.forEach(function (tbl, tIdx) {
      if (!isVisible(tbl)) return;
      var headers = [];
      tbl.querySelectorAll('thead th').forEach(function (th) {
        headers.push((th.innerText || '').trim());
      });
      var rows = tbl.querySelectorAll('tbody tr');
      out.push('Tableau ' + (tIdx + 1) + ', ' + rows.length + ' ligne(s).');
      rows.forEach(function (tr, rIdx) {
        if (rIdx >= 8) return;
        var cells = [];
        tr.querySelectorAll('td').forEach(function (td, cIdx) {
          var v = (td.innerText || '').replace(/\s+/g, ' ').trim();
          if (v) cells.push((headers[cIdx] ? headers[cIdx] + ' : ' : '') + v);
        });
        if (cells.length) out.push('Ligne ' + (rIdx + 1) + ' : ' + cells.join(', ') + '.');
      });
    });
    var msg = out.join(' ');
    appendTranscript('bot', msg);
    speak(msg, true);
  }

  function readPageForms() {
    var container = mainContainer();
    var fields = [];
    container.querySelectorAll('input, select, textarea').forEach(function (el) {
      if (el.closest('#mxVoiceRoot, #mxAiRoot') || el.type === 'hidden') return;
      if (!isVisible(el)) return;
      var lbl = fieldLabel(el);
      var val = el.type === 'checkbox' ? (el.checked ? 'coché' : 'non coché') : (el.value || 'vide');
      fields.push(lbl + ' (' + val + ')');
    });
    var msg = fields.length
      ? 'Champs du formulaire : ' + fields.join(', ') + '. Dites « remplir formulaire » pour être guidé champ par champ, ou « remplir [champ] avec [valeur] ».'
      : 'Aucun champ de formulaire détecté sur cette page.';
    appendTranscript('bot', msg);
    speak(msg, true);
  }

  function clickElementByText(targetName) {
    var q = normalizeText(targetName);
    if (!q) return false;
    var candidates = document.querySelectorAll('a[href], button:not([disabled]), summary, [role="button"], [role="tab"]');
    for (var i = 0; i < candidates.length; i++) {
      var el = candidates[i];
      if (el.closest('#mxVoiceRoot')) continue;
      if (!isVisible(el)) continue;
      var label = normalizeText(el.getAttribute('aria-label') || el.innerText || '');
      if (label && (label === q || label.indexOf(q) !== -1)) {
        speak('Activation de ' + (el.innerText || el.getAttribute('aria-label') || targetName), true);
        el.focus();
        el.click();
        return true;
      }
    }
    return false;
  }

  function setInputValueSmart(el, valueText) {
    if (!el) return false;
    if (el.tagName === 'SELECT') {
      var q = normalizeText(valueText);
      var num = parseInt(q, 10);
      if (!isNaN(num) && num >= 1 && num <= el.options.length) {
        var optIdx = el.options[0].value === '' ? num : (num - 1);
        if (el.options[optIdx]) {
          el.selectedIndex = optIdx;
          el.dispatchEvent(new Event('change', { bubbles: true }));
          return el.options[optIdx].text;
        }
      }
      for (var j = 0; j < el.options.length; j++) {
        var oText = normalizeText(el.options[j].text);
        var oVal = normalizeText(el.options[j].value);
        if ((oText && oText.indexOf(q) !== -1) || (oVal && oVal === q)) {
          el.selectedIndex = j;
          el.dispatchEvent(new Event('change', { bubbles: true }));
          return el.options[j].text;
        }
      }
      return false;
    }
    if (el.type === 'checkbox') {
      var vNorm = normalizeText(valueText);
      el.checked = (vNorm === 'oui' || vNorm === 'cocher' || vNorm === 'vrai' || vNorm === '1' || vNorm === 'activer');
      el.dispatchEvent(new Event('change', { bubbles: true }));
      return el.checked ? 'coché' : 'non coché';
    }
    el.focus();
    el.value = valueText;
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
    return valueText;
  }

  function fillFieldByVoice(fieldQuery, valueText) {
    var fq = normalizeText(fieldQuery);
    if (!fq) return false;
    var inputs = mainContainer().querySelectorAll('input:not([type="hidden"]):not([type="submit"]), textarea, select');
    for (var i = 0; i < inputs.length; i++) {
      var el = inputs[i];
      if (el.closest('#mxVoiceRoot, #mxAiRoot') || !isVisible(el)) continue;
      var lbl = fieldLabel(el);
      var hay = normalizeText(lbl + ' ' + (el.getAttribute('placeholder') || '') + ' ' + (el.name || ''));
      if (hay && hay.indexOf(fq) !== -1) {
        var applied = setInputValueSmart(el, valueText);
        if (applied !== false) {
          speak('Champ ' + lbl + ' défini à ' + applied, true);
          return true;
        }
      }
    }
    return false;
  }

  // =========================================================================
  // UNIVERSAL GUIDED FORM FILLER (works on ANY page form in the website)
  // =========================================================================
  function startDomFormWizard() {
    var targetForm = (highlightedEl && highlightedEl.closest('form')) || mainContainer().querySelector('form');
    if (!targetForm || targetForm.closest('#mxVoiceRoot, #mxAiRoot')) {
      speak('Aucun formulaire détecté sur cette page.', true);
      return;
    }
    var fields = [];
    targetForm.querySelectorAll('input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea').forEach(function (el) {
      if (isVisible(el) && !el.disabled) fields.push(el);
    });
    if (!fields.length) {
      speak('Ce formulaire ne contient aucun champ modifiable.', true);
      return;
    }

    if (panel) panel.hidden = false;
    activeSession = {
      kind: 'dom_form',
      form: targetForm,
      fields: fields,
      step: 0,
      confirmingSubmit: false,
      askCurrent: function () {
        if (activeSession.confirmingSubmit) {
          var qSub = 'Tous les champs sont remplis. Dites « envoyer » pour valider le formulaire, ou « annuler » pour arrêter.';
          appendTranscript('bot', qSub);
          speak(qSub, true);
          return;
        }
        var el = activeSession.fields[activeSession.step];
        el.focus();
        var prompt = 'Champ ' + (activeSession.step + 1) + ' sur ' + activeSession.fields.length + ' : ' + fieldLabel(el) + '. ';
        if (el.tagName === 'SELECT') {
          var opts = [];
          for (var i = 0; i < el.options.length && i < 8; i++) {
            if (el.options[i].value !== '') opts.push((i) + ' : ' + el.options[i].text);
          }
          if (opts.length) prompt += 'Choix : ' + opts.join(', ') + '. ';
        } else if (el.type === 'checkbox') {
          prompt += 'Dites oui ou non. ';
        }
        prompt += 'Dites la valeur, ou « passer » pour garder.';
        appendTranscript('bot', prompt);
        speak(prompt, true);
      },
      handleAnswer: function (ans) {
        var norm = normalizeText(ans);
        if (activeSession.confirmingSubmit) {
          if (norm === 'oui' || norm === 'envoyer' || norm === 'valider' || norm === 'confirmer') {
            var f = activeSession.form;
            activeSession = null;
            speak('Envoi du formulaire en cours.', true);
            f.requestSubmit ? f.requestSubmit() : f.submit();
          } else {
            activeSession = null;
            speak('Formulaire complété mais non envoyé.', true);
          }
          return;
        }
        if (norm !== 'passer' && norm !== 'garder' && norm !== 'suivant') {
          var el = activeSession.fields[activeSession.step];
          var applied = setInputValueSmart(el, ans);
          if (applied === false) {
            speak('Option non reconnue pour ' + fieldLabel(el) + '. Réessayez ou dites passer.', true);
            return;
          }
        }
        activeSession.step++;
        if (activeSession.step >= activeSession.fields.length) {
          activeSession.confirmingSubmit = true;
        }
        activeSession.askCurrent();
      }
    };
    activeSession.askCurrent();
  }

  // =========================================================================
  // MULTI-STEP GUIDED VOICE WIZARDS (Group, Post, Comment, Dossier, Antecedent, Glycemie, RDV)
  // =========================================================================
  function parseNaturalDate(ans) {
    var norm = normalizeText(ans);
    if (norm === 'aujourd hui' || norm === 'aujourdhui') return new Date().toISOString().slice(0, 10);
    if (norm === 'demain') {
      var d = new Date(Date.now() + 86400000);
      return d.toISOString().slice(0, 10);
    }
    if (norm === 'apres demain' || norm === 'apres-demain') {
      var d2 = new Date(Date.now() + 2 * 86400000);
      return d2.toISOString().slice(0, 10);
    }
    var m = ans.match(/\d{4}-\d{2}-\d{2}/);
    if (m) return m[0];
    var mFr = ans.match(/^(\d{1,2})[\/\-\s](\d{1,2})[\/\-\s](\d{4})$/);
    if (mFr) {
      return mFr[3] + '-' + ('0' + mFr[2]).slice(-2) + '-' + ('0' + mFr[1]).slice(-2);
    }
    return ans.trim();
  }

  function parseNaturalTime(ans) {
    var m = ans.match(/(\d{1,2})\s*(?:h|:)\s*(\d{2})?/i);
    if (m) {
      return ('0' + m[1]).slice(-2) + ':' + (m[2] ? ('0' + m[2]).slice(-2) : '00');
    }
    return ans.trim();
  }

  function pickFromList(ans, items, labelFn) {
    var norm = normalizeText(ans);
    var num = parseInt(norm, 10);
    if (!isNaN(num) && num >= 1 && num <= items.length) {
      return items[num - 1];
    }
    for (var i = 0; i < items.length; i++) {
      if (normalizeText(labelFn(items[i])).indexOf(norm) !== -1) {
        return items[i];
      }
    }
    return null;
  }

  function submitWizardAction(actionName, payload) {
    setStatus('Enregistrement en cours...');
    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('voice_action', actionName);
    Object.keys(payload).forEach(function (k) {
      fd.append(k, payload[k] === null || payload[k] === undefined ? '' : String(payload[k]));
    });

    fetch('index.php?page=voice&action=performAction', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.csrf) csrf = data.csrf;
        if (!data || !data.ok) {
          var err = (data && data.error) ? data.error : 'Erreur de validation.';
          appendTranscript('bot', 'Erreur : ' + err);
          setError(err);
          return;
        }
        var reply = data.spoken_reply || 'Action enregistrée avec succès.';
        appendTranscript('bot', reply);
        setStatus('Action enregistrée');
        speak(reply, true);
        if (data.navigate_url && currentPage !== 'voice') {
          setTimeout(function () {
            window.location.href = data.navigate_url;
          }, 2600);
        } else if (currentPage === 'voice') {
          setTimeout(function () {
            window.location.reload();
          }, 2400);
        }
      })
      .catch(function () {
        setError('Erreur réseau lors de l’envoi.');
      });
  }

  function buildWizardSteps(wizardName, ctx) {
    if (wizardName === 'create_group') {
      return [
        { key: 'nom', ask: 'Création d’un groupe. Quel est le nom du groupe (3 à 50 caractères) ?' },
        { key: 'description', ask: 'Quelle est la description du groupe (au moins 10 caractères) ?' },
        { key: 'regles', ask: 'Quelles sont les règles du groupe (au moins 10 caractères) ?' }
      ];
    }
    if (wizardName === 'publish_post') {
      var myGroups = (ctx.groups || []).filter(function (g) { return Number(g.est_membre) === 1; });
      if (!myGroups.length) {
        return { error: 'Vous n’êtes membre d’aucun groupe pour publier. Dites « créer un groupe » d’abord.' };
      }
      var gListTxt = myGroups.slice(0, 6).map(function (g, i) { return (i + 1) + ' : ' + g.nom; }).join(', ');
      return [
        {
          key: 'groupe_id',
          ask: 'Dans quel groupe voulez-vous publier ? ' + gListTxt + '. Dites le numéro ou le nom.',
          transform: function (ans) {
            var g = pickFromList(ans, myGroups, function (x) { return x.nom; });
            return g ? g.id : null;
          },
          retry: 'Groupe non reconnu. Dites un numéro entre 1 et ' + myGroups.length + '.'
        },
        { key: 'titre', ask: 'Quel est le titre de la publication (5 à 150 caractères) ?' },
        { key: 'contenu', ask: 'Quel est le contenu de votre publication (au moins 10 caractères) ?' },
        {
          key: 'categorie',
          ask: 'Quelle catégorie : Diabète, Nutrition, Sport, Bien-être, Prévention ou Autre ?',
          transform: function (ans) {
            var cats = ['Diabète', 'Nutrition', 'Sport', 'Bien-être', 'Prévention', 'Autre'];
            var m = pickFromList(ans, cats, function (x) { return x; });
            return m || 'Diabète';
          }
        },
        {
          key: 'type_publication',
          ask: 'Quel type de publication : question, experience ou conseil ?',
          transform: function (ans) {
            var types = ['question', 'experience', 'conseil'];
            var m = pickFromList(ans, types, function (x) { return x; });
            return m || 'question';
          }
        }
      ];
    }
    if (wizardName === 'add_comment') {
      var posts = ctx.posts || [];
      if (!posts.length) {
        return { error: 'Aucune publication disponible dans vos groupes pour commenter.' };
      }
      var pListTxt = posts.slice(0, 6).map(function (p, i) { return (i + 1) + ' : ' + p.titre; }).join(', ');
      return [
        {
          key: 'id_publication',
          ask: 'Sur quelle publication voulez-vous commenter ? ' + pListTxt + '. Dites le numéro.',
          transform: function (ans) {
            var p = pickFromList(ans, posts, function (x) { return x.titre; });
            return p ? p.id : null;
          },
          retry: 'Publication non reconnue. Dites un numéro entre 1 et ' + posts.length + '.'
        },
        { key: 'contenu', ask: 'Quel est votre commentaire ?' }
      ];
    }
    if (wizardName === 'add_antecedent') {
      return [
        {
          key: 'type',
          ask: 'Ajout d’un antécédent médical. Quel type : 1 maladie chronique, 2 chirurgie, 3 hospitalisation, 4 familial, ou 5 autre ?',
          transform: function (ans) {
            var map = ['maladie_chronique', 'chirurgie', 'hospitalisation', 'familial', 'autre'];
            var labels = ['maladie chronique', 'chirurgie', 'hospitalisation', 'familial', 'autre'];
            var n = normalizeText(ans);
            var num = parseInt(n, 10);
            if (!isNaN(num) && num >= 1 && num <= 5) return map[num - 1];
            for (var i = 0; i < labels.length; i++) {
              if (n.indexOf(labels[i]) !== -1) return map[i];
            }
            return 'autre';
          }
        },
        { key: 'titre', ask: 'Quel est le titre de cet antécédent ?' },
        {
          key: 'date_evenement',
          ask: 'Quelle est la date (ex : 2024-05-10, aujourd’hui, ou dites aucune) ?',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n === 'aucune' || n === 'aucun' || n === 'passer') return '';
            return parseNaturalDate(ans);
          }
        },
        {
          key: 'description',
          ask: 'Ajoutez une description ou dites aucune.',
          transform: function (ans) {
            var n = normalizeText(ans);
            return (n === 'aucune' || n === 'aucun' || n === 'passer') ? '' : ans;
          }
        }
      ];
    }
    if (wizardName === 'save_dossier') {
      var cur = ctx.dossier || {};
      return [
        {
          key: 'groupe_sanguin',
          ask: 'Modification du dossier médical. Groupe sanguin actuel : ' + (cur.groupe_sanguin || 'vide') + '. Dites votre groupe (ex A+, O-) ou dites garder.',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n === 'garder' || n === 'passer') return cur.groupe_sanguin || '';
            return ans.toUpperCase().replace(/\s+/g, '').replace('POSITIF', '+').replace('NEGATIF', '-');
          }
        },
        {
          key: 'taille_cm',
          ask: 'Taille en centimètres (actuel : ' + (cur.taille_cm || 'vide') + '). Dites un nombre ou garder.',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n === 'garder' || n === 'passer') return cur.taille_cm || '';
            var m = ans.match(/\d+/);
            return m ? m[0] : ans;
          }
        },
        {
          key: 'poids_kg',
          ask: 'Poids en kilogrammes (actuel : ' + (cur.poids_kg || 'vide') + '). Dites un nombre ou garder.',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n === 'garder' || n === 'passer') return cur.poids_kg || '';
            var m = ans.replace(',', '.').match(/\d+(?:\.\d+)?/);
            return m ? m[0] : ans;
          }
        },
        {
          key: 'allergies',
          ask: 'Allergies (actuel : ' + (cur.allergies || 'aucune') + '). Dites vos allergies ou garder.',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n === 'garder' || n === 'passer') return cur.allergies || '';
            return (n === 'aucune' || n === 'aucun') ? '' : ans;
          }
        },
        {
          key: 'traitements_en_cours',
          ask: 'Traitements en cours (actuel : ' + (cur.traitements_en_cours || 'aucun') + '). Dites vos traitements ou garder.',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n === 'garder' || n === 'passer') return cur.traitements_en_cours || '';
            return (n === 'aucun' || n === 'aucune') ? '' : ans;
          }
        },
        {
          key: 'medecin_traitant',
          ask: 'Médecin traitant (actuel : ' + (cur.medecin_traitant || 'vide') + '). Dites le nom ou garder.',
          transform: function (ans) {
            var n = normalizeText(ans);
            return (n === 'garder' || n === 'passer') ? (cur.medecin_traitant || '') : ans;
          }
        }
      ];
    }
    if (wizardName === 'create_glycemie_carnet') {
      var fullName = ((state.prenom || '') + ' ' + (state.nom || '')).trim() || 'Patient MediX';
      return [
        {
          key: 'patient_nom',
          ask: 'Création d’un carnet glycémique. Pour quel nom de patient ? Dites « moi » pour ' + fullName + '.',
          transform: function (ans) {
            var n = normalizeText(ans);
            return (n === 'moi' || n === 'moi meme' || n === 'mon nom') ? fullName : ans;
          }
        },
        {
          key: 'type_diabete',
          ask: 'Quel type de diabète : Type 1, Type 2, ou Gestationnel ?',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n.indexOf('1') !== -1 || n.indexOf('un') !== -1) return 'Type 1';
            if (n.indexOf('gest') !== -1) return 'Gestationnel';
            return 'Type 2';
          }
        },
        {
          key: 'objectif_min',
          ask: 'Objectif minimum en grammes par litre (ex 0.70, ou dites defaut) ?',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n === 'defaut' || n === 'standard') return '0.70';
            var m = ans.replace(',', '.').match(/\d+(?:\.\d+)?/);
            return m ? m[0] : ans;
          }
        },
        {
          key: 'objectif_max',
          ask: 'Objectif maximum en grammes par litre (ex 1.20, ou dites defaut) ?',
          transform: function (ans) {
            var n = normalizeText(ans);
            if (n === 'defaut' || n === 'standard') return '1.20';
            var m = ans.replace(',', '.').match(/\d+(?:\.\d+)?/);
            return m ? m[0] : ans;
          }
        },
        {
          key: 'remarques',
          ask: 'Remarques médicales (ou dites aucune) ?',
          transform: function (ans) {
            var n = normalizeText(ans);
            return (n === 'aucune' || n === 'aucun' || n === 'passer') ? '' : ans;
          }
        }
      ];
    }
    if (wizardName === 'book_rdv') {
      var docs = ctx.doctors || [];
      if (!docs.length) {
        return { error: 'Aucun médecin actif trouvé dans la plateforme.' };
      }
      var docTxt = docs.slice(0, 6).map(function (d, i) {
        return (i + 1) + ' : Docteur ' + d.prenom + ' ' + d.nom + ' (' + d.specialite + ')';
      }).join(', ');
      return [
        {
          key: 'medecin_id',
          ask: 'Prise de rendez-vous. Choisissez un médecin : ' + docTxt + '. Dites le numéro ou le nom.',
          transform: function (ans) {
            var d = pickFromList(ans, docs, function (x) { return x.prenom + ' ' + x.nom + ' ' + x.specialite; });
            return d ? d.id : null;
          },
          retry: 'Médecin non reconnu. Dites un numéro entre 1 et ' + docs.length + '.'
        },
        {
          key: 'date',
          ask: 'Pour quelle date ? (ex : demain, ou AAAA-MM-JJ)',
          transform: parseNaturalDate
        },
        {
          key: 'heure',
          ask: 'À quelle heure ? Créneaux possibles : 09:00, 10:00, 11:00, 14:00, 15:00, 16:00.',
          transform: parseNaturalTime
        },
        { key: 'motif', ask: 'Quel est le motif de la consultation (au moins 5 caractères) ?' }
      ];
    }
    return { error: 'Assistant introuvable.' };
  }

  function stopChatbotTyping() {
    if (chatbotTypeTimer) {
      clearInterval(chatbotTypeTimer);
      chatbotTypeTimer = null;
    }
  }

  function openChatbot(silent) {
    var aiPanel = document.getElementById('mxAiPanel');
    var aiFab = document.getElementById('mxAiFab');
    if (!aiPanel || !aiFab) {
      var unavailable = 'Le chatbot n’est pas disponible sur cette page.';
      appendTranscript('bot', unavailable);
      setStatus(unavailable);
      speak(unavailable, true);
      return false;
    }
    if (aiPanel.hidden) {
      aiFab.click();
    } else {
      var aiInput = document.getElementById('mxAiInput');
      if (aiInput) aiInput.focus();
    }
    if (!silent) {
      var msg = 'Ouverture du chatbot MediX Health IA.';
      appendTranscript('bot', msg);
      setStatus('Chatbot ouvert');
      speak(msg, true);
    }
    return true;
  }

  function closeChatbot() {
    stopChatbotTyping();
    var aiPanel = document.getElementById('mxAiPanel');
    var aiClose = document.getElementById('mxAiClose');
    var aiFab = document.getElementById('mxAiFab');
    if (!aiPanel) {
      var unavailable = 'Le chatbot n’est pas disponible sur cette page.';
      appendTranscript('bot', unavailable);
      setStatus(unavailable);
      speak(unavailable, true);
      return false;
    }
    if (!aiPanel.hidden) {
      if (aiClose) aiClose.click();
      else if (aiFab) aiFab.click();
    }
    var msg = 'Chatbot fermé.';
    appendTranscript('bot', msg);
    setStatus('Chatbot fermé');
    speak(msg, true);
    return true;
  }

  function typeInChatbot(rawText) {
    stopChatbotTyping();
    var clean = String(rawText || '').replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '').trim();
    if (!clean) {
      var emptyMsg = 'Veuillez indiquer le texte à écrire dans le chatbot.';
      appendTranscript('bot', emptyMsg);
      setError(emptyMsg);
      return false;
    }
    if (clean.length > 1000) {
      var longMsg = 'Le message ne doit pas dépasser 1000 caractères.';
      appendTranscript('bot', longMsg);
      setError(longMsg);
      return false;
    }
    if (!openChatbot(true)) {
      return false;
    }
    var aiInput = document.getElementById('mxAiInput');
    if (!aiInput) {
      var noInput = 'Champ de saisie du chatbot introuvable.';
      appendTranscript('bot', noInput);
      setError(noInput);
      return false;
    }

    aiInput.focus();
    aiInput.value = '';
    aiInput.dispatchEvent(new Event('input', { bubbles: true }));

    var confirmMsg = 'J’écris dans le chatbot.';
    appendTranscript('bot', confirmMsg);
    setStatus('Écriture en direct dans le chatbot...');
    speak(confirmMsg, true);

    var idx = 0;
    var stepDelay = clean.length > 120 ? 15 : 40;
    chatbotTypeTimer = setInterval(function () {
      if (idx >= clean.length) {
        stopChatbotTyping();
        aiInput.focus();
        setStatus('Texte écrit dans le chatbot');
        return;
      }
      aiInput.value += clean.charAt(idx);
      idx++;
      aiInput.scrollTop = aiInput.scrollHeight;
      aiInput.dispatchEvent(new Event('input', { bubbles: true }));
    }, stepDelay);

    return true;
  }

  function startVoiceWizard(wizardName) {
    if (panel) panel.hidden = false;
    setStatus('Chargement des données...');
    fetch('index.php?page=voice&action=context')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.ok) {
          speak('Impossible de charger vos informations.', true);
          return;
        }
        if (data.csrf) csrf = data.csrf;
        var ctx = data.context || {};
        var steps = buildWizardSteps(wizardName, ctx);
        if (steps.error) {
          appendTranscript('bot', steps.error);
          speak(steps.error, true);
          return;
        }

        var payload = {};
        if (wizardName === 'save_dossier' && ctx.dossier) {
          payload.date_naissance = ctx.dossier.date_naissance || '';
          payload.sexe = ctx.dossier.sexe || '';
          payload.telephone = ctx.dossier.telephone || '';
          payload.profession = ctx.dossier.profession || '';
          payload.contact_urgence_nom = ctx.dossier.contact_urgence_nom || '';
          payload.contact_urgence_tel = ctx.dossier.contact_urgence_tel || '';
          payload.numero_assurance = ctx.dossier.numero_assurance || '';
        }

        activeSession = {
          kind: 'wizard',
          name: wizardName,
          steps: steps,
          step: 0,
          payload: payload,
          askCurrent: function () {
            var q = activeSession.steps[activeSession.step].ask;
            appendTranscript('bot', q);
            setStatus('Assistant guidé (' + (activeSession.step + 1) + '/' + activeSession.steps.length + ')');
            speak(q, true);
          },
          handleAnswer: function (ans) {
            var st = activeSession.steps[activeSession.step];
            var val = st.transform ? st.transform(ans) : ans.trim();
            if (val === null || val === undefined) {
              var retryMsg = st.retry || 'Réponse invalide. Veuillez réessayer.';
              appendTranscript('bot', retryMsg);
              speak(retryMsg, true);
              return;
            }
            activeSession.payload[st.key] = val;
            activeSession.step++;
            if (activeSession.step >= activeSession.steps.length) {
              var nameToRun = activeSession.name;
              var finalPayload = activeSession.payload;
              activeSession = null;
              submitWizardAction(nameToRun, finalPayload);
            } else {
              activeSession.askCurrent();
            }
          }
        };
        activeSession.askCurrent();
      })
      .catch(function () {
        speak('Erreur de connexion au serveur vocal.', true);
      });
  }

  function saveStatePreference(patch) {
    Object.keys(patch).forEach(function (k) { state[k] = patch[k]; });
    syncAutoButton();
    applyContrastMode(state.modeContraste);

    try {
      localStorage.setItem('mxv_prefs', JSON.stringify({
        lectureAuto: state.lectureAuto,
        vitesse: state.vitesse,
        modeContraste: state.modeContraste
      }));
    } catch (e) {}

    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('nom', state.nom || 'Utilisateur');
    fd.append('prenom', state.prenom || 'MediX');
    fd.append('langue', state.langue);
    fd.append('vitesse', String(state.vitesse));
    fd.append('tonalite', String(state.tonalite));
    fd.append('mode_contraste', state.modeContraste);
    fd.append('lecture_auto', state.lectureAuto ? '1' : '0');
    fd.append('confirmation_vocale', state.confirmationVocale ? '1' : '0');

    fetch('index.php?page=voice&action=savePreferences', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d && d.csrf) csrf = d.csrf; })
      .catch(function () {});
  }

  function handleLocalCommand(raw) {
    var norm = normalizeText(raw);
    if (!norm) return false;

    if (norm === 'stop' || norm === 'arreter' || norm === 'arreter la lecture' || norm === 'silence' || norm === 'tais toi') {
      stopSpeaking(false);
      appendTranscript('bot', 'Lecture arrêtée.');
      return true;
    }
    if (norm === 'repeter' || norm === 'repete') {
      if (activeSession) activeSession.askCurrent();
      else if (lastSpoken) speak(lastSpoken, true);
      else readCurrentPage();
      return true;
    }
    if (norm === 'annuler') {
      if (activeSession) {
        activeSession = null;
        appendTranscript('bot', 'Opération annulée.');
        speak('Opération annulée.', true);
        return true;
      }
    }

    // Active multi-step dialogue intercepts the user's answer
    if (activeSession) {
      activeSession.handleAnswer(raw);
      return true;
    }

    // Health AI Chatbot widget controls (write, close, open)
    var writeChatbotMatch = raw.match(/^(?:ecrire|écrire|ecris|écris|taper|tape|write|type)\s+(?:dans|in)\s+(?:the\s+|le\s+|la\s+|l['’]\s*)?(?:chat\s*bot)[\s,:]+([\s\S]+)$/i);
    if (writeChatbotMatch) {
      typeInChatbot(writeChatbotMatch[1]);
      return true;
    }
    if (/\b(?:close|fermer|ferme|masquer|masque|quitter|quitte|hide)\s+(?:the\s+|le\s+|la\s+|l\s*)?(?:chat\s*bot)\b/.test(norm)) {
      closeChatbot();
      return true;
    }
    if (/\b(?:open|ouvrir|ouvre|afficher|affiche|lancer|lance)\s+(?:the\s+|le\s+|la\s+|l\s*)?(?:chat\s*bot)\b/.test(norm)
        || norm === 'chatbot'
        || norm === 'chat bot') {
      openChatbot(false);
      return true;
    }

    // Guided Action Wizards (callable from anywhere)
    if (norm.indexOf('creer un groupe') !== -1 || norm.indexOf('nouveau groupe') !== -1) {
      startVoiceWizard('create_group');
      return true;
    }
    if (norm.indexOf('publier un post') !== -1 || norm.indexOf('nouveau post') !== -1 || norm.indexOf('publier une publication') !== -1 || norm.indexOf('creer un post') !== -1) {
      startVoiceWizard('publish_post');
      return true;
    }
    if (norm.indexOf('ajouter un commentaire') !== -1 || norm.indexOf('commenter') !== -1) {
      startVoiceWizard('add_comment');
      return true;
    }
    if (norm.indexOf('ajouter un antecedent') !== -1 || norm.indexOf('ajouter antecedent') !== -1 || norm.indexOf('nouvel antecedent') !== -1) {
      startVoiceWizard('add_antecedent');
      return true;
    }
    if (norm.indexOf('modifier dossier') !== -1 || norm.indexOf('modifier mon dossier') !== -1 || norm.indexOf('editer dossier') !== -1) {
      startVoiceWizard('save_dossier');
      return true;
    }
    if (norm.indexOf('creer un carnet') !== -1 || norm.indexOf('faire un carnet') !== -1 || norm.indexOf('nouveau carnet') !== -1) {
      startVoiceWizard('create_glycemie_carnet');
      return true;
    }
    if (norm.indexOf('prendre un rendez') !== -1 || norm.indexOf('prendre rendez') !== -1 || norm.indexOf('reserver un rendez') !== -1 || norm.indexOf('nouveau rendez') !== -1) {
      startVoiceWizard('book_rdv');
      return true;
    }

    // Universal DOM Element Access
    if (norm === 'suivant' || norm === 'element suivant') {
      moveElementCursor(1);
      return true;
    }
    if (norm === 'precedent' || norm === 'element precedent') {
      moveElementCursor(-1);
      return true;
    }
    if (norm === 'activer' || norm === 'selectionner') {
      activateCurrentElement();
      return true;
    }
    if (norm === 'remplir formulaire' || norm === 'assistant formulaire') {
      startDomFormWizard();
      return true;
    }
    if (norm === 'lire' || norm === 'lire la page' || norm === 'lis la page' || norm === 'lecture') {
      readCurrentPage();
      return true;
    }
    if (norm === 'lire les liens' || norm === 'lister les liens' || norm === 'lire les boutons' || norm === 'lister les elements') {
      readPageLinks();
      return true;
    }
    if (norm === 'lire le tableau' || norm === 'lire les tableaux') {
      readPageTables();
      return true;
    }
    if (norm === 'lire les formulaires' || norm === 'lire les champs' || norm === 'formulaires') {
      readPageForms();
      return true;
    }
    if (norm === 'retour' || norm === 'page precedente') {
      speak('Retour à la page précédente.', true);
      setTimeout(function () { window.history.back(); }, 600);
      return true;
    }
    if (norm === 'descendre' || norm === 'bas' || norm === 'defiler vers le bas') {
      window.scrollBy({ top: Math.round(window.innerHeight * 0.7), behavior: 'smooth' });
      speak('Défilement vers le bas.', true);
      return true;
    }
    if (norm === 'monter' || norm === 'haut' || norm === 'haut de page') {
      window.scrollBy({ top: -Math.round(window.innerHeight * 0.7), behavior: 'smooth' });
      speak('Défilement vers le haut.', true);
      return true;
    }
    if (norm === 'plus vite' || norm === 'accelerer') {
      var faster = Math.min(2.0, Math.round((Number(state.vitesse) + 0.2) * 10) / 10);
      saveStatePreference({ vitesse: faster });
      speak('Vitesse augmentée à ' + faster + '.', true);
      return true;
    }
    if (norm === 'moins vite' || norm === 'ralentir') {
      var slower = Math.max(0.5, Math.round((Number(state.vitesse) - 0.2) * 10) / 10);
      saveStatePreference({ vitesse: slower });
      speak('Vitesse réduite à ' + slower + '.', true);
      return true;
    }
    if (norm.indexOf('activer lecture automatique') !== -1 || norm === 'lecture automatique on') {
      saveStatePreference({ lectureAuto: true });
      speak('Lecture automatique activée.', true);
      return true;
    }
    if (norm.indexOf('desactiver lecture automatique') !== -1 || norm === 'lecture automatique off') {
      saveStatePreference({ lectureAuto: false });
      speak('Lecture automatique désactivée.', true);
      return true;
    }
    if (norm.indexOf('haut contraste') !== -1) {
      var nextContrast = state.modeContraste === 'haut_contraste' ? 'normal' : 'haut_contraste';
      saveStatePreference({ modeContraste: nextContrast });
      speak(nextContrast === 'haut_contraste' ? 'Mode haut contraste activé.' : 'Contraste normal rétabli.', true);
      return true;
    }
    if (norm === 'mode sombre' || norm === 'mode clair') {
      var themeBtn = document.getElementById('themeToggle');
      if (themeBtn) {
        themeBtn.click();
        speak('Thème modifié.', true);
        return true;
      }
    }
    if (norm === 'envoyer formulaire' || norm === 'valider formulaire' || norm === 'soumettre') {
      var targetForm = (highlightedEl && highlightedEl.closest('form')) || mainContainer().querySelector('form');
      if (targetForm) {
        speak('Envoi du formulaire en cours.', true);
        targetForm.requestSubmit ? targetForm.requestSubmit() : targetForm.submit();
        return true;
      }
    }

    var linkNumMatch = norm.match(/^(?:ouvrir|cliquer|element)\s+(?:lien\s+)?(\d+)$/);
    if (linkNumMatch) {
      var idx = parseInt(linkNumMatch[1], 10) - 1;
      if (lastLinksList[idx] && lastLinksList[idx].el) {
        speak('Ouverture de ' + lastLinksList[idx].label, true);
        lastLinksList[idx].el.click();
      } else {
        speak('Élément numéro ' + (idx + 1) + ' introuvable. Dites lire les liens d’abord.', true);
      }
      return true;
    }

    var fillMatch = raw.match(/^(?:remplir|écrire|ecrire)\s+(.+?)\s+avec\s+(.+)$/i);
    if (fillMatch) {
      if (fillFieldByVoice(fillMatch[1], fillMatch[2])) return true;
      speak('Champ ' + fillMatch[1] + ' introuvable sur cette page.', true);
      return true;
    }

    var clickMatch = norm.match(/^(?:cliquer sur|cliquer|appuyer sur)\s+(.+)$/);
    if (clickMatch) {
      if (clickElementByText(clickMatch[1])) return true;
    }

    return false;
  }

  function validateCommand(text) {
    var clean = String(text || '').replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '').trim();
    if (!clean) return { ok: false, error: 'Veuillez prononcer ou saisir une commande.' };
    if (clean.length < 2 && !activeSession) return { ok: false, error: 'La commande doit contenir au moins 2 caractères.' };
    if (clean.length > 500) return { ok: false, error: 'La commande ne doit pas dépasser 500 caractères.' };
    return { ok: true, value: clean };
  }

  function executeCommand(rawText) {
    var check = validateCommand(rawText);
    if (!check.ok) {
      setError(check.error);
      return;
    }
    setError('');
    var text = check.value;
    appendTranscript('user', text);

    if (handleLocalCommand(text)) {
      return;
    }

    setStatus('Traitement de votre demande...');
    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('commande', text);
    fd.append('current_page', currentPage);
    fd.append('page_title', document.title || '');

    fetch('index.php?page=voice&action=execute', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.csrf) csrf = data.csrf;
        if (!data || !data.ok) {
          var errMsg = (data && data.error) ? data.error : 'Commande non exécutée.';
          setError(errMsg);
          return;
        }
        var reply = data.spoken_reply || 'Commande exécutée.';
        appendTranscript('bot', reply);
        setStatus('Réponse prête');
        speak(reply, true);

        if (data.action_type === 'navigation' && data.target) {
          setTimeout(function () {
            window.location.href = data.target;
          }, 1100);
        } else if (data.action_type === 'interaction' && data.target === 'open_chatbot') {
          openChatbot(false);
        } else if (data.action_type === 'interaction' && data.target === 'close_chatbot') {
          closeChatbot();
        } else if (data.action_type === 'interaction' && data.target && data.target.indexOf('type_chatbot:') === 0) {
          typeInChatbot(data.target.slice(13));
        } else if (data.action_type === 'interaction' && data.target && data.target.indexOf('wizard:') === 0) {
          startVoiceWizard(data.target.slice(7));
        } else if (data.action_type === 'lecture') {
          if (data.target === 'read_page') readCurrentPage();
          else if (data.target === 'read_links') readPageLinks();
          else if (data.target === 'read_forms') readPageForms();
          else if (data.target === 'stop') stopSpeaking(false);
        } else if (data.action_type === 'theme' && data.target) {
          saveStatePreference({ modeContraste: data.target });
        }
      })
      .catch(function () {
        setError('Impossible de joindre le serveur vocal.');
      });
  }

  function startOrStopListening() {
    if (!SpeechRec) {
      var noMicMsg = 'La reconnaissance vocale micro n’est pas supportée par ce navigateur. Utilisez la zone de saisie ou Chrome/Edge.';
      setError(noMicMsg);
      if (panel) panel.hidden = false;
      if (input) input.focus();
      return;
    }

    if (isListening && recognition) {
      recognition.stop();
      return;
    }

    stopSpeaking(false);
    recognition = new SpeechRec();
    recognition.lang = state.langue || 'fr-FR';
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;

    recognition.onstart = function () {
      isListening = true;
      if (micBtn) {
        micBtn.classList.add('is-listening');
        micBtn.setAttribute('aria-pressed', 'true');
      }
      playTone(660, 110);
      setStatus('Écoute en cours… Parlez maintenant');
    };

    recognition.onresult = function (ev) {
      var spoken = '';
      if (ev.results && ev.results[0] && ev.results[0][0]) {
        spoken = ev.results[0][0].transcript || '';
      }
      if (spoken) {
        if (input) input.value = spoken;
        executeCommand(spoken);
      }
    };

    recognition.onerror = function (ev) {
      var msg = ev.error === 'not-allowed'
        ? 'Accès au microphone refusé. Autorisez le microphone dans votre navigateur.'
        : 'Aucune voix détectée. Réessayez.';
      setError(msg);
    };

    recognition.onend = function () {
      isListening = false;
      if (micBtn) {
        micBtn.classList.remove('is-listening');
        micBtn.setAttribute('aria-pressed', 'false');
      }
      playTone(440, 80);
      setStatus('Prêt · Alt+V parler · Alt+R lire');
    };

    try {
      recognition.start();
    } catch (e) {}
  }

  function loadInitialState() {
    try {
      var cached = JSON.parse(localStorage.getItem('mxv_prefs') || 'null');
      if (cached) {
        state.lectureAuto = !!cached.lectureAuto;
        if (cached.vitesse) state.vitesse = Number(cached.vitesse);
        if (cached.modeContraste) state.modeContraste = cached.modeContraste;
        applyContrastMode(state.modeContraste);
        syncAutoButton();
      }
    } catch (e) {}

    fetch('index.php?page=voice&action=state')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.ok) return;
        if (data.csrf) csrf = data.csrf;
        if (data.profile) {
          state.nom = data.profile.nom || '';
          state.prenom = data.profile.prenom || '';
          state.langue = data.profile.langue || 'fr-FR';
          state.vitesse = Number(data.profile.vitesse || 1.0);
          state.tonalite = Number(data.profile.tonalite || 1.0);
          state.lectureAuto = !!data.profile.lecture_auto;
          state.confirmationVocale = data.profile.confirmation_vocale !== false;
          state.modeContraste = data.profile.mode_contraste || 'normal';
          applyContrastMode(state.modeContraste);
          syncAutoButton();
        }
        if (state.lectureAuto) {
          setTimeout(readCurrentPage, 450);
        }
      })
      .catch(function () {});
  }

  document.addEventListener('focusin', function (ev) {
    if (!state.lectureAuto) return;
    var el = ev.target;
    if (!el || el.closest('#mxVoiceRoot')) return;
    var desc = describeElement(el);
    if (desc) speak(desc, true);
  });

  document.addEventListener('keydown', function (ev) {
    if (!ev.altKey || ev.ctrlKey || ev.metaKey) return;
    var key = (ev.key || '').toLowerCase();
    if (key === 'v' || key === 'm') {
      ev.preventDefault();
      startOrStopListening();
    } else if (key === 'r') {
      ev.preventDefault();
      readCurrentPage();
    } else if (key === 's') {
      ev.preventDefault();
      stopSpeaking(true);
    } else if (key === 'l') {
      ev.preventDefault();
      readPageLinks();
    } else if (key === 'f') {
      ev.preventDefault();
      startDomFormWizard();
    } else if (key === 'arrowdown') {
      ev.preventDefault();
      moveElementCursor(1);
    } else if (key === 'arrowup') {
      ev.preventDefault();
      moveElementCursor(-1);
    } else if (key === 'enter') {
      ev.preventDefault();
      activateCurrentElement();
    } else if (key === 'a') {
      ev.preventDefault();
      saveStatePreference({ lectureAuto: !state.lectureAuto });
      speak(state.lectureAuto ? 'Lecture automatique activée.' : 'Lecture automatique désactivée.', true);
    } else if (key === 'h') {
      ev.preventDefault();
      executeCommand('aide');
    }
  });

  if (micBtn) micBtn.addEventListener('click', startOrStopListening);
  if (readBtn) readBtn.addEventListener('click', readCurrentPage);
  if (stopBtn) stopBtn.addEventListener('click', function () { stopSpeaking(true); });
  if (readPageBtn) readPageBtn.addEventListener('click', readCurrentPage);
  if (readLinksBtn) readLinksBtn.addEventListener('click', readPageLinks);
  if (readFormsBtn) readFormsBtn.addEventListener('click', readPageForms);
  if (helpBtn) helpBtn.addEventListener('click', function () { executeCommand('aide'); });

  if (autoBtn) {
    autoBtn.addEventListener('click', function () {
      saveStatePreference({ lectureAuto: !state.lectureAuto });
      speak(state.lectureAuto ? 'Lecture automatique activée.' : 'Lecture automatique désactivée.', true);
    });
  }

  if (toggleBtn && panel) {
    toggleBtn.addEventListener('click', function () {
      panel.hidden = !panel.hidden;
      toggleBtn.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
      if (!panel.hidden && input) input.focus();
    });
  }

  if (closeBtn && panel && toggleBtn) {
    closeBtn.addEventListener('click', function () {
      panel.hidden = true;
      toggleBtn.setAttribute('aria-expanded', 'false');
    });
  }

  if (form && input) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var txt = input.value;
      input.value = '';
      executeCommand(txt);
    });
  }

  window.MediXVoice = {
    speak: speak,
    stop: function () { stopSpeaking(true); },
    listen: startOrStopListening,
    readPage: readCurrentPage,
    readLinks: readPageLinks,
    readForms: readPageForms,
    readTables: readPageTables,
    nextElement: function () { moveElementCursor(1); },
    prevElement: function () { moveElementCursor(-1); },
    activateElement: activateCurrentElement,
    startFormWizard: startDomFormWizard,
    startWizard: startVoiceWizard,
    execute: executeCommand
  };

  document.querySelectorAll('[data-voice-announce="true"]').forEach(function (el) {
    var msg = (el.innerText || '').trim();
    if (msg) setTimeout(function () { speak(msg, false); }, 350);
  });

  loadInitialState();
})();
