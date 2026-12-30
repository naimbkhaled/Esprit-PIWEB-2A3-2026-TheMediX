<?php
if (!class_exists('MergedAuth') || !MergedAuth::isAuthenticated()) {
    return;
}
$mxVoiceCsrf = MergedAuth::csrfToken();
$mxVoiceRole = MergedAuth::role() ?: 'patient';
$mxVoicePage = strtolower((string) ($_GET['page'] ?? 'dashboard'));
?>
<div class="mxv-root"
     id="mxVoiceRoot"
     data-csrf="<?= htmlspecialchars($mxVoiceCsrf, ENT_QUOTES, 'UTF-8') ?>"
     data-role="<?= htmlspecialchars($mxVoiceRole, ENT_QUOTES, 'UTF-8') ?>"
     data-page="<?= htmlspecialchars($mxVoicePage, ENT_QUOTES, 'UTF-8') ?>">

  <div class="mxv-live-sr" id="mxVoiceLive" aria-live="polite" aria-atomic="true"></div>

  <div class="mxv-dock" role="region" aria-label="Barre d'accessibilité vocale pour personnes aveugles">
    <button type="button"
            class="mxv-fab mxv-fab-mic"
            id="mxVoiceMicBtn"
            aria-pressed="false"
            aria-label="Parler et donner une commande vocale (Alt+V)"
            title="Parler / Commande vocale (Alt+V)">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"/>
        <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
        <line x1="12" y1="19" x2="12" y2="23"/>
        <line x1="8" y1="23" x2="16" y2="23"/>
      </svg>
      <span class="mxv-badge-dot" aria-hidden="true"></span>
    </button>

    <button type="button"
            class="mxv-fab mxv-fab-read"
            id="mxVoiceReadBtn"
            aria-label="Lire toute la page à haute voix (Alt+R)"
            title="Lire la page (Alt+R)">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
        <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
        <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
      </svg>
    </button>

    <button type="button"
            class="mxv-fab mxv-fab-panel"
            id="mxVoiceToggleBtn"
            aria-expanded="false"
            aria-controls="mxVoicePanel"
            aria-label="Ouvrir le panneau d'accessibilité vocale"
            title="Panneau Accessibilité Vocale">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="9"/>
        <path d="M12 8v4l2.5 2.5"/>
      </svg>
    </button>
  </div>

  <section class="mxv-panel" id="mxVoicePanel" aria-label="Assistant vocal MediX" hidden>
    <header class="mxv-panel-head">
      <div>
        <strong>MediX Voix &amp; Lecture</strong>
        <small id="mxVoiceStatus">Prêt · Alt+V parler · Alt+R lire</small>
      </div>
      <div class="mxv-head-btns">
        <button type="button" class="mxv-icon-btn" id="mxVoiceStopBtn" aria-label="Arrêter la lecture (Alt+S)" title="Stop (Alt+S)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
        </button>
        <button type="button" class="mxv-icon-btn" id="mxVoiceCloseBtn" aria-label="Fermer le panneau vocal" title="Fermer">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>
    </header>

    <div class="mxv-quick-grid">
      <button type="button" class="mxv-qbtn" id="mxVoiceReadPageBtn">Lire la page</button>
      <button type="button" class="mxv-qbtn" id="mxVoiceReadLinksBtn">Lire les liens</button>
      <button type="button" class="mxv-qbtn" id="mxVoiceReadFormsBtn">Lire formulaires</button>
      <button type="button" class="mxv-qbtn" id="mxVoiceAutoBtn" aria-pressed="false">Lecture auto : OFF</button>
    </div>

    <div class="mxv-transcript" id="mxVoiceTranscript" role="log" aria-live="polite">
      <div class="mxv-msg bot">
        Dites une commande (ex : « lire la page », « ouvrir rendez-vous », « lire les liens », « aide ») ou posez une question.
      </div>
    </div>

    <div class="mxv-err" id="mxVoiceErr" role="alert"></div>

    <form class="mxv-form" id="mxVoiceForm" novalidate>
      <input type="text"
             class="mxv-input"
             id="mxVoiceInput"
             placeholder="Commande ou question..."
             aria-label="Saisir une commande vocale ou une question">
      <button type="submit" class="mxv-send" aria-label="Exécuter la commande">OK</button>
    </form>

    <footer class="mxv-panel-foot">
      <a href="index.php?page=voice&amp;controller=front&amp;action=index">Espace vocal</a>
      <?php if ($mxVoiceRole === 'admin'): ?>
        <a href="index.php?page=voice&amp;controller=back&amp;action=index">Admin vocal</a>
      <?php endif; ?>
      <button type="button" class="mxv-link-btn" id="mxVoiceHelpBtn">Aide (Alt+H)</button>
    </footer>
  </section>
</div>
