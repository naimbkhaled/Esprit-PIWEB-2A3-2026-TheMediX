<?php
// =============================================================================
// CONTROLLER Commentaire : gestion des commentaires sous les publications (Front-Office)
// =============================================================================
class GabsiCommentaireController extends GabsiController
{
    private int $uid;

    public function __construct()
    {
        parent::__construct();
        $this->uid = $this->currentUserId();
    }

    private function estMembreDePublication(int $pid): bool
    {
        $n = (int)$this->run(
            "SELECT COUNT(*)
             FROM publication p
             JOIN groupe g ON g.id = p.id_groupe
             JOIN membre_groupe m ON m.id_groupe = g.id
             WHERE p.id = :pid AND m.id_user = :u AND m.statut = 'accepte'
               AND (g.statut = 'approuve' OR g.id_createur = :u2)",
            ['pid' => $pid, 'u' => $this->uid, 'u2' => $this->uid]
        )->fetchColumn();
        return $n > 0;
    }

    public function save(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $pid = (int)($_POST['id_publication'] ?? 0);
        $cid = (int)($_POST['id_commentaire'] ?? 0);
        $parentId = !empty($_POST['id_parent']) ? (int)$_POST['id_parent'] : null;
        $contenu = trim($_POST['contenu'] ?? '');

        if (!$this->estMembreDePublication($pid)) {
            $this->mezen_rendez_vous_flash('danger', 'Vous devez être membre du groupe pour commenter cette publication.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        if (mb_strlen($contenu) < 2) {
            $this->mezen_rendez_vous_flash('danger', 'Votre commentaire doit comporter au moins 2 caractères.');
            $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
        }

        if ($cid > 0) {
            $comm = $this->run("SELECT id_utilisateur FROM commentaire WHERE id = :id", ['id' => $cid])->fetch();
            if (!$comm || (int)$comm['id_utilisateur'] !== $this->uid) {
                $this->mezen_rendez_vous_flash('danger', 'Accès refusé : vous ne pouvez modifier que votre propre commentaire.');
                $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
            }

            $this->run("UPDATE commentaire SET contenu = :c WHERE id = :id AND id_utilisateur = :uid", [
                'c'   => $contenu,
                'id'  => $cid,
                'uid' => $this->uid
            ]);
            $this->mezen_rendez_vous_flash('success', 'Votre commentaire a été modifié.');
        } else {
            $this->run(
                "INSERT INTO commentaire (contenu, date_commentaire, id_publication, id_utilisateur, id_parent, statut)
                 VALUES (:c, NOW(), :pid, :uid, :parent, 'publie')",
                [
                    'c'      => $contenu,
                    'pid'    => $pid,
                    'uid'    => $this->uid,
                    'parent' => $parentId
                ]
            );
            $this->mezen_rendez_vous_flash('success', $parentId ? 'Votre réponse a été publiée.' : 'Votre commentaire a été publié.');
        }

        $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
    }

    public function delete(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $cid = (int)($_POST['id_commentaire'] ?? 0);
        $pid = (int)($_POST['id_publication'] ?? 0);

        $comm = $this->run("SELECT id_utilisateur, id_publication FROM commentaire WHERE id = :id", ['id' => $cid])->fetch();
        if (!$comm || (int)$comm['id_utilisateur'] !== $this->uid) {
            $this->mezen_rendez_vous_flash('danger', 'Accès refusé : vous ne pouvez supprimer que votre propre commentaire.');
            $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
        }

        $this->run("DELETE FROM commentaire WHERE id = :id AND id_utilisateur = :uid", ['id' => $cid, 'uid' => $this->uid]);
        $this->mezen_rendez_vous_flash('success', 'Votre commentaire a été supprimé.');
        $this->mezen_rendez_vous_redirect('publication-detail', ['id' => (int)$comm['id_publication']]);
    }

    public function toggleLike(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $cid = (int)($_POST['id_commentaire'] ?? 0);
        $pid = (int)($_POST['id_publication'] ?? 0);

        $comm = $this->run("SELECT id FROM commentaire WHERE id = :id", ['id' => $cid])->fetch();
        if ($comm) {
            $already = (int)$this->run("SELECT COUNT(*) FROM commentaire_like WHERE id_commentaire = :c AND id_user = :u", ['c' => $cid, 'u' => $this->uid])->fetchColumn();
            if ($already > 0) {
                $this->run("DELETE FROM commentaire_like WHERE id_commentaire = :c AND id_user = :u", ['c' => $cid, 'u' => $this->uid]);
            } else {
                $this->run("INSERT INTO commentaire_like (id_commentaire, id_user, date_like) VALUES (:c, :u, NOW())", ['c' => $cid, 'u' => $this->uid]);
            }
        }

        $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
    }

    public function report(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $cid = (int)($_POST['id_commentaire'] ?? 0);
        $pid = (int)($_POST['id_publication'] ?? 0);
        $motif = trim($_POST['motif'] ?? '');

        if (mb_strlen($motif) < 5) {
            $this->mezen_rendez_vous_flash('danger', 'Veuillez préciser le motif du signalement (minimum 5 caractères).');
            $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
        }

        $this->run(
            "INSERT INTO commentaire_signalement (id_commentaire, id_utilisateur, motif, date_signalement)
             VALUES (:c, :u, :m, NOW())",
            [
                'c' => $cid,
                'u' => $this->uid,
                'm' => $motif
            ]
        );

        $this->run("UPDATE commentaire SET statut = 'signale' WHERE id = :id", ['id' => $cid]);

        $this->mezen_rendez_vous_flash('success', 'Merci. Ce commentaire a été signalé pour modération.');
        $this->mezen_rendez_vous_redirect('publication-detail', ['id' => $pid]);
    }
}
