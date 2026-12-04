<?php
class MesureController extends Controller {
    function store() {
        $this->post();
        $cid = (int)($_POST['carnet_id'] ?? 0);
        CarnetGlycemique::find($cid) ?: $this->notFound();
        [$d, $e] = MesureGlycemique::clean($_POST);
        if ($e) {
            $_SESSION['mesure_errors'] = $e;
            $_SESSION['mesure_old'] = $_POST;
            flash('Veuillez corriger les erreurs dans le formulaire de mesure.', 'err');
            $this->redirect(FRONT . '?c=carnet&a=show&id=' . $cid . '#form-mesure');
        }
        MesureGlycemique::insert($d);
        flash('Mesure enregistrée.');
        $this->redirect(FRONT . '?c=carnet&a=show&id=' . $cid);
    }

    function edit() {
        $m = MesureGlycemique::find($this->id()) ?: $this->notFound();
        $fields = MesureGlycemique::$fields;
        unset($fields['carnet_id']);
        $this->render('form', [
            'title'   => 'Modifier la mesure',
            'heading' => 'Modifier la mesure glycémique',
            'fields'  => $fields,
            'item'    => $m,
            'errors'  => [],
            'url'     => FRONT . '?c=mesure&a=update&id=' . $m['id'],
            'cancel'  => FRONT . '?c=carnet&a=show&id=' . $m['carnet_id'],
            'hidden'  => ['carnet_id'],
            'extraHidden' => ['carnet_id' => $m['carnet_id']],
            'formId'  => 'mesure-edit-form',
        ]);
    }

    function update() {
        $this->post();
        $id = $this->id();
        $m = MesureGlycemique::find($id) ?: $this->notFound();
        $post = $_POST;
        $post['carnet_id'] = $m['carnet_id'];
        [$d, $e] = MesureGlycemique::clean($post);
        if ($e) {
            $fields = MesureGlycemique::$fields;
            unset($fields['carnet_id']);
            return $this->render('form', [
                'title'   => 'Modifier la mesure',
                'heading' => 'Modifier la mesure glycémique',
                'fields'  => $fields,
                'item'    => $post,
                'errors'  => $e,
                'url'     => FRONT . '?c=mesure&a=update&id=' . $id,
                'cancel'  => FRONT . '?c=carnet&a=show&id=' . $m['carnet_id'],
                'extraHidden' => ['carnet_id' => $m['carnet_id']],
                'formId'  => 'mesure-edit-form',
            ]);
        }
        MesureGlycemique::update($id, $d);
        flash('Mesure modifiée.');
        $this->redirect(FRONT . '?c=carnet&a=show&id=' . $m['carnet_id']);
    }

    function delete() {
        $this->post();
        $id = $this->id();
        $m = MesureGlycemique::find($id) ?: $this->notFound();
        MesureGlycemique::delete($id);
        flash('Mesure supprimée.');
        $this->redirect(FRONT . '?c=carnet&a=show&id=' . $m['carnet_id']);
    }
}
