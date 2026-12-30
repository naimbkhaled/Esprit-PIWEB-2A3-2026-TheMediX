<?php

class ThamerController
{
    public function index(): void
    {

if (session_status() === PHP_SESSION_NONE) { session_start(); }
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
require_once ROOT . '/app/config/ThamerDatabase.php';
foreach (['Patient', 'Carnet', 'Vaccination'] as $m) require ROOT . '/app/models/Thamer' . $m . 'Model.php';
foreach (['Patient', 'Carnet', 'Vaccination', 'Stats'] as $c) require ROOT . '/app/controllers/Thamer' . $c . 'Controller.php';
$pc = new ThamerPatientController(); $cc = new ThamerCarnetController(); $vc = new ThamerVaccinationController(); $st = new ThamerStatsController();

// ---- which space (doctor / patient / admin) and which page ----
$space = in_array($_GET['space'] ?? '', ['doctor', 'patient', 'admin'], true) ? $_GET['space'] : ($_SESSION['space'] ?? 'doctor');
$_SESSION['space'] = $space;

// autocomplete endpoint (staff only)
if (($_GET['ajax'] ?? '') === 'patients') {
    header('Content-Type: application/json; charset=utf-8');
    if ($space === 'patient') { http_response_code(403); echo '[]'; exit; }
    echo json_encode($pc->search(trim($_GET['q'] ?? '')));
    exit;
}

$pages = ['doctor' => ['overview', 'carnets', 'carnet', 'vaccinations'], 'admin' => ['overview', 'vaccinations', 'carnets', 'carnet'], 'patient' => ['carnet']];
$page = in_array(($_GET['tache_page'] ?? ''), $pages[$space], true) ? $_GET['tache_page'] : $pages[$space][0];
if ($space === 'patient') {
    $patientResources = MergedAuth::linkedResources(6);
    $_SESSION['pid'] = $patientResources[0];
    unset($_GET['pid']);
} elseif (isset($_GET['pid'])) {
    $_SESSION['pid'] = (int) $_GET['pid'];
}
$here = 'index.php?page=thamer_vaccination&' . http_build_query(array_filter(['space' => $space, 'tache_page' => $page, 'id' => $_GET['id'] ?? null,
        'q' => $_GET['q'] ?? null, 'statut' => $_GET['statut'] ?? null, 'tri' => $_GET['tri'] ?? null]));
$errors = []; $old = []; $open = '';

// ---- actions (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? ''; $id = (int) ($_POST['id'] ?? 0); $file = $_FILES['preuve'] ?? null; $ok = ''; $err = '';
    $doctorOnly = ['add_carnet', 'edit_carnet', 'add_vac', 'edit_vac', 'calendar'];
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $err = 'Session expirée, veuillez réessayer.';
    } elseif ($space === 'patient') {
        $err = 'Action non autorisée dans l’espace patient.';
    } elseif ($space !== 'doctor' && in_array($a, $doctorOnly, true)) {
        $err = 'Action réservée au médecin.';
    } elseif ($a === 'add_carnet') {
        $new = !empty($_POST['new_patient']); $pid = (int) ($_POST['patient_id'] ?? 0); $p = null;
        if ($new) {
            $p = new ThamerPatientModel(null, trim($_POST['nom'] ?? ''), trim($_POST['prenom'] ?? ''), $_POST['naissance'] ?? '', trim($_POST['telephone'] ?? ''));
            $errors = $pc->validate($p);
        } elseif (!$pc->find($pid)) $errors['patient_id'] = 'Choisissez un patient dans la liste, ou créez-en un nouveau.';
        elseif ($cc->hasCarnet($pid)) $errors['patient_id'] = 'Ce patient a déjà un carnet.';
        $c = new ThamerCarnetModel(null, $pid, $_POST['groupe'] ?? '', trim($_POST['allergies'] ?? ''));
        $errors += $cc->validate($c);
        if (!$errors) { if ($p) $c->setPatientId($pc->add($p)); $cc->add($c); $ok = 'Carnet créé.'; } else $open = 'dlg-carnet';
    } elseif ($a === 'edit_carnet') {
        $existing = $cc->find($id);
        if (!$existing) $err = 'Carnet introuvable.';
        else {
            $p = new ThamerPatientModel($existing->getPatientId(), trim($_POST['nom'] ?? ''), trim($_POST['prenom'] ?? ''), $_POST['naissance'] ?? '', trim($_POST['telephone'] ?? ''));
            $c = new ThamerCarnetModel($id, $existing->getPatientId(), $_POST['groupe'] ?? '', trim($_POST['allergies'] ?? ''));
            $errors = $pc->validate($p) + $cc->validate($c);
            if (empty($errors['naissance'])) {
                $minDate = thamer_vaccination_db()->prepare('SELECT MIN(date_vaccin) FROM vaccination WHERE carnet_id = ?');
                $minDate->execute([$id]); $min = $minDate->fetchColumn();
                if ($min && $p->getNaissance() > $min) $errors['naissance'] = 'Postérieure à une vaccination déjà enregistrée (' . date('d/m/Y', strtotime($min)) . ').';
            }
            if (!$errors) { $pc->update($p); $cc->update($c); $ok = 'Carnet modifié.'; } else $open = 'dlg-edit-carnet';
        }
    } elseif ($a === 'add_vac' || $a === 'edit_vac') {
        $v = new ThamerVaccinationModel($id, (int) ($_POST['carnet_id'] ?? 0), trim($_POST['vaccin'] ?? ''), (int) ($_POST['dose'] ?? 0),
                             $_POST['date_vaccin'] ?? '', $_POST['prochaine'] ?? '', isset($_POST['fait']));
        if ($a === 'edit_vac') {
            $o = $vc->find($id);
            if (!$o) $err = 'Vaccination introuvable.';
            else $v->setCarnetId($o->getCarnetId());
        }
        if (!$err) {
            if (!($errors = $vc->validate($v, $file))) {
                $v->setPreuve($vc->saveProof($file));
                if ($a === 'add_vac') $vc->add($v); else $vc->update($v, !empty($_POST['remove_preuve']));
                $ok = $a === 'add_vac' ? 'Vaccination ajoutée.' : 'Vaccination modifiée.';
            } else $open = $a === 'add_vac' ? 'dlg-vac' : 'dlg-edit-vac';
        }
    } elseif ($a === 'done') {
        $res = $vc->markDone($id);
        if ($res === true) $ok = 'Marquée comme effectuée.'; else $err = $res;
    } elseif ($a === 'relance') {
        $res = $vc->relancer($id);
        if ($res === true) $ok = 'Rappel envoyé au patient.'; else $err = $res;
    } elseif ($a === 'del_vac') {
        if ($vc->delete($id)) $ok = 'Vaccination supprimée.'; else $err = 'Vaccination introuvable.';
    } elseif ($a === 'del_carnet') {
        if ($cc->delete($id)) { $ok = 'Carnet supprimé.'; if ($page === 'carnet') $_POST['back'] = 'index.php?page=thamer_vaccination&space=doctor&tache_page=carnets'; }
        else $err = 'Carnet introuvable.';
    } elseif ($a === 'calendar') {
        if ($r = $cc->listing('', $id)) {
            $added = $vc->calendar($id, $r[0]['naissance']);
            $ok = $added ? "$added vaccination(s) ajoutée(s) au calendrier." : 'Toutes les doses du calendrier sont déjà présentes.';
        } else $err = 'Carnet introuvable.';
    } else {
        $err = 'Action inconnue.';
    }
    if ($err || !$errors) {
        if ($err) $_SESSION['flash_err'] = $err; else $_SESSION['flash'] = $ok;
        $back = (string) ($_POST['back'] ?? '');
        header('Location: ' . (preg_match('/^index\.php\?[a-z0-9_=&%.\-+]*$/i', $back) ? $back : $here));
        exit;
    }
    $old = $_POST;
}

// ---- edit dialogs open from ?edit_carnet=ID / ?edit_vac=ID ----
if (!$open && $space === 'doctor') {
    if (isset($_GET['edit_carnet']) && ($r = $cc->listing('', (int) $_GET['edit_carnet']))) {
        $open = 'dlg-edit-carnet';
        $old = ['id' => $r[0]['id'], 'nom' => $r[0]['nom'], 'prenom' => $r[0]['prenom'], 'naissance' => $r[0]['naissance'],
                'telephone' => $r[0]['telephone'], 'groupe' => $r[0]['groupe'], 'allergies' => $r[0]['allergies']];
    }
    if (isset($_GET['edit_vac']) && ($o = $vc->find((int) $_GET['edit_vac']))) {
        $open = 'dlg-edit-vac';
        $old = ['id' => $o->getId(), 'vaccin' => $o->getVaccin(), 'dose' => $o->getDose(), 'date_vaccin' => $o->getDateVaccin(),
                'prochaine' => $o->getProchaine(), 'fait' => $o->getFait() ? '1' : '', 'preuve' => $o->getPreuve()];
    }
}

// ---- data of the page ----
$pid = $space === 'patient' ? (int) $_SESSION['pid'] : 0;
$kpi = $st->kpis($pid ?: null); $q = trim($_GET['q'] ?? ''); $statut = $_GET['statut'] ?? ''; $tri = $_GET['tri'] ?? 'desc';
$carnetOptions = $cc->options($pid);
switch ("$space/$page") {
    case 'doctor/overview': $agenda = $st->agenda(7); $late = $st->late(5); $recent = $cc->listing('', 0, 4); break;
    case 'doctor/carnets': case 'admin/carnets': $rows = $cc->listing($q); break;
    case 'doctor/carnet':
    case 'admin/carnet':
        $r = $cc->listing('', (int) ($_GET['id'] ?? 0));
        if (!$r) { header('Location: index.php?page=thamer_vaccination&space=' . $space . '&tache_page=carnets'); exit; }
        $row = $r[0]; $list = $vc->byCarnet($row['id']); break;
    case 'doctor/vaccinations': case 'admin/vaccinations': $rows = $vc->search($q, $statut, $tri); break;
    case 'admin/overview': $weekly = $st->weekly(); $top = $st->top(); $agenda = $st->agenda(7); $late = $st->late(6); break;
    case 'patient/carnet':
        $patientStmt = thamer_vaccination_db()->prepare('SELECT p.id, p.prenom, p.nom FROM patient p JOIN carnet c ON c.patient_id = p.id WHERE p.id = ? ORDER BY p.nom');
        $patientStmt->execute([$pid]);
        $patients = $patientStmt->fetchAll();
        $validIds = array_map('intval', array_column($patients, 'id'));
        if ($patients && !in_array($pid, $validIds, true)) { $pid = (int) $patients[0]['id']; $_SESSION['pid'] = $pid; }
        $r = $pid ? $cc->listing('', 0, 0, $pid) : []; $row = $r[0] ?? null; $list = $row ? $vc->byCarnet($row['id']) : [];
        break;
}
require_once ROOT . '/app/views/thamer_vaccination/partials/ui.php'; require_once ROOT . '/app/views/thamer_vaccination/partials/charts.php';
ob_start();
$viewFile = $page === 'carnet' ? 'doctor_carnet' : "{$space}_{$page}";
require ROOT . "/app/views/thamer_vaccination/{$viewFile}.php";
$content = ob_get_clean();
require ROOT . '/app/views/thamer_vaccination/layout.php';
    }
}
