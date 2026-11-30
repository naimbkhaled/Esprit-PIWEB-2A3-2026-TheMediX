<?php
// =============================================================================
// CONTROLLER Commentaire : gestion des commentaires sous les publications (Front-Office)
// =============================================================================
class CommentaireController extends Controller
{
    private int $uid;

    public function __construct()
    {
        parent::__construct();
        $this->uid = $this->currentUserId();
    }

    private function estMembreDePublication(int $pid): bool
    {
        $gid = (int)$this->run("SELECT id_groupe FROM publication WHERE id = :id", ['id' => $pid])->fetchColumn();
        if (!$gid) return false;
        $n = (int)$this->run("SELECT COUNT(*) FROM membre_groupe WHERE id_user = :u AND id_groupe = :g AND statut = 'accepte'", ['u' => $this->uid, 'g' => $gid])->fetchColumn();
        return $n > 0;
    }

    public function save(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $pid = (int)($_POST['id_publication'] ?? 0);
        $cid = (int)($_POST['id_commentaire'] ?? 0);
        $parentId = !empty($_POST['id_parent']) ? (int)$_POST['id_parent'] : null;
        $contenu = trim($_POST['contenu'] ?? '');

        if (!$this->estMembreDePublication($pid)) {
            $this->flash('danger', 'Vous devez être membre du groupe pour commenter cette publication.');
            $this->redirect('groupes');
        }

        if (mb_strlen($contenu) < 3) {
            $this->flash('danger', 'Votre commentaire doit comporter au moins 3 caractères.');
            $this->redirect('publication-detail', ['id' => $pid]);
        }

        if ($cid > 0) {
            // Modification d'un commentaire existant : seul l'auteur peut modifier
            $comm = $this->run("SELECT id_utilisateur FROM commentaire WHERE id = :id", ['id' => $cid])->fetch();
            if (!$comm || (int)$comm['id_utilisateur'] !== $this->uid) {
                $this->flash('danger', 'Accès refusé : vous ne pouvez modifier que votre propre commentaire.');
                $this->redirect('publication-detail', ['id' => $pid]);
            }

            $this->run("UPDATE commentaire SET contenu = :c WHERE id = :id AND id_utilisateur = :uid", [
                'c'   => $contenu,
                'id'  => $cid,
                'uid' => $this->uid
            ]);
            $this->flash('success', 'Votre commentaire a été modifié.');
        } else {
            // Nouveau commentaire ou réponse
            $this->run("INSERT INTO commentaire (contenu, date_commentaire, id_publication, id_utilisateur, id_parent, statut)
                        VALUES (:c, NOW(), :pid, :uid, :parent, 'publie')", [
                'c'      => $contenu,
                'pid'    => $pid,
                'uid'    => $this->uid,
                'parent' => $parentId
            ]);
            $this->flash('success', $parentId ? 'Votre réponse a été publiée.' : 'Votre commentaire a été publié.');
        }

        $this->redirect('publication-detail', ['id' => $pid]);
    }

    public function delete(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $cid = (int)($_POST['id_commentaire'] ?? 0);
        $pid = (int)($_POST['id_publication'] ?? 0);

        // Seul l'auteur peut supprimer son propre commentaire
        $comm = $this->run("SELECT id_utilisateur, id_publication FROM commentaire WHERE id = :id", ['id' => $cid])->fetch();
        if (!$comm || (int)$comm['id_utilisateur'] !== $this->uid) {
            $this->flash('danger', 'Accès refusé : vous ne pouvez supprimer que votre propre commentaire.');
            $this->redirect('publication-detail', ['id' => $pid]);
        }

        $this->run("DELETE FROM commentaire WHERE id = :id AND id_utilisateur = :uid", ['id' => $cid, 'uid' => $this->uid]);
        $this->flash('success', 'Votre commentaire a été supprimé.');
        $this->redirect('publication-detail', ['id' => (int)$comm['id_publication']]);
    }

    public function toggleLike(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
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

        $this->redirect('publication-detail', ['id' => $pid]);
    }

    public function report(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $cid = (int)($_POST['id_commentaire'] ?? 0);
        $pid = (int)($_POST['id_publication'] ?? 0);
        $motif = trim($_POST['motif'] ?? '');

        if (mb_strlen($motif) < 5) {
            $this->flash('danger', 'Veuillez préciser le motif du signalement (minimum 5 caractères).');
            $this->redirect('publication-detail', ['id' => $pid]);
        }

        $this->run("INSERT INTO commentaire_signalement (id_commentaire, id_utilisateur, motif, date_signalement)
                    VALUES (:c, :u, :m, NOW())", [
            'c' => $cid,
            'u' => $this->uid,
            'm' => $motif
        ]);

        $this->run("UPDATE commentaire SET statut = 'signale' WHERE id = :id", ['id' => $cid]);

        $this->flash('success', 'Merci. Ce commentaire a été signalé pour contenu inapproprié ou conseil médical dangereux.');
        $this->redirect('publication-detail', ['id' => $pid]);
    }
}
