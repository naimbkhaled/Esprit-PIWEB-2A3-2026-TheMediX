<?php
class RamezFrontMesureController extends RamezController {
    function store() {
        $this->post();
        $cid = (int)($_POST['carnet_id'] ?? 0);
        RamezCarnetGlycemiqueRepository::find($cid) ?: $this->notFound();
        [$d, $e] = RamezController::clean($_POST, RamezMesureGlycemiqueRepository::$fields);
        if ($e) {
            $_SESSION['mesure_errors'] = $e;
            $_SESSION['mesure_old'] = $_POST;
            ramez_glycimie_flash('Veuillez corriger les erreurs dans le formulaire de mesure.', 'err');
            $this->redirect(FRONT . '&c=carnet&a=show&id=' . $cid . '#form-mesure');
        }
        RamezMesureGlycemiqueRepository::insert($d);
        ramez_glycimie_flash('Mesure enregistrée.');
        $this->redirect(FRONT . '&c=carnet&a=show&id=' . $cid);
    }

    function edit() {
        $m = RamezMesureGlycemiqueRepository::find($this->id()) ?: $this->notFound();
        $fields = RamezMesureGlycemiqueRepository::$fields;
        unset($fields['carnet_id']);
        $this->render('form', [
            'title'   => 'Modifier la mesure',
            'heading' => 'Modifier la mesure glycémique',
            'fields'  => $fields,
            'item'    => $m,
            'errors'  => [],
            'url'     => FRONT . '&c=mesure&a=update&id=' . $m['id'],
            'cancel'  => FRONT . '&c=carnet&a=show&id=' . $m['carnet_id'],
            'hidden'  => ['carnet_id'],
            'extraHidden' => ['carnet_id' => $m['carnet_id']],
            'formId'  => 'mesure-edit-form',
        ]);
    }

    function update() {
        $this->post();
        $id = $this->id();
        $m = RamezMesureGlycemiqueRepository::find($id) ?: $this->notFound();
        $post = $_POST;
        $post['carnet_id'] = $m['carnet_id'];
        [$d, $e] = RamezController::clean($post, RamezMesureGlycemiqueRepository::$fields);
        if ($e) {
            $fields = RamezMesureGlycemiqueRepository::$fields;
            unset($fields['carnet_id']);
            return $this->render('form', [
                'title'   => 'Modifier la mesure',
                'heading' => 'Modifier la mesure glycémique',
                'fields'  => $fields,
                'item'    => $post,
                'errors'  => $e,
                'url'     => FRONT . '&c=mesure&a=update&id=' . $id,
                'cancel'  => FRONT . '&c=carnet&a=show&id=' . $m['carnet_id'],
                'extraHidden' => ['carnet_id' => $m['carnet_id']],
                'formId'  => 'mesure-edit-form',
            ]);
        }
        RamezMesureGlycemiqueRepository::update($id, $d);
        ramez_glycimie_flash('Mesure modifiée.');
        $this->redirect(FRONT . '&c=carnet&a=show&id=' . $m['carnet_id']);
    }

    function delete() {
        $this->post();
        $id = $this->id();
        $m = RamezMesureGlycemiqueRepository::find($id) ?: $this->notFound();
        RamezMesureGlycemiqueRepository::delete($id);
        ramez_glycimie_flash('Mesure supprimée.');
        $this->redirect(FRONT . '&c=carnet&a=show&id=' . $m['carnet_id']);
    }
}
