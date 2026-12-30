(function () {
  var root = document.getElementById('mxAiRoot');
  if (!root) return;

  var fab = document.getElementById('mxAiFab');
  var panel = document.getElementById('mxAiPanel');
  var closeBtn = document.getElementById('mxAiClose');
  var clearBtn = document.getElementById('mxAiClear');
  var gearBtn = document.getElementById('mxAiGear');
  var settingsBox = document.getElementById('mxAiSettings');
  var settingsForm = document.getElementById('mxAiSettingsForm');
  var settingsCancel = document.getElementById('mxAiSettingsCancel');
  var settingsErr = document.getElementById('mxAiSettingsErr');
  var providerSel = document.getElementById('mxAiProvider');
  var apiKeyInput = document.getElementById('mxAiApiKey');
  var modelInput = document.getElementById('mxAiModelInput');
  var modelLabel = document.getElementById('mxAiModelLabel');
  var messagesBox = document.getElementById('mxAiMessages');
  var form = document.getElementById('mxAiForm');
  var input = document.getElementById('mxAiInput');
  var sendBtn = document.getElementById('mxAiSend');
  var errBox = document.getElementById('mxAiErr');

  var csrf = root.getAttribute('data-csrf') || '';
  var loaded = false;
  var busy = false;

  function setError(msg) {
    if (errBox) errBox.textContent = msg || '';
    if (input) input.classList.toggle('invalid', !!msg);
  }

  function scrollBottom() {
    if (messagesBox) messagesBox.scrollTop = messagesBox.scrollHeight;
  }

  function createBubble(item) {
    var div = document.createElement('div');
    div.className = 'mxai-msg ' + (item.sender === 'user' ? 'user' : 'assistant');
    div.appendChild(document.createTextNode(item.message || ''));

    var metaText = [];
    if (item.time) metaText.push(item.time);
    if (item.sender === 'assistant' && item.source) metaText.push(item.source);
    if (metaText.length) {
      var meta = document.createElement('span');
      meta.className = 'mxai-meta';
      meta.textContent = metaText.join(' · ');
      div.appendChild(meta);
    }
    return div;
  }

  function renderHistory(messages) {
    if (!messagesBox) return;
    messagesBox.querySelectorAll('.mxai-msg, .mxai-typing').forEach(function (n) { n.remove(); });
    (messages || []).forEach(function (item) {
      messagesBox.appendChild(createBubble(item));
    });
    scrollBottom();
  }

  function syncSettingsFields() {
    if (!providerSel) return;
    var p = providerSel.value;
    var needsKey = p === 'gemini' || p === 'huggingface' || p === 'openai';
    if (apiKeyInput && apiKeyInput.parentElement) {
      apiKeyInput.parentElement.style.display = needsKey ? 'flex' : 'none';
    }
  }

  function loadHistory() {
    fetch('index.php?page=health_ai&action=history')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.ok) return;
        if (data.csrf) csrf = data.csrf;
        if (modelLabel && data.active_model) modelLabel.textContent = data.active_model;
        if (providerSel && data.provider) {
          providerSel.value = data.provider;
          syncSettingsFields();
        }
        renderHistory(data.messages || []);
        loaded = true;
      })
      .catch(function () {});
  }

  function openPanel() {
    if (!panel) return;
    panel.hidden = false;
    fab.setAttribute('aria-expanded', 'true');
    if (!loaded) loadHistory();
    setTimeout(function () {
      if (input) input.focus();
      scrollBottom();
    }, 30);
  }

  function closePanel() {
    if (!panel) return;
    panel.hidden = true;
    fab.setAttribute('aria-expanded', 'false');
  }

  if (fab) {
    fab.addEventListener('click', function () {
      if (panel && panel.hidden) openPanel();
      else closePanel();
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', closePanel);
  }

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && panel && !panel.hidden) {
      closePanel();
    }
  });

  if (gearBtn && settingsBox) {
    gearBtn.addEventListener('click', function () {
      settingsBox.hidden = !settingsBox.hidden;
      if (settingsErr) settingsErr.textContent = '';
      syncSettingsFields();
    });
  }

  if (settingsCancel && settingsBox) {
    settingsCancel.addEventListener('click', function () {
      settingsBox.hidden = true;
    });
  }

  if (providerSel) {
    providerSel.addEventListener('change', syncSettingsFields);
    syncSettingsFields();
  }

  if (settingsForm) {
    settingsForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (settingsErr) settingsErr.textContent = '';
      var p = providerSel ? providerSel.value : 'pollinations';
      var key = apiKeyInput ? apiKeyInput.value.trim() : '';
      var model = modelInput ? modelInput.value.trim() : '';

      if ((p === 'gemini' || p === 'huggingface' || p === 'openai') && key.length < 8) {
        if (settingsErr) settingsErr.textContent = 'Saisissez une clé API valide (8 caractères min.).';
        return;
      }

      var fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('provider', p);
      fd.append('api_key', key);
      fd.append('model', model);

      fetch('index.php?page=health_ai&action=configure', { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.csrf) csrf = data.csrf;
          if (!data.ok) {
            if (settingsErr) settingsErr.textContent = data.error || 'Configuration invalide.';
            return;
          }
          if (modelLabel && data.active_model) modelLabel.textContent = data.active_model;
          if (settingsBox) settingsBox.hidden = true;
        })
        .catch(function () {
          if (settingsErr) settingsErr.textContent = 'Erreur réseau lors de la configuration.';
        });
    });
  }

  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      var fd = new FormData();
      fd.append('csrf_token', csrf);
      fetch('index.php?page=health_ai&action=clear', { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.csrf) csrf = data.csrf;
          if (data.ok) {
            renderHistory([]);
            setError('');
          }
        })
        .catch(function () {});
    });
  }

  root.querySelectorAll('.mxai-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var q = chip.getAttribute('data-prompt') || chip.textContent || '';
      if (input) {
        input.value = q;
        setError('');
        sendMessage();
      }
    });
  });

  function validateMessage(text) {
    if (!text) return 'Veuillez saisir votre question santé.';
    if (text.length < 2) return 'Votre question doit contenir au moins 2 caractères.';
    if (text.length > 1000) return 'Votre message ne doit pas dépasser 1000 caractères.';
    return '';
  }

  function sendMessage() {
    if (busy || !input) return;
    var text = input.value.replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '').trim();
    var msgErr = validateMessage(text);
    if (msgErr) {
      setError(msgErr);
      input.focus();
      return;
    }

    setError('');
    busy = true;
    if (sendBtn) sendBtn.disabled = true;

    var pendingUser = { sender: 'user', message: text, time: 'Envoi…' };
    var userNode = createBubble(pendingUser);
    messagesBox.appendChild(userNode);

    var typing = document.createElement('div');
    typing.className = 'mxai-msg assistant mxai-typing';
    typing.textContent = 'MediX Health IA réfléchit…';
    messagesBox.appendChild(typing);
    scrollBottom();

    input.value = '';

    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('message', text);

    fetch('index.php?page=health_ai&action=ask', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        typing.remove();
        if (data.csrf) csrf = data.csrf;
        if (!data || !data.ok) {
          userNode.remove();
          input.value = text;
          setError((data && data.error) ? data.error : 'Impossible de joindre le modèle IA.');
          return;
        }
        if (data.user) {
          var cleanUser = createBubble(data.user);
          userNode.replaceWith(cleanUser);
        }
        if (data.reply) {
          messagesBox.appendChild(createBubble(data.reply));
        }
        if (modelLabel && data.active_model) {
          modelLabel.textContent = data.active_model;
        }
        scrollBottom();
      })
      .catch(function () {
        typing.remove();
        userNode.remove();
        input.value = text;
        setError('Erreur de connexion au serveur IA.');
      })
      .finally(function () {
        busy = false;
        if (sendBtn) sendBtn.disabled = false;
      });
  }

  if (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      sendMessage();
    });
  }

  if (input) {
    input.addEventListener('input', function () {
      if (input.classList.contains('invalid')) {
        setError(validateMessage(input.value.trim()));
      }
    });
    input.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' && !ev.shiftKey) {
        ev.preventDefault();
        sendMessage();
      }
    });
  }
})();
