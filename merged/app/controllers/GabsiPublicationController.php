<?php
// =============================================================================
// CONTROLLER Publication : gestion des publications dans les groupes (Front-Office)
// =============================================================================
class GabsiPublicationController extends GabsiController
{
    private int $uid;

    public function __construct()
    {
        parent::__construct();
        $this->uid = $this->currentUserId();
    }

    private function estMembreDuGroupe(int $gid): bool
    {
        $n = (int)$this->run(
            "SELECT COUNT(*) FROM membre_groupe m
             JOIN groupe g ON g.id = m.id_groupe
             WHERE m.id_user = :u AND m.id_groupe = :g AND m.statut = 'accepte'
               AND (g.statut = 'approuve' OR g.id_createur = :u2)",
            ['u' => $this->uid, 'u2' => $this->uid, 'g' => $gid]
        )->fetchColumn();
        return $n > 0;
    }

    private function valider(array $d): array
    {
        $e = [];
        $titre = trim($d['titre'] ?? '');
        $contenu = trim($d['contenu'] ?? '');
        $cat = trim($d['categorie'] ?? '');
        $type = trim($d['type_publication'] ?? '');
        $lien = trim($d['lien_externe'] ?? '');

        if ($titre === '') {
            $e['titre'] = 'Le titre de la publication est obligatoire.';
        } elseif (mb_strlen($titre) < 5) {
            $e['titre'] = 'Le titre doit contenir au moins 5 caractères.';
        } elseif (mb_strlen($titre) > 150) {
            $e['titre'] = 'Le titre ne peut pas dépasser 150 caractères.';
        }

        if ($contenu === '') {
            $e['contenu'] = 'Le contenu de la publication est obligatoire.';
        } elseif (mb_strlen($contenu) < 10) {
            $e['contenu'] = 'Le contenu doit comporter au moins 10 caractères.';
        }

        $catsValides = ['Diabète', 'Nutrition', 'Sport', 'Bien-être', 'Prévention', 'Autre'];
        if ($cat === '' || !in_array($cat, $catsValides, true)) {
            $e['categorie'] = 'Veuillez sélectionner une catégorie valide.';
        }

        $typesValides = ['question', 'experience', 'conseil'];
        if ($type === '' || !in_array($type, $typesValides, true)) {
            $e['type_publication'] = 'Veuillez choisir un type de publication.';
        }

        if ($lien !== '' && !filter_var($lien, FILTER_VALIDATE_URL)) {
            $e['lien_externe'] = 'Le lien externe doit être une URL valide (ex: https://...).';
        }

        return $e;
    }

    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $gid = (int)($_GET['groupe_id'] ?? 0);
        $old = [];
        $publication = null;

        if ($id) {
            $row = $this->run(
                "SELECT p.*, g.nom AS nom_groupe
                 FROM publication p
                 JOIN groupe g ON g.id = p.id_groupe
                 WHERE p.id = :id AND p.statut != 'supprimee'",
                ['id' => $id]
            )->fetch();
            if (!$row) {
                $this->mezen_rendez_vous_flash('danger', 'Publication introuvable.');
                $this->mezen_rendez_vous_redirect('groupes');
            }
            if ((int)$row['id_utilisateur'] !== $this->uid) {
                $this->mezen_rendez_vous_flash('danger', 'Accès refusé : la modification est autorisée uniquement pour l’auteur de la publication.');
                $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => (int)$row['id_groupe']]);
            }
            $gid = (int)$row['id_groupe'];
            $old = [
                'titre'            => $row['titre'],
                'contenu'          => $row['contenu'],
                'categorie'        => $row['categorie'],
                'type_publication' => $row['type_publication'],
                'lien_externe'     => $row['lien_externe'],
                'image_path'       => $row['image_path'],
                'fichier_path'     => $row['fichier_path'],
                'fichier_nom'      => $row['fichier_nom']
            ];
            $publication = $row;
        }

        if (!$this->estMembreDuGroupe($gid)) {
            $this->mezen_rendez_vous_flash('danger', 'Vous devez être membre actif de ce groupe pour y publier du contenu.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
        }

        $groupe = $this->run("SELECT id, nom FROM groupe WHERE id = :gid", ['gid' => $gid])->fetch();

        $this->render(
            'front/publication-form',
            [
                'id'          => $id,
                'gid'         => $gid,
                'groupe'      => $groupe,
                'old'         => $old,
                'errors'      => [],
                'publication' => $publication
            ],
            'front',
            $id ? 'Modifier la publication' : 'Nouvelle publication',
            'groupes',
            $id ? 'Modifier la publication' : 'Nouvelle publication'
        );
    }

    public function save(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        $gid = (int)($_POST['groupe_id'] ?? 0);

        if (!$this->estMembreDuGroupe($gid)) {
            $this->mezen_rendez_vous_flash('danger', 'Vous ne pouvez publier que dans un groupe auquel vous appartenez.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
        }

        $d = [
            'titre'            => trim($_POST['titre'] ?? ''),
            'contenu'          => trim($_POST['contenu'] ?? ''),
            'categorie'        => trim($_POST['categorie'] ?? ''),
            'type_publication' => trim($_POST['type_publication'] ?? ''),
            'lien_externe'     => trim($_POST['lien_externe'] ?? '')
        ];

        $existing = null;
        if ($id) {
            $existing = $this->run("SELECT * FROM publication WHERE id = :id", ['id' => $id])->fetch();
            if (!$existing || (int)$existing['id_utilisateur'] !== $this->uid) {
                $this->mezen_rendez_vous_flash('danger', 'Accès refusé : la modification est autorisée uniquement pour l’auteur.');
                $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
            }
        }

        $errors = $this->valider($d);

        // Upload d'image optionnelle
        $imgErr = null;
        $uploadedImg = null;
        if (!empty($_FILES['image']['name'])) {
            $uploadedImg = $this->uploadFile($_FILES['image'], 'publications/images', ['jpg', 'jpeg', 'png', 'gif', 'webp'], 4 * 1024 * 1024, $imgErr);
            if ($imgErr !== null) $errors['image'] = $imgErr;
        }

        // Upload de fichier joint optionnel
        $fileErr = null;
        $uploadedFile = null;
        $uploadedFileName = null;
        if (!empty($_FILES['fichier']['name'])) {
            $uploadedFile = $this->uploadFile($_FILES['fichier'], 'publications/files', ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'csv', 'zip'], 5 * 1024 * 1024, $fileErr);
            if ($fileErr !== null) {
                $errors['fichier'] = $fileErr;
            } else {
                $uploadedFileName = basename($_FILES['fichier']['name']);
            }
        }

        if ($errors) {
            if ($existing) {
                $d['image_path'] = $existing['image_path'];
                $d['fichier_path'] = $existing['fichier_path'];
                $d['fichier_nom'] = $existing['fichier_nom'];
            }
            $groupe = $this->run("SELECT id, nom FROM groupe WHERE id = :gid", ['gid' => $gid])->fetch();
            $this->render(
                'front/publication-form',
                [
                    'id'          => $id,
                    'gid'         => $gid,
                    'groupe'      => $groupe,
                    'old'         => $d,
                    'errors'      => $errors,
                    'publication' => $existing
                ],
                'front',
                $id ? 'Modifier la publication' : 'Nouvelle publication',
                'groupes'
            );
            return;
        }

        $imagePath = $existing['image_path'] ?? null;
        if (!empty($_POST['remove_image']) && $imagePath) {
            if (is_file(PUBLIC_PATH . '/' . $imagePath)) @unlink(PUBLIC_PATH . '/' . $imagePath);
            $imagePath = null;
        }
        if ($uploadedImg !== null) {
            if ($imagePath && is_file(PUBLIC_PATH . '/' . $imagePath)) @unlink(PUBLIC_PATH . '/' . $imagePath);
            $imagePath = $uploadedImg;
        }

        $fichierPath = $existing['fichier_path'] ?? null;
        $fichierNom = $existing['fichier_nom'] ?? null;
        if (!empty($_POST['remove_fichier']) && $fichierPath) {
            if (is_file(PUBLIC_PATH . '/' . $fichierPath)) @unlink(PUBLIC_PATH . '/' . $fichierPath);
            $fichierPath = null;
            $fichierNom = null;
        }
        if ($uploadedFile !== null) {
            if ($fichierPath && is_file(PUBLIC_PATH . '/' . $fichierPath)) @unlink(PUBLIC_PATH . '/' . $fichierPath);
            $fichierPath = $uploadedFile;
            $fichierNom = $uploadedFileName;
        }

        $p = [
            'titre'        => $d['titre'],
            'contenu'      => $d['contenu'],
            'cat'          => $d['categorie'],
            'type'         => $d['type_publication'],
            'image_path'   => $imagePath,
            'fichier_path' => $fichierPath,
            'fichier_nom'  => $fichierNom,
            'lien_externe' => $d['lien_externe'] !== '' ? $d['lien_externe'] : null
        ];

        if ($id) {
            $this->run(
                "UPDATE publication
                 SET titre = :titre, contenu = :contenu, categorie = :cat, type_publication = :type,
                     image_path = :image_path, fichier_path = :fichier_path, fichier_nom = :fichier_nom, lien_externe = :lien_externe
                 WHERE id = :id AND id_utilisateur = :uid",
                $p + ['id' => $id, 'uid' => $this->uid]
            );
            $this->mezen_rendez_vous_flash('success', 'Votre publication a été mise à jour.');
            $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $id]);
        } else {
            $this->run(
                "INSERT INTO publication (titre, contenu, categorie, type_publication, image_path, fichier_path, fichier_nom, lien_externe, statut, id_utilisateur, id_groupe)
                 VALUES (:titre, :contenu, :cat, :type, :image_path, :fichier_path, :fichier_nom, :lien_externe, 'publiee', :uid, :gid)",
                $p + ['uid' => $this->uid, 'gid' => $gid]
            );
            $newId = (int)$this->db->lastInsertId();
            $this->mezen_rendez_vous_flash('success', 'Votre publication a été partagée dans le groupe.');
            $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $newId]);
        }
    }

    public function delete(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        $row = $this->run("SELECT id_utilisateur, id_groupe, image_path, fichier_path FROM publication WHERE id = :id", ['id' => $id])->fetch();

        if (!$row || (int)$row['id_utilisateur'] !== $this->uid) {
            $this->mezen_rendez_vous_flash('danger', 'Accès refusé : vous ne pouvez supprimer que votre propre publication.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        if (!empty($row['image_path']) && is_file(PUBLIC_PATH . '/' . $row['image_path'])) {
            @unlink(PUBLIC_PATH . '/' . $row['image_path']);
        }
        if (!empty($row['fichier_path']) && is_file(PUBLIC_PATH . '/' . $row['fichier_path'])) {
            @unlink(PUBLIC_PATH . '/' . $row['fichier_path']);
        }

        $this->run("DELETE FROM publication WHERE id = :id AND id_utilisateur = :uid", ['id' => $id, 'uid' => $this->uid]);
        $this->mezen_rendez_vous_flash('success', 'La publication a été supprimée.');
        $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => (int)$row['id_groupe']]);
    }

    public function detail(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $uid = (int)$this->uid;

        // JOINTURE DES 3 ENTITÉS : groupe <-> publication <-> commentaire
        $sql = "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur, g.nom AS nom_groupe,
                  (SELECT COUNT(*) FROM publication_like pl WHERE pl.id_publication = p.id AND pl.type = 'like') AS nb_likes,
                  (SELECT COUNT(*) FROM publication_like pl_d WHERE pl_d.id_publication = p.id AND pl_d.type = 'dislike') AS nb_dislikes,
                  COUNT(DISTINCT c.id) AS nb_commentaires,
                  (SELECT pl2.type FROM publication_like pl2 WHERE pl2.id_publication = p.id AND pl2.id_user = $uid LIMIT 1) AS user_reaction
                FROM publication p
                JOIN groupe g ON g.id = p.id_groupe
                JOIN user u ON u.id = p.id_utilisateur
                LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut IN ('publie', 'signale')
                WHERE p.id = :id AND p.statut IN ('publiee', 'signalee')
                GROUP BY p.id";
        $row = $this->run($sql, ['id' => $id])->fetch();

        if (!$row) {
            $this->mezen_rendez_vous_flash('danger', 'Publication introuvable.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        $publication = $this->hydratePublication($row);
        $gid = $publication->getIdGroupe();

        if (!$this->estMembreDuGroupe($gid)) {
            $this->mezen_rendez_vous_flash('warning', 'Vous devez être membre de ce groupe pour consulter ses publications.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
        }

        // Récupération des commentaires via JOINTURE 3 entités (commentaire JOIN publication JOIN groupe)
        $sqlComms = "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur,
                        p.titre AS titre_publication, g.nom AS nom_groupe,
                        (SELECT COUNT(*) FROM commentaire_like cl WHERE cl.id_commentaire = c.id) AS nb_likes,
                        IF(EXISTS(SELECT 1 FROM commentaire_like cl2 WHERE cl2.id_commentaire = c.id AND cl2.id_user = $uid), 1, 0) AS est_like
                     FROM commentaire c
                     JOIN publication p ON p.id = c.id_publication
                     JOIN groupe g ON g.id = p.id_groupe
                     JOIN user u ON u.id = c.id_utilisateur
                     WHERE c.id_publication = :pid AND c.statut IN ('publie', 'signale')
                     ORDER BY c.date_commentaire ASC, c.id ASC";
        $rowsComms = $this->run($sqlComms, ['pid' => $id])->fetchAll();

        // Construction de l'arborescence complète (commentaires principaux + réponses récursives)
        $byId = [];
        foreach ($rowsComms as $c) {
            $obj = $this->hydrateCommentaire($c);
            $byId[$obj->getId()] = $obj;
        }
        $childrenMap = [];
        $commentairesPrincipaux = [];
        foreach ($byId as $cid => $obj) {
            $pid = $obj->getIdParent();
            if ($pid && isset($byId[$pid])) {
                $childrenMap[$pid][] = $obj;
            } else {
                $commentairesPrincipaux[] = $obj;
            }
        }
        $attachChildren = function ($node) use (&$attachChildren, &$childrenMap) {
            $kids = $childrenMap[$node->getId()] ?? [];
            foreach ($kids as $k) {
                $attachChildren($k);
            }
            $node->setReponses($kids);
        };
        foreach ($commentairesPrincipaux as $root) {
            $attachChildren($root);
        }

        $this->render(
            'front/publication-detail',
            [
                'publication'  => $publication,
                'commentaires' => $commentairesPrincipaux,
                'totalComms'   => count($rowsComms),
                'currentUid'   => $this->uid
            ],
            'front',
            $publication->getTitre(),
            'groupes',
            $publication->getNomGroupe()
        );
    }

    /**
     * Gestion unifiée Like / Dislike d'une publication
     */
    public function toggleLike(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $pid = (int)($_POST['id_publication'] ?? 0);
        $reaction = ($_POST['reaction'] ?? 'like') === 'dislike' ? 'dislike' : 'like';
        $pub = $this->run("SELECT id_groupe FROM publication WHERE id = :id", ['id' => $pid])->fetch();

        if ($pub && $this->estMembreDuGroupe((int)$pub['id_groupe'])) {
            $current = $this->run(
                "SELECT type FROM publication_like WHERE id_publication = :p AND id_user = :u",
                ['p' => $pid, 'u' => $this->uid]
            )->fetchColumn();

            if ($current === $reaction) {
                $this->run("DELETE FROM publication_like WHERE id_publication = :p AND id_user = :u", ['p' => $pid, 'u' => $this->uid]);
            } elseif ($current !== false) {
                $this->run("UPDATE publication_like SET type = :t, date_like = NOW() WHERE id_publication = :p AND id_user = :u", ['t' => $reaction, 'p' => $pid, 'u' => $this->uid]);
            } else {
                $this->run("INSERT INTO publication_like (id_publication, id_user, type, date_like) VALUES (:p, :u, :t, NOW())", ['p' => $pid, 'u' => $this->uid, 't' => $reaction]);
            }
        }

        // Support AJAX si appelé en fetch, sinon redirection classique
        if (!empty($_POST['ajax'])) {
            $nbLikes = (int)$this->run("SELECT COUNT(*) FROM publication_like WHERE id_publication = :p AND type = 'like'", ['p' => $pid])->fetchColumn();
            $nbDislikes = (int)$this->run("SELECT COUNT(*) FROM publication_like WHERE id_publication = :p AND type = 'dislike'", ['p' => $pid])->fetchColumn();
            $newReact = $this->run("SELECT type FROM publication_like WHERE id_publication = :p AND id_user = :u", ['p' => $pid, 'u' => $this->uid])->fetchColumn() ?: null;
            $this->jsonResponse([
                'nbLikes'      => $nbLikes,
                'nbDislikes'   => $nbDislikes,
                'userReaction' => $newReact
            ]);
        }

        $redirect = $_POST['redirect_to'] ?? '';
        if ($redirect === 'groupe' && $pub) {
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => (int)$pub['id_groupe']]);
        } else {
            $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
        }
    }

    /**
     * Signaler une publication inappropriée à l'administrateur
     */
    public function report(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $pid = (int)($_POST['id_publication'] ?? 0);
        $motif = trim($_POST['motif'] ?? '');

        if (mb_strlen($motif) < 5) {
            $this->mezen_rendez_vous_flash('danger', 'Veuillez préciser le motif du signalement (minimum 5 caractères).');
            $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
        }

        $pub = $this->run("SELECT id_groupe FROM publication WHERE id = :id", ['id' => $pid])->fetch();
        if (!$pub || !$this->estMembreDuGroupe((int)$pub['id_groupe'])) {
            $this->mezen_rendez_vous_flash('danger', 'Signalement non autorisé.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        $this->run(
            "INSERT INTO publication_signalement (id_publication, id_utilisateur, motif, statut, date_signalement)
             VALUES (:p, :u, :m, 'en_attente', NOW())",
            ['p' => $pid, 'u' => $this->uid, 'm' => $motif]
        );
        $this->run("UPDATE publication SET statut = 'signalee' WHERE id = :id AND statut = 'publiee'", ['id' => $pid]);

        $this->mezen_rendez_vous_flash('success', 'Merci. Cette publication a été signalée à l’administrateur pour modération.');
        $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
    }
}
