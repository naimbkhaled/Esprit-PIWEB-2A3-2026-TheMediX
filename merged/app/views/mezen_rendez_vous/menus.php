<?php

declare(strict_types=1);

return [
    'patient' => [
        [
            'key' => 'dashboard',
            'label' => 'Tableau de bord',
            'icon' => 'home',
            'page' => 'patient_dashboard',
            'pages' => ['patient_dashboard'],
            'items' => [],
        ],
        [
            'key' => 'rendez_vous',
            'label' => 'Rendez-vous',
            'icon' => 'calendar',
            'pages' => [
                'patient_rdv',
                'patient_rdv_create',
                'patient_rdv_show',
                'patient_rdv_edit',
                'patient_fiches',
                'patient_fiche_form',
                'patient_fiche_show',
            ],
            'items' => [
                [
                    'label' => 'Mes rendez-vous',
                    'page' => 'patient_rdv',
                    'icon' => 'calendar',
                    'pages' => ['patient_rdv', 'patient_rdv_show', 'patient_rdv_edit'],
                ],
                [
                    'label' => 'Prendre un rendez-vous',
                    'page' => 'patient_rdv_create',
                    'icon' => 'stethoscope',
                    'pages' => ['patient_rdv_create'],
                ],
                [
                    'label' => 'Fiches de préparation',
                    'page' => 'patient_fiches',
                    'icon' => 'file-text',
                    'pages' => ['patient_fiches', 'patient_fiche_form', 'patient_fiche_show'],
                ],
            ],
        ],
        [
            'key' => 'ordonnances',
            'label' => 'Ordonnances',
            'icon' => 'pill',
            'pages' => ['patient_ordonnances', 'patient_ordonnance_show'],
            'items' => [
                [
                    'label' => 'Mes ordonnances',
                    'page' => 'patient_ordonnances',
                    'icon' => 'pill',
                    'pages' => ['patient_ordonnances', 'patient_ordonnance_show'],
                ],
            ],
        ],
        [
            'key' => 'profil',
            'label' => 'Profil',
            'icon' => 'user',
            'pages' => ['profile', 'profile_password'],
            'items' => [
                [
                    'label' => 'Mon profil',
                    'page' => 'profile',
                    'icon' => 'user',
                    'pages' => ['profile'],
                ],
                [
                    'label' => 'Changer le mot de passe',
                    'page' => 'profile_password',
                    'icon' => 'shield',
                    'pages' => ['profile_password'],
                ],
            ],
        ],
    ],
    'medecin' => [
        [
            'key' => 'dashboard',
            'label' => 'Tableau de bord',
            'icon' => 'home',
            'page' => 'doctor_dashboard',
            'pages' => ['doctor_dashboard'],
            'items' => [],
        ],
        [
            'key' => 'rendez_vous',
            'label' => 'Rendez-vous',
            'icon' => 'calendar',
            'pages' => [
                'doctor_rdv_today',
                'doctor_rdv_pending',
                'doctor_rdv_history',
                'doctor_rdv_show',
                'doctor_fiche_show',
            ],
            'items' => [
                [
                    'label' => 'Agenda du jour',
                    'page' => 'doctor_rdv_today',
                    'icon' => 'calendar',
                    'pages' => ['doctor_rdv_today'],
                ],
                [
                    'label' => 'Demandes en attente',
                    'page' => 'doctor_rdv_pending',
                    'icon' => 'stethoscope',
                    'pages' => ['doctor_rdv_pending'],
                ],
                [
                    'label' => 'Historique',
                    'page' => 'doctor_rdv_history',
                    'icon' => 'file-text',
                    'pages' => ['doctor_rdv_history', 'doctor_rdv_show', 'doctor_fiche_show'],
                ],
            ],
        ],
        [
            'key' => 'patients',
            'label' => 'Patients',
            'icon' => 'users',
            'pages' => ['doctor_patients', 'doctor_patient_show'],
            'items' => [
                [
                    'label' => 'Mes patients',
                    'page' => 'doctor_patients',
                    'icon' => 'users',
                    'pages' => ['doctor_patients', 'doctor_patient_show'],
                ],
            ],
        ],
        [
            'key' => 'ordonnances',
            'label' => 'Ordonnances',
            'icon' => 'pill',
            'pages' => [
                'doctor_ordonnances',
                'doctor_ordonnance_create',
                'doctor_ordonnance_show',
                'doctor_ordonnance_edit',
            ],
            'items' => [
                [
                    'label' => 'Toutes les ordonnances',
                    'page' => 'doctor_ordonnances',
                    'icon' => 'pill',
                    'pages' => ['doctor_ordonnances', 'doctor_ordonnance_show', 'doctor_ordonnance_edit'],
                ],
                [
                    'label' => 'Nouvelle ordonnance',
                    'page' => 'doctor_ordonnance_create',
                    'icon' => 'file-text',
                    'pages' => ['doctor_ordonnance_create'],
                ],
            ],
        ],
        [
            'key' => 'profil',
            'label' => 'Profil',
            'icon' => 'user',
            'pages' => ['profile', 'profile_password'],
            'items' => [
                [
                    'label' => 'Mon profil',
                    'page' => 'profile',
                    'icon' => 'user',
                    'pages' => ['profile'],
                ],
                [
                    'label' => 'Changer le mot de passe',
                    'page' => 'profile_password',
                    'icon' => 'shield',
                    'pages' => ['profile_password'],
                ],
            ],
        ],
    ],
    'admin' => [
        [
            'key' => 'dashboard',
            'label' => 'Tableau de bord',
            'icon' => 'home',
            'page' => 'admin_dashboard',
            'pages' => ['admin_dashboard'],
            'items' => [],
        ],
        [
            'key' => 'utilisateurs',
            'label' => 'Utilisateurs',
            'icon' => 'users',
            'pages' => [
                'admin_users',
                'admin_doctors',
                'admin_patients',
                'admin_user_create',
                'admin_user_edit',
            ],
            'items' => [
                [
                    'label' => 'Tous les utilisateurs',
                    'page' => 'admin_users',
                    'icon' => 'users',
                    'pages' => ['admin_users', 'admin_user_edit'],
                ],
                [
                    'label' => 'Médecins',
                    'page' => 'admin_doctors',
                    'icon' => 'stethoscope',
                    'pages' => ['admin_doctors'],
                ],
                [
                    'label' => 'Patients',
                    'page' => 'admin_patients',
                    'icon' => 'user',
                    'pages' => ['admin_patients'],
                ],
                [
                    'label' => 'Ajouter un utilisateur',
                    'page' => 'admin_user_create',
                    'icon' => 'shield',
                    'pages' => ['admin_user_create'],
                ],
            ],
        ],
        [
            'key' => 'rendez_vous',
            'label' => 'Rendez-vous',
            'icon' => 'calendar',
            'pages' => ['admin_rdv', 'admin_rdv_by_status', 'admin_rdv_show', 'admin_fiche_show'],
            'items' => [
                [
                    'label' => 'Tous les rendez-vous',
                    'page' => 'admin_rdv',
                    'icon' => 'calendar',
                    'pages' => ['admin_rdv', 'admin_rdv_show', 'admin_fiche_show'],
                ],
                [
                    'label' => 'Par statut',
                    'page' => 'admin_rdv_by_status',
                    'icon' => 'file-text',
                    'pages' => ['admin_rdv_by_status'],
                ],
            ],
        ],
        [
            'key' => 'ordonnances',
            'label' => 'Ordonnances',
            'icon' => 'pill',
            'pages' => ['admin_ordonnances', 'admin_ordonnance_show'],
            'items' => [
                [
                    'label' => 'Toutes les ordonnances',
                    'page' => 'admin_ordonnances',
                    'icon' => 'pill',
                    'pages' => ['admin_ordonnances', 'admin_ordonnance_show'],
                ],
            ],
        ],
        [
            'key' => 'statistiques',
            'label' => 'Statistiques',
            'icon' => 'chart',
            'pages' => ['admin_stats_rdv', 'admin_stats_doctors', 'admin_stats_meds'],
            'items' => [
                [
                    'label' => 'Rendez-vous',
                    'page' => 'admin_stats_rdv',
                    'icon' => 'calendar',
                    'pages' => ['admin_stats_rdv'],
                ],
                [
                    'label' => 'Médecins',
                    'page' => 'admin_stats_doctors',
                    'icon' => 'stethoscope',
                    'pages' => ['admin_stats_doctors'],
                ],
                [
                    'label' => 'Médicaments prescrits',
                    'page' => 'admin_stats_meds',
                    'icon' => 'pill',
                    'pages' => ['admin_stats_meds'],
                ],
            ],
        ],
        [
            'key' => 'profil',
            'label' => 'Profil',
            'icon' => 'user',
            'pages' => ['profile', 'profile_password'],
            'items' => [
                [
                    'label' => 'Mon profil',
                    'page' => 'profile',
                    'icon' => 'user',
                    'pages' => ['profile'],
                ],
                [
                    'label' => 'Changer le mot de passe',
                    'page' => 'profile_password',
                    'icon' => 'shield',
                    'pages' => ['profile_password'],
                ],
            ],
        ],
    ],
];
