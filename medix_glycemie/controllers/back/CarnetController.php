<?php
class CarnetController extends CrudController {
    protected $model = 'CarnetGlycemique';
    protected $route = 'carnet';
    protected $title = 'Carnets glycémiques';
    protected $deletePrompt = 'Supprimer ce carnet et toutes ses mesures ?';
    protected $cols = [
        'patient_nom'  => 'Patient',
        'type_diabete' => 'Type',
        'objectif_min' => 'Min',
        'objectif_max' => 'Max',
        'nb'           => 'Mesures',
        'moyenne'      => 'Moyenne',
    ];
}
