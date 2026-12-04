<?php

declare(strict_types=1);

use App\Controllers\AdminDashboardController;
use App\Controllers\AuthController;
use App\Controllers\DoctorDashboardController;
use App\Controllers\ErrorController;
use App\Controllers\FicheRendezVousController;
use App\Controllers\OrdonnanceController;
use App\Controllers\PatientDashboardController;
use App\Controllers\ProfileController;
use App\Controllers\RendezVousController;
use App\Controllers\UserController;

return [
    'login' => [AuthController::class, 'loginForm'],
    'login_submit' => [AuthController::class, 'login'],
    'register' => [AuthController::class, 'registerForm'],
    'register_submit' => [AuthController::class, 'register'],
    'logout' => [AuthController::class, 'logout'],

    'patient_dashboard' => [PatientDashboardController::class, 'index'],
    'doctor_dashboard' => [DoctorDashboardController::class, 'index'],
    'admin_dashboard' => [AdminDashboardController::class, 'index'],

    'patient_rdv' => [RendezVousController::class, 'patientList'],
    'patient_rdv_create' => [RendezVousController::class, 'patientCreateForm'],
    'patient_rdv_store' => [RendezVousController::class, 'patientStore'],
    'patient_rdv_show' => [RendezVousController::class, 'patientShow'],
    'patient_rdv_edit' => [RendezVousController::class, 'patientEditForm'],
    'patient_rdv_update' => [RendezVousController::class, 'patientUpdate'],
    'patient_rdv_cancel' => [RendezVousController::class, 'patientCancel'],
    'patient_rdv_delete' => [RendezVousController::class, 'patientDelete'],

    'doctor_rdv_today' => [RendezVousController::class, 'doctorToday'],
    'doctor_rdv_pending' => [RendezVousController::class, 'doctorPending'],
    'doctor_rdv_history' => [RendezVousController::class, 'doctorHistory'],
    'doctor_rdv_show' => [RendezVousController::class, 'doctorShow'],
    'doctor_rdv_status' => [RendezVousController::class, 'doctorUpdateStatus'],
    'doctor_rdv_reschedule' => [RendezVousController::class, 'doctorReschedule'],

    'admin_rdv' => [RendezVousController::class, 'adminList'],
    'admin_rdv_by_status' => [RendezVousController::class, 'adminByStatus'],
    'admin_rdv_show' => [RendezVousController::class, 'adminShow'],
    'admin_rdv_status' => [RendezVousController::class, 'adminUpdateStatus'],
    'admin_rdv_delete' => [RendezVousController::class, 'adminDelete'],

    'patient_fiches' => [FicheRendezVousController::class, 'patientList'],
    'patient_fiche_form' => [FicheRendezVousController::class, 'patientForm'],
    'patient_fiche_save' => [FicheRendezVousController::class, 'patientSave'],
    'patient_fiche_show' => [FicheRendezVousController::class, 'patientShow'],
    'patient_fiche_delete' => [FicheRendezVousController::class, 'patientDelete'],
    'doctor_fiche_show' => [FicheRendezVousController::class, 'doctorShow'],
    'admin_fiche_show' => [FicheRendezVousController::class, 'adminShow'],

    'patient_ordonnances' => [OrdonnanceController::class, 'patientList'],
    'patient_ordonnance_show' => [OrdonnanceController::class, 'patientShow'],
    'doctor_ordonnances' => [OrdonnanceController::class, 'doctorList'],
    'doctor_ordonnance_create' => [OrdonnanceController::class, 'doctorCreateForm'],
    'doctor_ordonnance_store' => [OrdonnanceController::class, 'doctorStore'],
    'doctor_ordonnance_show' => [OrdonnanceController::class, 'doctorShow'],
    'doctor_ordonnance_edit' => [OrdonnanceController::class, 'doctorEditForm'],
    'doctor_ordonnance_update' => [OrdonnanceController::class, 'doctorUpdate'],
    'doctor_ordonnance_delete' => [OrdonnanceController::class, 'doctorDelete'],
    'admin_ordonnances' => [OrdonnanceController::class, 'adminList'],
    'admin_ordonnance_show' => [OrdonnanceController::class, 'adminShow'],
    'admin_ordonnance_delete' => [OrdonnanceController::class, 'adminDelete'],

    'doctor_patients' => [UserController::class, 'doctorPatients'],
    'doctor_patient_show' => [UserController::class, 'doctorPatientShow'],

    'admin_users' => [UserController::class, 'adminList'],
    'admin_doctors' => [UserController::class, 'adminDoctors'],
    'admin_patients' => [UserController::class, 'adminPatients'],
    'admin_user_create' => [UserController::class, 'adminCreateForm'],
    'admin_user_store' => [UserController::class, 'adminStore'],
    'admin_user_edit' => [UserController::class, 'adminEditForm'],
    'admin_user_update' => [UserController::class, 'adminUpdate'],
    'admin_user_toggle' => [UserController::class, 'adminToggleStatus'],
    'admin_user_reset_password' => [UserController::class, 'adminResetPassword'],
    'admin_user_delete' => [UserController::class, 'adminDelete'],

    'admin_stats_rdv' => [AdminDashboardController::class, 'statsRdv'],
    'admin_stats_doctors' => [AdminDashboardController::class, 'statsDoctors'],
    'admin_stats_meds' => [AdminDashboardController::class, 'statsMeds'],

    'profile' => [ProfileController::class, 'index'],
    'profile_update' => [ProfileController::class, 'update'],
    'profile_password' => [ProfileController::class, 'passwordForm'],
    'profile_password_update' => [ProfileController::class, 'updatePassword'],

    '403' => [ErrorController::class, 'forbidden'],
    '404' => [ErrorController::class, 'notFound'],
];
