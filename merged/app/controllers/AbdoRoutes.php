<?php
/* Table des routes : "MÉTHODE:route" => [Contrôleur, action] */
return [
  // ----- Site public -----
  'GET:articles'                 => ['AbdoArticleController',       'index'],
  'GET:article'                  => ['AbdoArticleController',       'show'],
  'GET:glycemie'                 => ['AbdoGlycemieController',      'index'],

  // ----- Back office : articles -----
  'GET:admin'                    => ['AbdoAdminArticleController',  'index'],
  'GET:admin/articles'           => ['AbdoAdminArticleController',  'index'],
  'GET:admin/articles/create'    => ['AbdoAdminArticleController',  'create'],
  'POST:admin/articles/store'    => ['AbdoAdminArticleController',  'store'],
  'GET:admin/articles/edit'      => ['AbdoAdminArticleController',  'edit'],
  'POST:admin/articles/update'   => ['AbdoAdminArticleController',  'update'],
  'POST:admin/articles/delete'   => ['AbdoAdminArticleController',  'delete'],
  'GET:admin/articles/review'   => ['AbdoAdminArticleController',  'review'],
  'POST:admin/articles/review'  => ['AbdoAdminArticleController',  'reviewDecision'],

  // ----- Back office : profils médecins et patients -----
  'GET:admin/doctors'            => ['AbdoAdminDoctorController',   'index'],
  'POST:admin/doctors/create'    => ['AbdoAdminDoctorController',   'createDoctor'],
  'POST:admin/patients/create'   => ['AbdoAdminDoctorController',   'createPatient'],
  'POST:admin/patients/reassign' => ['AbdoAdminDoctorController',   'reassignPatient'],

  // ----- Portail médecin -----
  'GET:doctor/articles'          => ['AbdoDoctorController',        'articles'],
  'GET:doctor/articles/create'   => ['AbdoDoctorController',        'createArticle'],
  'POST:doctor/articles/store'   => ['AbdoDoctorController',        'storeArticle'],
  'GET:doctor/articles/edit'     => ['AbdoDoctorController',        'editArticle'],
  'POST:doctor/articles/update'  => ['AbdoDoctorController',        'updateArticle'],
  'GET:doctor/patients'          => ['AbdoDoctorController',        'patients'],
  'GET:doctor/alerts'            => ['AbdoDoctorController',        'alerts'],
  'GET:doctor/patient'           => ['AbdoDoctorController',        'patient'],
  'POST:doctor/patient/note'     => ['AbdoDoctorController',        'saveNote'],
  'POST:doctor/patient/target'   => ['AbdoDoctorController',        'saveTarget'],
  'POST:doctor/patient/recommend'=> ['AbdoDoctorController',        'recommend'],
  'GET:doctor/patient/export'    => ['AbdoDoctorController',        'exportCsv'],

  // ----- Back office : catégories -----
  'GET:admin/categories'         => ['AbdoAdminCategoryController', 'index'],
  'POST:admin/categories/store'  => ['AbdoAdminCategoryController', 'store'],
  'POST:admin/categories/update' => ['AbdoAdminCategoryController', 'update'],
  'POST:admin/categories/delete' => ['AbdoAdminCategoryController', 'delete'],

  // ----- Back office : glycémie -----
  'GET:admin/glycemie'           => ['AbdoAdminGlycemieController', 'index'],
  'POST:admin/glycemie/store'    => ['AbdoAdminGlycemieController', 'store'],
  'POST:admin/glycemie/delete'   => ['AbdoAdminGlycemieController', 'delete'],
];
