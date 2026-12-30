<?php
if (!class_exists('MergedAuth') || !MergedAuth::isAuthenticated()) {
    return;
}
$mxAiCsrf = MergedAuth::csrfToken();
$mxAiCfg = is_file(ROOT . '/app/config/HealthAi.php') ? (require ROOT . '/app/config/HealthAi.php') : [];
$mxAiModel = (string) ($mxAiCfg['pollinations_model'] ?? 'openai-fast');
?>
<div class="mxai-root" id="mxAiRoot" data-csrf="<?= htmlspecialchars($mxAiCsrf, ENT_QUOTES, 'UTF-8') ?>">
  <button type="button"
          class="mxai-fab"
          id="mxAiFab"
          aria-expanded="false"
          aria-controls="mxAiPanel"
          aria-label="Ouvrir l'assistant santé IA"
          title="MediX Health IA">
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path d="M12 3a7 7 0 0 0-7 7v3a4 4 0 0 0 4 4h1l2 3 2-3h1a4 4 0 0 0 4-4v-3a7 7 0 0 0-7-7z"/>
      <path d="M9.5 10.5h5"/>
      <path d="M12 8v5"/>
    </svg>
    <span class="mxai-dot" aria-hidden="true"></span>
  </button>

  <section class="mxai-panel" id="mxAiPanel" aria-label="Assistant Santé IA MediX" hidden>
    <header class="mxai-head">
      <div class="mxai-head-info">
        <span class="mxai-avatar" aria-hidden="true">
          <svg viewBox="0 0 24 24">
            <path d="M12 21s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.5-7 10-7 10z"/>
          </svg>
        </span>
        <div class="mxai-title">
          <strong>MediX Health IA</strong>
          <small id="mxAiModelLabel">Pollinations Health IA (<?= htmlspecialchars($mxAiModel, ENT_QUOTES, 'UTF-8') ?>)</small>
        </div>
      </div>
      <div class="mxai-head-acts">
        <button type="button" class="mxai-icon-btn" id="mxAiGear" title="Configurer l'API IA" aria-label="Configurer l'API IA">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.09a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        </button>
        <button type="button" class="mxai-icon-btn" id="mxAiClear" title="Nouvelle conversation" aria-label="Effacer la conversation">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
        </button>
        <button type="button" class="mxai-icon-btn" id="mxAiClose" title="Fermer" aria-label="Fermer l'assistant IA">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>
    </header>

    <div class="mxai-settings" id="mxAiSettings" hidden>
      <form id="mxAiSettingsForm" novalidate>
        <label>
          Fournisseur / API IA Santé
          <select id="mxAiProvider" name="provider">
            <option value="pollinations">Pollinations AI (Gratuit sans clé)</option>
            <option value="huggingface">Hugging Face · MedGemma (Clé API)</option>
            <option value="gemini">Google Gemini Health AI (Clé API)</option>
            <option value="openai">API compatible OpenAI (Clé API)</option>
          </select>
        </label>
        <label>
          Clé API (facultative pour Pollinations)
          <input type="password" id="mxAiApiKey" name="api_key" placeholder="Collez votre clé API...">
        </label>
        <label>
          Modèle (facultatif)
          <input type="text" id="mxAiModelInput" name="model" placeholder="ex: openai-fast, google/medgemma-4b-it">
        </label>
        <div class="mxai-err" id="mxAiSettingsErr"></div>
        <div class="mxai-settings-row">
          <button type="button" class="mxai-btn-sm" id="mxAiSettingsCancel">Annuler</button>
          <button type="submit" class="mxai-btn-sm pri">Appliquer</button>
        </div>
      </form>
    </div>

    <div class="mxai-messages" id="mxAiMessages">
      <div class="mxai-welcome">
        Bonjour ! Posez-moi vos questions sur la santé, la glycémie, les vaccins, les symptômes ou vos traitements.
        <div class="mxai-chips">
          <button type="button" class="mxai-chip" data-prompt="Quels sont les signes d'hypoglycémie ?">Signes d'hypoglycémie</button>
          <button type="button" class="mxai-chip" data-prompt="Quelle est la glycémie normale à jeun ?">Glycémie normale</button>
          <button type="button" class="mxai-chip" data-prompt="Quels vaccins nécessitent un rappel chez l'adulte ?">Rappels vaccins</button>
        </div>
      </div>
    </div>

    <div class="mxai-err" id="mxAiErr" role="alert"></div>

    <form class="mxai-form" id="mxAiForm" novalidate>
      <textarea class="mxai-input" id="mxAiInput" rows="1" placeholder="Posez une question santé..."></textarea>
      <button type="submit" class="mxai-send" id="mxAiSend" aria-label="Envoyer">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/></svg>
      </button>
    </form>

    <div class="mxai-note">Information IA indicative · Ne remplace pas un avis médical</div>
  </section>
</div>
