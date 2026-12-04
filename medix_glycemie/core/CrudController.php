<?php
/** CRUD générique du back office. */
abstract class CrudController extends Controller {
    protected $model;
    protected $route;
    protected $title;
    protected $cols = [];
    protected $deletePrompt = 'Supprimer cet enregistrement ?';

    protected function url($a, $extra = '') { return ADMIN . '?c=' . $this->route . '&a=' . $a . $extra; }

    protected function form($item, $errors, $url, $heading) {
        $m = $this->model;
        $this->render('form', [
            'title'   => $this->title,
            'heading' => $heading,
            'fields'  => $m::$fields,
            'item'    => $item,
            'errors'  => $errors,
            'url'     => $url,
            'cancel'  => $this->url('index'),
            'formId'  => 'crud-' . $this->route,
        ]);
    }

    function index() {
        $m = $this->model;
        $this->render('crud/index', [
            'title'        => $this->title,
            'items'        => $m::listAll(),
            'cols'         => $this->cols,
            'route'        => $this->route,
            'deletePrompt' => $this->deletePrompt,
        ]);
    }

    function create() { $this->form($_GET, [], $this->url('store'), 'Ajouter'); }

    function store() {
        $this->post();
        $m = $this->model;
        [$d, $e] = $m::clean($_POST);
        if ($e) return $this->form($_POST, $e, $this->url('store'), 'Ajouter');
        $m::insert($d);
        flash('Enregistrement ajouté.');
        $this->redirect($this->url('index'));
    }

    function edit() {
        $m = $this->model;
        $i = $m::find($this->id()) ?: $this->notFound();
        $this->form($i, [], $this->url('update', '&id=' . $i['id']), 'Modifier');
    }

    function update() {
        $this->post();
        $m = $this->model;
        $id = $this->id();
        $m::find($id) ?: $this->notFound();
        [$d, $e] = $m::clean($_POST);
        if ($e) return $this->form($_POST, $e, $this->url('update', '&id=' . $id), 'Modifier');
        $m::update($id, $d);
        flash('Enregistrement modifié.');
        $this->redirect($this->url('index'));
    }

    function delete() {
        $this->post();
        $m = $this->model;
        $id = $this->id();
        $m::find($id) ?: $this->notFound();
        $m::delete($id);
        flash('Enregistrement supprimé.');
        $this->redirect($this->url('index'));
    }
}
