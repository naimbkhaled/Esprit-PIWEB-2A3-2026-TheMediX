<?php
// =============================================================================
// CONTROLLER Publication : gestion des publications dans les groupes (Front-Office)
// =============================================================================
class PublicationController extends Controller
{
    private int $uid;

    public function __construct()
    {
        parent::__construct();
        $this->uid = $this->currentUserId();
    }

    private function estMembreDuGroupe(int $gid): bool
    {
        $n = (int)$this->run("SELECT COUNT(*) FROM membre_groupe WHERE id_user = :u AND id_groupe = :g AND statut = 'accepte'", ['u' => $this->uid, 'g' => $gid])->fetchColumn();
        return $n > 0;
    }

    private function valider(array $d): array
    {
        $e = [];
        $titre = trim($d['titre'] ?? '');
        $contenu = trim($d['contenu'] ?? '');
        $cat = trim($d['categorie'] ?? '');
        $type = trim($d['type_publication'] ?? '');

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

        return $e;
    }

    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $gid = (int)($_GET['groupe_id'] ?? 0);
        $old = [];
        $publication = null;

        if ($id) {
            $row = $this->run("SELECT p.*, g.nom AS nom_groupe 
                               FROM publication p 
                               JOIN groupe g ON g.id = p.id_groupe 
                               WHERE p.id = :id AND p.statut != 'supprimee'", ['id' => $id])->fetch();
            if (!$row) {
                $this->flash('danger', 'Publication introuvable.');
                $this->redirect('groupes');
            }
            if ((int)$row['id_utilisateur'] !== $this->uid) {
                $this->flash('danger', 'Accès refusé : la modification est autorisée uniquement pour l’auteur de la publication.');
                $this->redirect('groupe-detail', ['id' => (int)$row['id_groupe']]);
            }
            $gid = (int)$row['id_groupe'];
            $old = [
                'titre'            => $row['titre'],
                'contenu'          => $row['contenu'],
                'categorie'        => $row['categorie'],
                'type_publication' => $row['type_publication']
            ];
            $publication = $row;
        }

        // On ne peut créer une publication que dans un groupe dont on appartient
        if (!$this->estMembreDuGroupe($gid)) {
            $this->flash('danger', 'Vous devez être membre actif de ce groupe pour y publier du contenu.');
            $this->redirect('groupe-detail', ['id' => $gid]);
        }

        $groupe = $this->run("SELECT id, nom FROM groupe WHERE id = :gid", ['gid' => $gid])->fetch();

        $this->render('front/publication-form', [
            'id'          => $id,
            'gid'         => $gid,
            'groupe'      => $groupe,
            'old'         => $old,
            'errors'      => [],
            'publication' => $publication
        ], 'front', $id ? 'Modifier la publication' : 'Nouvelle publication', 'groupes');
    }

    public function save(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        $gid = (int)($_POST['groupe_id'] ?? 0);

        if (!$this->estMembreDuGroupe($gid)) {
            $this->flash('danger', 'Vous ne pouvez publier que dans un groupe auquel vous appartenez.');
            $this->redirect('groupe-detail', ['id' => $gid]);
        }

        $d = [
            'titre'            => trim($_POST['titre'] ?? ''),
            'contenu'          => trim($_POST['contenu'] ?? ''),
            'categorie'        => trim($_POST['categorie'] ?? ''),
            'type_publication' => trim($_POST['type_publication'] ?? '')
        ];

        if ($id) {
            $owner = (int)$this->run("SELECT id_utilisateur FROM publication WHERE id = :id", ['id' => $id])->fetchColumn();
            if ($owner !== $this->uid) {
                $this->flash('danger', 'Accès refusé : la modification est autorisée uniquement pour l’auteur.');
                $this->redirect('groupe-detail', ['id' => $gid]);
            }
        }

        $errors = $this->valider($d);
        if ($errors) {
            $groupe = $this->run("SELECT id, nom FROM groupe WHERE id = :gid", ['gid' => $gid])->fetch();
            $this->render('front/publication-form', [
                'id'          => $id,
                'gid'         => $gid,
                'groupe'      => $groupe,
                'old'         => $d,
                'errors'      => $errors,
                'publication' => null
            ], 'front', $id ? 'Modifier la publication' : 'Nouvelle publication', 'groupes');
            return;
        }

        $p = [
            'titre'   => $d['titre'],
            'contenu' => $d['contenu'],
            'cat'     => $d['categorie'],
            'type'    => $d['type_publication']
        ];

        if ($id) {
            $this->run("UPDATE publication 
                        SET titre = :titre, contenu = :contenu, categorie = :cat, type_publication = :type 
                        WHERE id = :id AND id_utilisateur = :uid",
                        $p + ['id' => $id, 'uid' => $this->uid]);
            $this->flash('success', 'Votre publication a été mise à jour.');
            $this->redirect('publication-detail', ['id' => $id]);
        } else {
            $this->run("INSERT INTO publication (titre, contenu, categorie, type_publication, statut, id_utilisateur, id_groupe)
                        VALUES (:titre, :contenu, :cat, :type, 'publiee', :uid, :gid)",
                        $p + ['uid' => $this->uid, 'gid' => $gid]);
            $newId = (int)$this->db->lastInsertId();
            $this->flash('success', 'Votre publication a été partagée dans le groupe.');
            $this->redirect('publication-detail', ['id' => $newId]);
        }
    }

    public function delete(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        $row = $this->run("SELECT id_utilisateur, id_groupe FROM publication WHERE id = :id", ['id' => $id])->fetch();

        if (!$row || (int)$row['id_utilisateur'] !== $this->uid) {
            $this->flash('danger', 'Accès refusé : vous ne pouvez supprimer que votre propre publication.');
            $this->redirect('groupes');
        }

        $this->run("DELETE FROM publication WHERE id = :id AND id_utilisateur = :uid", ['id' => $id, 'uid' => $this->uid]);
        $this->flash('success', 'La publication a été supprimée.');
        $this->redirect('groupe-detail', ['id' => (int)$row['id_groupe']]);
    }

    public function detail(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $sql = "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur, g.nom AS nom_groupe,
                  (SELECT COUNT(*) FROM publication_like pl WHERE pl.id_publication = p.id) AS nb_likes,
                  (SELECT COUNT(*) FROM commentaire c WHERE c.id_publication = p.id AND c.statut != 'supprime') AS nb_commentaires,
                  IF(EXISTS(SELECT 1 FROM publication_like pl2 WHERE pl2.id_publication = p.id AND pl2.id_user = :uid), 1, 0) AS est_like
                FROM publication p
                JOIN user u ON u.id = p.id_utilisateur
                JOIN groupe g ON g.id = p.id_groupe
                WHERE p.id = :id AND p.statut != 'supprimee'";
        $row = $this->run($sql, ['id' => $id, 'uid' => $this->uid])->fetch();

        if (!$row) {
            $this->flash('danger', 'Publication introuvable.');
            $this->redirect('groupes');
        }

        $publication = $this->hydratePublication($row);
        $gid = $publication->getIdGroupe();

        // Vérifier l'appartenance au groupe
        if (!$this->estMembreDuGroupe($gid)) {
            $this->flash('warning', 'Vous devez être membre de ce groupe pour consulter ses publications.');
            $this->redirect('groupe-detail', ['id' => $gid]);
        }

        // Récupération des commentaires (avec leurs likes et sous-réponses)
        $sqlComms = "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur,
                        (SELECT COUNT(*) FROM commentaire_like cl WHERE cl.id_commentaire = c.id) AS nb_likes,
                        IF(EXISTS(SELECT 1 FROM commentaire_like cl2 WHERE cl2.id_commentaire = c.id AND cl2.id_user = :uid), 1, 0) AS est_like
                     FROM commentaire c
                     JOIN user u ON u.id = c.id_utilisateur
                     WHERE c.id_publication = :pid AND c.statut != 'supprime'
                     ORDER BY c.date_commentaire ASC";
        $rowsComms = $this->run($sqlComms, ['pid' => $id, 'uid' => $this->uid])->fetchAll();

        // Organiser les commentaires principaux et les réponses
        $commentairesParParent = [];
        $tousCommentaires = [];
        foreach ($rowsComms as $c) {
            $obj = $this->hydrateCommentaire($c);
            $parentId = $obj->getIdParent();
            if ($parentId === null || $parentId === 0) {
                $commentairesParParent[0][] = $obj;
            } else {
                $commentairesParParent[$parentId][] = $obj;
            }
            $tousCommentaires[$obj->getId()] = $obj;
        }

        // Attacher les réponses aux commentaires parents
        $commentairesPrincipaux = $commentairesParParent[0] ?? [];
        foreach ($commentairesPrincipaux as $cPrincipal) {
            $cPrincipal->setReponses($commentairesParParent[$cPrincipal->getId()] ?? []);
        }

        $this->render('front/publication-detail', [
            'publication'  => $publication,
            'commentaires' => $commentairesPrincipaux,
            'currentUid'   => $this->uid
        ], 'front', $publication->getTitre(), 'groupes');
    }

    public function toggleLike(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $pid = (int)($_POST['id_publication'] ?? 0);
        $pub = $this->run("SELECT id_groupe FROM publication WHERE id = :id", ['id' => $pid])->fetch();

        if ($pub && $this->estMembreDuGroupe((int)$pub['id_groupe'])) {
            $already = (int)$this->run("SELECT COUNT(*) FROM publication_like WHERE id_publication = :p AND id_user = :u", ['p' => $pid, 'u' => $this->uid])->fetchColumn();
            if ($already > 0) {
                $this->run("DELETE FROM publication_like WHERE id_publication = :p AND id_user = :u", ['p' => $pid, 'u' => $this->uid]);
            } else {
                $this->run("INSERT INTO publication_like (id_publication, id_user, date_like) VALUES (:p, :u, NOW())", ['p' => $pid, 'u' => $this->uid]);
            }
        }

        $redirect = $_POST['redirect_to'] ?? '';
        if ($redirect === 'groupe') {
            $this->redirect('groupe-detail', ['id' => (int)$pub['id_groupe']]);
        } else {
            $this->redirect('publication-detail', ['id' => $pid]);
        }
    }
}
