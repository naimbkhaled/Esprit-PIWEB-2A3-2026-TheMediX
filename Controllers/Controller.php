<?php
// =============================================================================
// CONTROLLER de base : rendu des vues, requêtes PDO préparées, upload, Excel
// =============================================================================
abstract class Controller
{
    protected PDO $db;
    protected const STATUTS = ['en_attente', 'approuve', 'rejete', 'bloque'];

    public function __construct()
    {
        $this->db = getConnexion();
    }

    protected function currentUserId(): int
    {
        if (empty($_SESSION['patient_id'])) {
            try {
                $id = $this->run("SELECT id FROM user WHERE role = 'patient' ORDER BY id LIMIT 1")->fetchColumn();
                $_SESSION['patient_id'] = $id ? (int)$id : 2;
            } catch (Exception $e) {
                $_SESSION['patient_id'] = 2;
            }
        }
        return (int)$_SESSION['patient_id'];
    }

    protected function currentUser(): ?User
    {
        $id = $this->currentUserId();
        $row = $this->run("SELECT * FROM user WHERE id = :id", ['id' => $id])->fetch();
        if (!$row) return null;
        return new User(
            (int)$row['id'],
            $row['nom'],
            $row['prenom'],
            $row['email'],
            $row['identifiant'],
            $row['mot_de_passe'],
            $row['role']
        );
    }

    protected function currentAdmin(): ?User
    {
        if (empty($_SESSION['admin_id'])) return null;
        $row = $this->run("SELECT * FROM user WHERE id = :id AND role = 'admin'", ['id' => (int)$_SESSION['admin_id']])->fetch();
        if (!$row) return null;
        return new User(
            (int)$row['id'],
            $row['nom'],
            $row['prenom'],
            $row['email'],
            $row['identifiant'],
            $row['mot_de_passe'],
            $row['role']
        );
    }

    protected function render(
        string $view,
        array $data = [],
        string $layout = 'front',
        string $title = 'THE MEDIX',
        string $currentPage = '',
        string $headerTitle = ''
    ): void {
        extract($data);
        $user = ($layout === 'back') ? $this->currentAdmin() : $this->currentUser();
        $pageHeading = $headerTitle !== '' ? $headerTitle : $title;
        ob_start();
        require __DIR__ . '/../Views/' . $view . '.php';
        $content = ob_get_clean();
        require __DIR__ . '/../Views/layouts/' . $layout . '.php';
    }

    protected function renderPartial(string $partial, array $data = []): string
    {
        extract($data);
        ob_start();
        require __DIR__ . '/../Views/' . $partial . '.php';
        return ob_get_clean();
    }

    protected function jsonResponse(array $payload, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $page, array $params = []): void
    {
        header('Location: ' . url($page, $params));
        exit;
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function flash(string $type, string $msg): void
    {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    }

    protected function csrfCheck(): void
    {
        if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            http_response_code(403);
            die('Jeton CSRF invalide.');
        }
    }

    protected function run(string $sql, array $p = []): PDOStatement
    {
        $st = $this->db->prepare($sql);
        foreach ($p as $k => $v) {
            $st->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $st->execute();
        return $st;
    }

    protected function uploadFile(array $file, string $subDir, array $allowedExts, int $maxBytes, ?string &$error = null): ?string
    {
        if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Erreur lors du téléversement du fichier (code ' . $file['error'] . ').';
            return null;
        }
        if ($file['size'] > $maxBytes) {
            $mb = round($maxBytes / (1024 * 1024), 1);
            $error = "Le fichier dépasse la taille maximale autorisée ({$mb} Mo).";
            return null;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            $error = 'Format de fichier non autorisé (' . implode(', ', $allowedExts) . ').';
            return null;
        }

        $baseDir = __DIR__ . '/../uploads/' . trim($subDir, '/');
        if (!is_dir($baseDir)) {
            mkdir($baseDir, 0777, true);
        }

        $filename = uniqid('medix_', true) . '.' . $ext;
        $dest = $baseDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $error = 'Impossible d’enregistrer le fichier sur le serveur.';
            return null;
        }

        return 'uploads/' . trim($subDir, '/') . '/' . $filename;
    }

    protected function hydrateGroupe(array $r): Groupe
    {
        return new Groupe(
            (int)$r['id'],
            $r['nom'],
            $r['description'],
            $r['regles'],
            $r['logo'] ?? null,
            $r['statut'],
            $r['motif_rejet'] ?? null,
            $r['date_creation'],
            (int)$r['id_createur'],
            $r['nom_createur'] ?? '',
            (int)($r['nb_membres'] ?? 0),
            (bool)($r['est_membre'] ?? false),
            $r['statut_adhesion'] ?? null,
            (bool)($r['est_createur'] ?? false),
            (int)($r['nb_publications'] ?? 0),
            (int)($r['nb_commentaires'] ?? 0)
        );
    }

    protected function hydratePublication(array $r): Publication
    {
        return new Publication(
            (int)$r['id'],
            $r['titre'],
            $r['contenu'],
            $r['categorie'],
            $r['type_publication'],
            $r['image_path'] ?? null,
            $r['fichier_path'] ?? null,
            $r['fichier_nom'] ?? null,
            $r['lien_externe'] ?? null,
            $r['statut'],
            $r['date_publication'],
            (int)$r['id_utilisateur'],
            $r['nom_auteur'] ?? '',
            (int)$r['id_groupe'],
            $r['nom_groupe'] ?? '',
            (int)($r['nb_likes'] ?? 0),
            (int)($r['nb_dislikes'] ?? 0),
            (int)($r['nb_commentaires'] ?? 0),
            $r['user_reaction'] ?? null
        );
    }

    protected function hydrateCommentaire(array $r): Commentaire
    {
        return new Commentaire(
            (int)$r['id'],
            $r['contenu'],
            $r['date_commentaire'],
            (int)$r['id_publication'],
            (int)$r['id_utilisateur'],
            $r['nom_auteur'] ?? '',
            isset($r['id_parent']) && $r['id_parent'] !== null ? (int)$r['id_parent'] : null,
            $r['statut'],
            (int)($r['nb_likes'] ?? 0),
            (bool)($r['est_like'] ?? false),
            $r['reponses'] ?? [],
            $r['titre_publication'] ?? null,
            $r['nom_groupe'] ?? null
        );
    }

    private function beginExcelDoc(string $filenamePrefix, string $title, string $filtreLabel, string $exportedBy, int $colspan): void
    {
        $dateExport = date('d/m/Y à H:i');
        $fileDate = date('Y-m-d_H-i');

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filenamePrefix . '_' . $fileDate . '.xls"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo "\xEF\xBB\xBF";
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><style>';
        echo 'body { font-family: "Segoe UI", Arial, sans-serif; color: #1e293b; }';
        echo '.title-banner { background-color: #0e7490; color: #ffffff; font-size: 16pt; font-weight: bold; padding: 12px; text-align: left; }';
        echo '.meta-row { background-color: #ecfeff; color: #155e75; font-size: 10pt; padding: 6px 10px; border: 1px solid #a5f3fc; }';
        echo 'th { background-color: #0891b2; color: #ffffff; font-weight: bold; padding: 9px 10px; border: 1px solid #0e7490; text-align: left; font-size: 10.5pt; }';
        echo 'td { padding: 8px 10px; border: 1px solid #cbd5e1; vertical-align: middle; font-size: 10pt; }';
        echo '.alt { background-color: #f8fafc; }';
        echo '.num { text-align: center; font-weight: bold; }';
        echo '.st-ok { background-color: #dcfce7; color: #166534; font-weight: bold; text-align: center; }';
        echo '.st-warn { background-color: #fef3c7; color: #92400e; font-weight: bold; text-align: center; }';
        echo '.st-bad { background-color: #fee2e2; color: #991b1b; font-weight: bold; text-align: center; }';
        echo '.total-row td { background-color: #e0f2fe; color: #0c4a6e; font-weight: bold; border-top: 2px solid #0284c7; }';
        echo '</style></head><body>';

        $halfA = (int)floor($colspan / 2);
        $halfB = $colspan - $halfA;
        echo '<table cellspacing="0" cellpadding="0">';
        echo '<tr><td colspan="' . $colspan . '" class="title-banner">' . e($title) . '</td></tr>';
        echo '<tr><td colspan="' . $halfA . '" class="meta-row"><strong>Date d’exportation :</strong> ' . e($dateExport) . '</td>';
        echo '<td colspan="' . $halfB . '" class="meta-row"><strong>Filtre :</strong> ' . e($filtreLabel) . ' &nbsp;|&nbsp; <strong>Par :</strong> ' . e($exportedBy) . '</td></tr>';
        echo '<tr><td colspan="' . $colspan . '" style="border:none;height:8px;"></td></tr>';
    }

    protected function exporterExcel(array $groupes, string $filtreLabel = 'Tous les groupes', ?string $exportedBy = null): void
    {
        $user = $exportedBy ?: (($u = $this->currentUser()) ? $u->getNomComplet() : 'Patient');
        $this->beginExcelDoc('THE_MEDIX_Groupes', 'THE MEDIX — Exportation des Groupes de Soutien', $filtreLabel, $user, 10);

        echo '<thead><tr>';
        echo '<th>ID</th><th>Nom du groupe</th><th>Description</th><th>Règles</th><th>Statut</th><th>Créateur</th><th>Membres</th><th>Publications</th><th>Commentaires</th><th>Date de création</th>';
        echo '</tr></thead><tbody>';

        $totalM = 0; $totalP = 0; $totalC = 0;
        $labels = ['approuve' => 'Approuvé', 'en_attente' => 'En attente', 'rejete' => 'Rejeté', 'bloque' => 'Bloqué'];
        $clsMap = ['approuve' => 'st-ok', 'en_attente' => 'st-warn', 'rejete' => 'st-bad', 'bloque' => 'st-bad'];

        foreach ($groupes as $i => $g) {
            $rc = ($i % 2 === 1) ? ' class="alt"' : '';
            $st = $g->getStatut();
            $totalM += $g->getNbMembres();
            $totalP += $g->getNbPublications();
            $totalC += $g->getNbCommentaires();
            echo "<tr$rc>";
            echo '<td class="num">#' . $g->getId() . '</td>';
            echo '<td><strong>' . e($g->getNom()) . '</strong></td>';
            echo '<td>' . e($g->getDescription()) . '</td>';
            echo '<td>' . e($g->getRegles()) . '</td>';
            echo '<td class="' . ($clsMap[$st] ?? '') . '">' . e($labels[$st] ?? $st) . '</td>';
            echo '<td>' . e($g->getNomCreateur()) . '</td>';
            echo '<td class="num">' . $g->getNbMembres() . '</td>';
            echo '<td class="num">' . $g->getNbPublications() . '</td>';
            echo '<td class="num">' . $g->getNbCommentaires() . '</td>';
            echo '<td style="text-align:center;">' . e(date('d/m/Y H:i', strtotime($g->getDateCreation()))) . '</td>';
            echo '</tr>';
        }
        echo '<tr class="total-row"><td colspan="6" style="text-align:right;">TOTAUX (' . count($groupes) . ' groupe(s)) :</td>';
        echo '<td class="num">' . $totalM . '</td><td class="num">' . $totalP . '</td><td class="num">' . $totalC . '</td><td style="text-align:center;">' . e(date('d/m/Y H:i')) . '</td></tr>';
        echo '</tbody></table></body></html>';
        exit;
    }

    protected function exporterPublicationsExcel(array $publications, string $filtreLabel = 'Toutes les publications', string $exportedBy = 'Administrateur'): void
    {
        $this->beginExcelDoc('THE_MEDIX_Publications', 'THE MEDIX — Exportation des Publications', $filtreLabel, $exportedBy, 10);

        echo '<thead><tr>';
        echo '<th>ID</th><th>Titre</th><th>Contenu</th><th>Groupe</th><th>Catégorie</th><th>Type</th><th>Auteur</th><th>Statut</th><th>Likes / Comms</th><th>Date</th>';
        echo '</tr></thead><tbody>';

        $labels = ['publiee' => 'Publiée', 'masquee' => 'Masquée', 'signalee' => 'Signalée', 'supprimee' => 'Supprimée'];
        $clsMap = ['publiee' => 'st-ok', 'masquee' => 'st-warn', 'signalee' => 'st-bad', 'supprimee' => 'st-bad'];

        foreach ($publications as $i => $p) {
            $rc = ($i % 2 === 1) ? ' class="alt"' : '';
            $st = $p->getStatut();
            echo "<tr$rc>";
            echo '<td class="num">#' . $p->getId() . '</td>';
            echo '<td><strong>' . e($p->getTitre()) . '</strong></td>';
            echo '<td>' . e(mb_strimwidth($p->getContenu(), 0, 180, '...')) . '</td>';
            echo '<td>' . e($p->getNomGroupe()) . '</td>';
            echo '<td>' . e($p->getCategorie()) . '</td>';
            echo '<td>' . e(ucfirst($p->getTypePublication())) . '</td>';
            echo '<td>' . e($p->getNomAuteur()) . '</td>';
            echo '<td class="' . ($clsMap[$st] ?? '') . '">' . e($labels[$st] ?? $st) . '</td>';
            echo '<td class="num">' . $p->getNbLikes() . ' / ' . $p->getNbCommentaires() . '</td>';
            echo '<td style="text-align:center;">' . e(date('d/m/Y H:i', strtotime($p->getDatePublication()))) . '</td>';
            echo '</tr>';
        }
        echo '<tr class="total-row"><td colspan="10" style="text-align:right;">Total exporté : ' . count($publications) . ' publication(s) — le ' . e(date('d/m/Y à H:i')) . '</td></tr>';
        echo '</tbody></table></body></html>';
        exit;
    }

    protected function exporterCommentairesExcel(array $commentaires, string $filtreLabel = 'Commentaires', string $exportedBy = 'Administrateur'): void
    {
        $this->beginExcelDoc('THE_MEDIX_Commentaires', 'THE MEDIX — Exportation des Commentaires', $filtreLabel, $exportedBy, 7);

        echo '<thead><tr>';
        echo '<th>ID</th><th>Commentaire</th><th>Publication</th><th>Groupe</th><th>Auteur</th><th>Statut</th><th>Date</th>';
        echo '</tr></thead><tbody>';

        $labels = ['publie' => 'Publié', 'masque' => 'Masqué', 'signale' => 'Signalé', 'supprime' => 'Supprimé'];
        $clsMap = ['publie' => 'st-ok', 'masque' => 'st-warn', 'signale' => 'st-bad', 'supprime' => 'st-bad'];

        foreach ($commentaires as $i => $c) {
            $rc = ($i % 2 === 1) ? ' class="alt"' : '';
            $st = $c->getStatut();
            echo "<tr$rc>";
            echo '<td class="num">#' . $c->getId() . '</td>';
            echo '<td>' . e($c->getContenu()) . '</td>';
            echo '<td>' . e($c->getTitrePublication() ?? '') . '</td>';
            echo '<td>' . e($c->getNomGroupe() ?? '') . '</td>';
            echo '<td>' . e($c->getNomAuteur()) . '</td>';
            echo '<td class="' . ($clsMap[$st] ?? '') . '">' . e($labels[$st] ?? $st) . '</td>';
            echo '<td style="text-align:center;">' . e(date('d/m/Y H:i', strtotime($c->getDateCommentaire()))) . '</td>';
            echo '</tr>';
        }
        echo '<tr class="total-row"><td colspan="7" style="text-align:right;">Total exporté : ' . count($commentaires) . ' commentaire(s) — le ' . e(date('d/m/Y à H:i')) . '</td></tr>';
        echo '</tbody></table></body></html>';
        exit;
    }
}
