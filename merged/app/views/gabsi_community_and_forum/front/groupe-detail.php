<?php
$isOwner = $groupe->getEstCreateur();
$isMember = $groupe->getEstMembre();
$adhesionStatus = $groupe->getStatutAdhesion();
$isApproved = $groupe->getStatut() === 'approuve';
$gLogo = $groupe->getLogo();
$gIni = gabsi_community_and_forum_initials($groupe->getNom());
$gHue = gabsi_community_and_forum_avatar_hue($groupe->getNom());
$currentUid = (int)($_SESSION['patient_id'] ?? 2);
$qsPub = ['id' => $groupe->getId(), 'q' => $q, 'cat' => $cat, 'type' => $type, 'tri' => $tri];
?>

<p class="crumb">
  <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupes')) ?>">
    <svg class="ic"><use href="#i-arrow-left"/></svg> Tous les groupes
  </a>
</p>

<div class="g">
  <!-- COLONNE GAUCHE : Profil du groupe, Règles, Membres, Invitations -->
  <aside class="c4 stack">
    <section class="card prof">
      <div style="display:flex;align-items:center;gap:.9rem;">
        <div class="av big" style="--h:<?= $gHue ?>">
          <?php if ($gLogo && is_file(PUBLIC_PATH . '/' . $gLogo)): ?>
            <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $gLogo) ?>" alt="Logo <?= gabsi_community_and_forum_e($groupe->getNom()) ?>">
          <?php else: ?>
            <?= gabsi_community_and_forum_e($gIni) ?>
          <?php endif; ?>
        </div>
        <div>
          <div style="margin-bottom:.25rem;"><?= gabsi_community_and_forum_statut_badge($groupe->getStatut()) ?></div>
          <h2><?= gabsi_community_and_forum_e($groupe->getNom()) ?></h2>
        </div>
      </div>

      <p style="margin-top:.35rem;"><?= gabsi_community_and_forum_e($groupe->getDescription()) ?></p>

      <?php if ($isOwner && $groupe->getStatut() === 'en_attente'): ?>
        <div class="warnbox" style="margin-top:.4rem;">
          <svg class="ic"><use href="#i-clock"/></svg>
          <span>Votre groupe est <strong>en attente d’approbation</strong> par l’administrateur avant d’être ouvert aux autres patients.</span>
        </div>
      <?php elseif ($isOwner && $groupe->getStatut() === 'rejete'): ?>
        <div class="badbox" style="margin-top:.4rem;">
          <svg class="ic"><use href="#i-alert"/></svg>
          <span>Groupe rejeté : <?= gabsi_community_and_forum_e($groupe->getMotifRejet() ?: 'Motif non précisé') ?>. Modifiez-le pour le soumettre à nouveau.</span>
        </div>
      <?php endif; ?>

      <dl>
        <dt>Créateur</dt>
        <dd><?= $isOwner ? '<strong>Vous (Admin groupe)</strong>' : gabsi_community_and_forum_e($groupe->getNomCreateur()) ?></dd>
        <dt>Membres actifs</dt>
        <dd><span class="chip prog"><i></i><?= $groupe->getNbMembres() ?></span></dd>
        <dt>Publications</dt>
        <dd><?= $groupe->getNbPublications() ?></dd>
        <dt>Commentaires</dt>
        <dd><?= $groupe->getNbCommentaires() ?></dd>
        <dt>Créé le</dt>
        <dd><?= gabsi_community_and_forum_e(date('d/m/Y', strtotime($groupe->getDateCreation()))) ?></dd>
      </dl>

      <div class="acts" style="margin-top:1rem;">
        <?php if ($isOwner): ?>
          <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-form', ['id' => $groupe->getId()])) ?>" class="btn pri">
            <svg class="ic"><use href="#i-edit"/></svg> Modifier
          </a>
          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-delete')) ?>" onsubmit="return confirmSubmit(this, 'Confirmation', 'Supprimer ce groupe définitivement ?', 'Confirmer')">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
            <button type="submit" class="btn bad">
              <svg class="ic"><use href="#i-trash"/></svg> Supprimer
            </button>
          </form>
        <?php elseif ($isMember): ?>
          <span class="chip fait"><i></i>Membre actif</span>
          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-leave')) ?>" onsubmit="return confirmSubmit(this, 'Confirmation', 'Voulez-vous vraiment quitter ce groupe ?', 'Quitter')">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
            <button type="submit" class="btn sm bad">Quitter le groupe</button>
          </form>
        <?php elseif ($adhesionStatus === 'en_attente'): ?>
          <span class="chip warn"><i></i>Demande en attente d’acceptation</span>
        <?php elseif ($isApproved): ?>
          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-join')) ?>" onsubmit="return confirmSubmit(this, 'Confirmation', 'Envoyer une demande d’adhésion au créateur du groupe ?', 'Rejoindre')">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
            <button type="submit" class="btn pri">
              <svg class="ic"><use href="#i-user-plus"/></svg> Rejoindre ce groupe
            </button>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <!-- Règles du groupe -->
    <section class="card">
      <div class="card-h" style="margin-bottom:.6rem;">
        <h2><svg class="ic"><use href="#i-shield"/></svg> Règles du groupe</h2>
      </div>
      <p style="color:var(--mu);font-size:13px;white-space:pre-line;line-height:1.6;">
        <?= gabsi_community_and_forum_e($groupe->getRegles()) ?>
      </p>
    </section>

    <!-- Membres du groupe avec recherche en direct au clavier -->
    <section class="card">
      <div class="card-h" style="margin-bottom:.75rem;">
        <h2>Membres actifs</h2>
        <span class="chip prog"><i></i><?= count($membres) ?></span>
      </div>

      <div class="search-box" style="margin-bottom:.75rem;">
        <svg class="ic ic-l"><use href="#i-search"/></svg>
        <input type="text" id="liveMemberFilter" class="f-ctrl" placeholder="Chercher un membre..." autocomplete="off">
      </div>

      <div class="mem-list" id="membersList">
        <?php foreach ($membres as $m):
          $mIni = gabsi_community_and_forum_initials($m['nom']);
          $mHue = gabsi_community_and_forum_avatar_hue($m['nom']);
        ?>
          <div class="mem-row" data-search="<?= gabsi_community_and_forum_e(strtolower($m['nom'] . ' ' . $m['identifiant'])) ?>">
            <div class="mem-info">
              <span class="av" style="--h:<?= $mHue ?>;width:1.9rem;height:1.9rem;font-size:11px;"><?= gabsi_community_and_forum_e($mIni) ?></span>
              <span>
                <strong style="font-size:13px;"><?= gabsi_community_and_forum_e($m['nom']) ?></strong>
                <small style="display:block;">@<?= gabsi_community_and_forum_e($m['identifiant']) ?></small>
              </span>
            </div>
            <?php if (!empty($m['est_createur'])): ?>
              <span class="chip prog"><i></i>Admin</span>
            <?php else: ?>
              <span class="chip fait"><i></i>Membre</span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Inviter un patient de la plateforme (utilisateurs aléatoires + recherche instantanée) -->
    <?php if ($isMember && $isApproved): ?>
      <section class="card">
        <div class="card-h" style="margin-bottom:.75rem;">
          <h2>Inviter un utilisateur</h2>
          <span class="chip prog"><i></i><?= count($patientsAInviter) ?> dispo</span>
        </div>

        <div class="search-box" style="margin-bottom:.75rem;">
          <svg class="ic ic-l"><use href="#i-search"/></svg>
          <input type="text" id="liveInviteFilter" class="f-ctrl" placeholder="Taper un nom pour filtrer..." autocomplete="off">
        </div>

        <div class="mem-list" id="inviteUsersList">
          <?php foreach ($patientsAInviter as $pat):
            $pIni = gabsi_community_and_forum_initials($pat['nom_complet']);
            $pHue = gabsi_community_and_forum_avatar_hue($pat['nom_complet']);
          ?>
            <div class="mem-row" data-search="<?= gabsi_community_and_forum_e(strtolower($pat['nom_complet'] . ' ' . $pat['identifiant'])) ?>">
              <div class="mem-info">
                <span class="av" style="--h:<?= $pHue ?>;width:1.9rem;height:1.9rem;font-size:11px;"><?= gabsi_community_and_forum_e($pIni) ?></span>
                <span>
                  <strong style="font-size:13px;"><?= gabsi_community_and_forum_e($pat['nom_complet']) ?></strong>
                  <small style="display:block;">@<?= gabsi_community_and_forum_e($pat['identifiant']) ?></small>
                </span>
              </div>
              <?php if (!empty($pat['deja_invite'])): ?>
                <span class="chip warn"><i></i>Invité</span>
              <?php else: ?>
                <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-invite')) ?>"
                      data-confirm="Inviter <?= gabsi_community_and_forum_e($pat['nom_complet']) ?> à rejoindre ce groupe ?" data-confirm-btn="Inviter">
                  <?= gabsi_community_and_forum_csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
                  <input type="hidden" name="id_invite" value="<?= (int)$pat['id'] ?>">
                  <button type="submit" class="btn sm pri">Inviter</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <p id="inviteEmptyMsg" class="hidden" style="color:var(--mu);text-align:center;padding:.75rem 0;font-size:12.5px;">
          Aucun utilisateur ne correspond à cette recherche.
        </p>
      </section>
    <?php endif; ?>
  </aside>

  <!-- COLONNE DROITE : Demandes d'adhésion + Publications du groupe + Jointure 3 entités -->
  <div class="c8 stack">
    <?php if ($isOwner && !empty($demandesAdhesion)): ?>
      <section class="card" style="border-color:color-mix(in oklab, var(--warn) 50%, var(--bd));">
        <div class="card-h">
          <h2>Demandes d’adhésion en attente</h2>
          <span class="chip warn"><i></i><?= count($demandesAdhesion) ?> en attente</span>
        </div>
        <p style="color:var(--mu);font-size:13px;margin-bottom:.9rem;">
          L’adhésion à un groupe nécessite votre acceptation en tant qu’administrateur du groupe.
        </p>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead>
              <tr>
                <th>Patient</th>
                <th>Email</th>
                <th>Date demande</th>
                <th style="text-align:right;">Décision</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($demandesAdhesion as $dem): ?>
                <tr>
                  <td><strong><?= gabsi_community_and_forum_e($dem->getNomUser()) ?></strong></td>
                  <td><?= gabsi_community_and_forum_e($dem->getEmailUser()) ?></td>
                  <td><?= gabsi_community_and_forum_e(substr($dem->getDateDemande(), 0, 16)) ?></td>
                  <td style="text-align:right;">
                    <div class="acts" style="justify-content:flex-end;">
                      <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-adhesion-approve')) ?>"
                            data-confirm="Accepter la demande d’adhésion de <?= gabsi_community_and_forum_e($dem->getNomUser()) ?> ?" data-confirm-btn="Accepter">
                        <?= gabsi_community_and_forum_csrf_field() ?>
                        <input type="hidden" name="id_groupe" value="<?= $groupe->getId() ?>">
                        <input type="hidden" name="id_user" value="<?= $dem->getIdUser() ?>">
                        <button type="submit" class="btn sm ok">
                          <svg class="ic"><use href="#i-check"/></svg> Accepter
                        </button>
                      </form>
                      <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-adhesion-reject')) ?>"
                            data-confirm="Refuser la demande d’adhésion de <?= gabsi_community_and_forum_e($dem->getNomUser()) ?> ?" data-confirm-btn="Refuser">
                        <?= gabsi_community_and_forum_csrf_field() ?>
                        <input type="hidden" name="id_groupe" value="<?= $groupe->getId() ?>">
                        <input type="hidden" name="id_user" value="<?= $dem->getIdUser() ?>">
                        <button type="submit" class="btn sm bad">
                          <svg class="ic"><use href="#i-x"/></svg> Refuser
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

    <!-- SECTION PUBLICATIONS DU GROUPE -->
    <section class="card">
      <div class="card-h">
        <div>
          <small class="eyebrow">Espace d’échange intra-groupe</small>
          <h2 style="font-size:1.2rem;margin-top:.1rem;">Publications de « <?= gabsi_community_and_forum_e($groupe->getNom()) ?> »</h2>
        </div>
        <?php if ($isMember && $isApproved): ?>
          <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-form', ['groupe_id' => $groupe->getId()])) ?>" class="btn pri">
            <svg class="ic"><use href="#i-plus"/></svg> Nouvelle publication
          </a>
        <?php endif; ?>
      </div>

      <?php if (!$isApproved): ?>
        <div class="warnbox" style="padding:1.5rem;justify-content:center;text-align:center;flex-direction:column;">
          <svg class="ic" style="width:2rem;height:2rem;"><use href="#i-clock"/></svg>
          <strong>Groupe en attente de validation</strong>
          <span>Les publications et discussions seront accessibles dès que le groupe aura été approuvé par l’administrateur.</span>
        </div>
      <?php elseif (!$isMember): ?>
        <div style="text-align:center;padding:2.5rem 1rem;border:1px dashed var(--bd);border-radius:16px;">
          <svg class="ic" style="width:2.3rem;height:2.3rem;color:var(--mu);margin:0 auto .6rem;"><use href="#i-lock"/></svg>
          <h3 style="margin-bottom:.35rem;">Contenu réservé aux membres</h3>
          <p style="color:var(--mu);margin-bottom:1.1rem;">
            Rejoignez ce groupe pour consulter ses publications, rechercher des discussions, aimer et commenter.
          </p>
          <?php if ($adhesionStatus === 'en_attente'): ?>
            <span class="chip warn"><i></i>Demande d’adhésion en cours d’examen</span>
          <?php else: ?>
            <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-join')) ?>"
                  onsubmit="return confirmSubmit(this, 'Confirmation', 'Demander à rejoindre ce groupe ?', 'Rejoindre')">
              <?= gabsi_community_and_forum_csrf_field() ?>
              <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
              <button type="submit" class="btn pri">
                <svg class="ic"><use href="#i-user-plus"/></svg> Demander à rejoindre
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <!-- Recherche et filtres limités UNIQUEMENT à ce groupe (temps réel au clavier) -->
        <form onsubmit="return false;" style="display:grid;gap:.65rem;margin-bottom:1.15rem;">
          <input type="hidden" id="livePubGroupId" value="<?= $groupe->getId() ?>">
          <div class="search-box">
            <svg class="ic ic-l"><use href="#i-search"/></svg>
            <input type="text" id="livePubQ" name="q" class="f-ctrl" placeholder="Rechercher une publication dans ce groupe (mot-clé, titre, contenu)..." value="<?= gabsi_community_and_forum_e($q) ?>" autocomplete="off">
          </div>
          <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.6rem;">
            <select id="livePubCat" name="cat" class="f-ctrl">
              <option value="">Toutes catégories</option>
              <?php foreach (['Diabète', 'Nutrition', 'Sport', 'Bien-être', 'Prévention', 'Autre'] as $cOpt): ?>
                <option value="<?= gabsi_community_and_forum_e($cOpt) ?>" <?= $cat === $cOpt ? 'selected' : '' ?>><?= gabsi_community_and_forum_e($cOpt) ?></option>
              <?php endforeach; ?>
            </select>
            <select id="livePubType" name="type" class="f-ctrl">
              <option value="">Tous types</option>
              <option value="question" <?= $type === 'question' ? 'selected' : '' ?>>Questions</option>
              <option value="experience" <?= $type === 'experience' ? 'selected' : '' ?>>Expériences</option>
              <option value="conseil" <?= $type === 'conseil' ? 'selected' : '' ?>>Conseils</option>
            </select>
            <select id="livePubTri" name="tri" class="f-ctrl">
              <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
              <option value="ancien" <?= $tri === 'ancien' ? 'selected' : '' ?>>Plus anciennes</option>
              <option value="likes" <?= $tri === 'likes' ? 'selected' : '' ?>>Plus aimées</option>
            </select>
          </div>
        </form>

        <div id="pubsListContainer">
          <?php require __DIR__ . '/_publications-list.php'; ?>
        </div>

        <div id="pubsPagContainer" style="margin-top:1rem;">
          <?= gabsi_community_and_forum_pagination($pagePub, $pagesPub, 'groupe-detail', $qsPub, 'pp') ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Jointure Groupe / Publication / Commentaire : derniers échanges -->
    <?php if ($isMember && $isApproved && !empty($derniersCommentaires)): ?>
      <section class="card">
        <div class="card-h">
          <div>
            <small class="eyebrow">Activité en direct (Groupe · Publication · Commentaire)</small>
            <h2 style="margin-top:.1rem;">Derniers commentaires du groupe</h2>
          </div>
        </div>
        <ol class="tl">
          <?php foreach ($derniersCommentaires as $dc): ?>
            <li>
              <span class="node"><svg class="ic"><use href="#i-chat"/></svg></span>
              <div class="tl-b">
                <div class="tl-h">
                  <b><?= gabsi_community_and_forum_e($dc->getNomAuteur()) ?></b>
                  <small>sur « <a class="lnk" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-detail', ['id' => $dc->getIdPublication()])) ?>"><?= gabsi_community_and_forum_e($dc->getTitrePublication()) ?></a> »</small>
                </div>
                <p style="color:var(--fg);font-size:13px;"><?= gabsi_community_and_forum_e(mb_strimwidth($dc->getContenu(), 0, 120, '...')) ?></p>
                <small><?= gabsi_community_and_forum_e(substr($dc->getDateCommentaire(), 0, 16)) ?> · <?= gabsi_community_and_forum_e($dc->getNomGroupe()) ?></small>
              </div>
              <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-detail', ['id' => $dc->getIdPublication()])) ?>" class="btn sm">Voir</a>
            </li>
          <?php endforeach; ?>
        </ol>
      </section>
    <?php endif; ?>
  </div>
</div>
