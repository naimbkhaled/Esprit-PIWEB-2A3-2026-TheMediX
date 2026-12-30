<?php
class RamezFrontCarnetController extends RamezController {
    function index() {
        $carnets = RamezCarnetGlycemiqueRepository::listAll();
        $dash = RamezCarnetGlycemiqueRepository::dashboardStats();
        $this->render('carnet/index', [
            'title'   => 'Mes carnets glycémiques',
            'carnets' => $carnets,
            'summary' => $dash['summary'],
        ]);
    }

    function show() {
        $c = RamezCarnetGlycemiqueRepository::find($this->id()) ?: $this->notFound();
        $mesures = RamezMesureGlycemiqueRepository::byCarnet($c['id']);
        $stats = RamezMesureGlycemiqueRepository::stats($c['id']);
        $mesureErrors = $_SESSION['mesure_errors'] ?? [];
        $mesureOld = $_SESSION['mesure_old'] ?? [];
        unset($_SESSION['mesure_errors'], $_SESSION['mesure_old']);

        $this->render('carnet/show', [
            'title'        => 'Carnet de ' . $c['patient_nom'],
            'carnet'       => $c,
            'mesures'      => $mesures,
            'stats'        => $stats,
            'mesureErrors' => $mesureErrors,
            'mesureOld'    => $mesureOld,
        ]);
    }

    function create() { $this->form([], [], FRONT . '&c=carnet&a=store', 'Créer mon carnet', FRONT); }

    protected function form($item, $errors, $url, $heading, $cancel) {
        $this->render('form', [
            'title'   => $heading === 'Créer mon carnet' ? 'Nouveau carnet' : 'Modifier le carnet',
            'heading' => $heading,
            'fields'  => RamezCarnetGlycemiqueRepository::$fields,
            'item'    => $item,
            'errors'  => $errors,
            'url'     => $url,
            'cancel'  => $cancel,
            'formId'  => 'carnet-form',
        ]);
    }

    function store() {
        $this->post();
        [$d, $e] = RamezController::clean($_POST, RamezCarnetGlycemiqueRepository::$fields, true);
        if ($e) return $this->form($_POST, $e, FRONT . '&c=carnet&a=store', 'Créer mon carnet', FRONT);
        $id = RamezCarnetGlycemiqueRepository::insert($d);
        if (MergedAuth::role() === 'patient') {
            MergedAuth::linkResource(5, (int) $id);
        }
        ramez_glycimie_flash('Carnet créé avec succès.');
        $this->redirect(FRONT . '&c=carnet&a=show&id=' . $id);
    }

    function edit() {
        $c = RamezCarnetGlycemiqueRepository::find($this->id()) ?: $this->notFound();
        $this->form($c, [], FRONT . '&c=carnet&a=update&id=' . $c['id'], 'Modifier le carnet', FRONT . '&c=carnet&a=show&id=' . $c['id']);
    }

    function update() {
        $this->post();
        $id = $this->id();
        RamezCarnetGlycemiqueRepository::find($id) ?: $this->notFound();
        [$d, $e] = RamezController::clean($_POST, RamezCarnetGlycemiqueRepository::$fields, true);
        if ($e) return $this->form($_POST, $e, FRONT . '&c=carnet&a=update&id=' . $id, 'Modifier le carnet', FRONT . '&c=carnet&a=show&id=' . $id);
        RamezCarnetGlycemiqueRepository::update($id, $d);
        ramez_glycimie_flash('Carnet mis à jour.');
        $this->redirect(FRONT . '&c=carnet&a=show&id=' . $id);
    }

    function delete() {
        $this->post();
        $id = $this->id();
        RamezCarnetGlycemiqueRepository::find($id) ?: $this->notFound();
        RamezCarnetGlycemiqueRepository::delete($id);
        if (MergedAuth::role() === 'patient') {
            MergedAuth::unlinkResource(5, $id);
        }
        ramez_glycimie_flash('Carnet supprimé.');
        $this->redirect(FRONT . '&c=carnet');
    }
}
