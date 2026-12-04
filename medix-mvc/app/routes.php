<?php
/* Table des routes : "MÉTHODE:route" => [Contrôleur, action] */
return [
  // ----- Site public -----
  'GET:articles'                 => ['ArticleController',       'index'],
  'GET:article'                  => ['ArticleController',       'show'],
  'GET:glycemie'                 => ['GlycemieController',      'index'],

  // ----- Back office : articles -----
  'GET:admin'                    => ['AdminArticleController',  'index'],
  'GET:admin/articles'           => ['AdminArticleController',  'index'],
  'GET:admin/articles/create'    => ['AdminArticleController',  'create'],
  'POST:admin/articles/store'    => ['AdminArticleController',  'store'],
  'GET:admin/articles/edit'      => ['AdminArticleController',  'edit'],
  'POST:admin/articles/update'   => ['AdminArticleController',  'update'],
  'POST:admin/articles/delete'   => ['AdminArticleController',  'delete'],
  'GET:admin/articles/review'   => ['AdminArticleController',  'review'],
  'POST:admin/articles/review'  => ['AdminArticleController',  'reviewDecision'],

  // ----- Back office : profils médecins et patients -----
  'GET:admin/doctors'            => ['AdminDoctorController',   'index'],
  'POST:admin/doctors/create'    => ['AdminDoctorController',   'createDoctor'],
  'POST:admin/patients/create'   => ['AdminDoctorController',   'createPatient'],
  'POST:admin/patients/reassign' => ['AdminDoctorController',   'reassignPatient'],

  // ----- Portail médecin -----
  'GET:doctor/articles'          => ['DoctorController',        'articles'],
  'GET:doctor/articles/create'   => ['DoctorController',        'createArticle'],
  'POST:doctor/articles/store'   => ['DoctorController',        'storeArticle'],
  'GET:doctor/articles/edit'     => ['DoctorController',        'editArticle'],
  'POST:doctor/articles/update'  => ['DoctorController',        'updateArticle'],
  'GET:doctor/patients'          => ['DoctorController',        'patients'],
  'GET:doctor/alerts'            => ['DoctorController',        'alerts'],
  'GET:doctor/patient'           => ['DoctorController',        'patient'],
  'POST:doctor/patient/note'     => ['DoctorController',        'saveNote'],
  'POST:doctor/patient/target'   => ['DoctorController',        'saveTarget'],
  'POST:doctor/patient/recommend'=> ['DoctorController',        'recommend'],
  'GET:doctor/patient/export'    => ['DoctorController',        'exportCsv'],

  // ----- Back office : catégories -----
  'GET:admin/categories'         => ['AdminCategoryController', 'index'],
  'POST:admin/categories/store'  => ['AdminCategoryController', 'store'],
  'POST:admin/categories/update' => ['AdminCategoryController', 'update'],
  'POST:admin/categories/delete' => ['AdminCategoryController', 'delete'],

  // ----- Back office : glycémie -----
  'GET:admin/glycemie'           => ['AdminGlycemieController', 'index'],
  'POST:admin/glycemie/store'    => ['AdminGlycemieController', 'store'],
  'POST:admin/glycemie/delete'   => ['AdminGlycemieController', 'delete'],
];
