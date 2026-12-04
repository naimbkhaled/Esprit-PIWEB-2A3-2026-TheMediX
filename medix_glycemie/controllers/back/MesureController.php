<?php
class MesureController extends CrudController {
    protected $model = 'MesureGlycemique';
    protected $route = 'mesure';
    protected $title = 'Mesures glycémiques';
    protected $deletePrompt = 'Supprimer cette mesure glycémique ?';
    protected $cols = [
        'patient_nom' => 'Patient',
        'valeur'      => 'g/L',
        'date_mesure' => 'Date',
        'moment'      => 'Moment',
        'commentaire' => 'Commentaire',
    ];
}
