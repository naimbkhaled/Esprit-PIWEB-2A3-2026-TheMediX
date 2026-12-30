<?php



return [
    'login' => [MezenAuthController::class, 'loginForm'],
    'login_submit' => [MezenAuthController::class, 'login'],
    'register' => [MezenAuthController::class, 'registerForm'],
    'register_submit' => [MezenAuthController::class, 'register'],
    'logout' => [MezenAuthController::class, 'logout'],

    'patient_dashboard' => [MezenPatientDashboardController::class, 'index'],
    'doctor_dashboard' => [MezenDoctorDashboardController::class, 'index'],
    'admin_dashboard' => [MezenAdminDashboardController::class, 'index'],

    'patient_rdv' => [MezenRendezVousController::class, 'patientList'],
    'patient_rdv_create' => [MezenRendezVousController::class, 'patientCreateForm'],
    'patient_rdv_store' => [MezenRendezVousController::class, 'patientStore'],
    'patient_rdv_show' => [MezenRendezVousController::class, 'patientShow'],
    'patient_rdv_edit' => [MezenRendezVousController::class, 'patientEditForm'],
    'patient_rdv_update' => [MezenRendezVousController::class, 'patientUpdate'],
    'patient_rdv_cancel' => [MezenRendezVousController::class, 'patientCancel'],
    'patient_rdv_delete' => [MezenRendezVousController::class, 'patientDelete'],

    'doctor_rdv_today' => [MezenRendezVousController::class, 'doctorToday'],
    'doctor_rdv_pending' => [MezenRendezVousController::class, 'doctorPending'],
    'doctor_rdv_history' => [MezenRendezVousController::class, 'doctorHistory'],
    'doctor_rdv_show' => [MezenRendezVousController::class, 'doctorShow'],
    'doctor_rdv_status' => [MezenRendezVousController::class, 'doctorUpdateStatus'],
    'doctor_rdv_reschedule' => [MezenRendezVousController::class, 'doctorReschedule'],
    'doctor_rdv_meet' => [MezenRendezVousController::class, 'doctorUpdateMeet'],

    'admin_rdv' => [MezenRendezVousController::class, 'adminList'],
    'admin_rdv_by_status' => [MezenRendezVousController::class, 'adminByStatus'],
    'admin_rdv_show' => [MezenRendezVousController::class, 'adminShow'],
    'admin_rdv_status' => [MezenRendezVousController::class, 'adminUpdateStatus'],
    'admin_rdv_meet' => [MezenRendezVousController::class, 'adminUpdateMeet'],
    'admin_rdv_delete' => [MezenRendezVousController::class, 'adminDelete'],

    'patient_fiches' => [MezenFicheRendezVousController::class, 'patientList'],
    'patient_fiche_form' => [MezenFicheRendezVousController::class, 'patientForm'],
    'patient_fiche_save' => [MezenFicheRendezVousController::class, 'patientSave'],
    'patient_fiche_show' => [MezenFicheRendezVousController::class, 'patientShow'],
    'patient_fiche_delete' => [MezenFicheRendezVousController::class, 'patientDelete'],
    'doctor_fiche_show' => [MezenFicheRendezVousController::class, 'doctorShow'],
    'admin_fiche_show' => [MezenFicheRendezVousController::class, 'adminShow'],

    'patient_ordonnances' => [MezenOrdonnanceController::class, 'patientList'],
    'patient_ordonnance_show' => [MezenOrdonnanceController::class, 'patientShow'],
    'doctor_ordonnances' => [MezenOrdonnanceController::class, 'doctorList'],
    'doctor_ordonnance_create' => [MezenOrdonnanceController::class, 'doctorCreateForm'],
    'doctor_ordonnance_store' => [MezenOrdonnanceController::class, 'doctorStore'],
    'doctor_ordonnance_show' => [MezenOrdonnanceController::class, 'doctorShow'],
    'doctor_ordonnance_edit' => [MezenOrdonnanceController::class, 'doctorEditForm'],
    'doctor_ordonnance_update' => [MezenOrdonnanceController::class, 'doctorUpdate'],
    'doctor_ordonnance_delete' => [MezenOrdonnanceController::class, 'doctorDelete'],
    'admin_ordonnances' => [MezenOrdonnanceController::class, 'adminList'],
    'admin_ordonnance_show' => [MezenOrdonnanceController::class, 'adminShow'],
    'admin_ordonnance_delete' => [MezenOrdonnanceController::class, 'adminDelete'],

    'doctor_patients' => [MezenUserController::class, 'doctorPatients'],
    'doctor_patient_show' => [MezenUserController::class, 'doctorPatientShow'],

    'admin_users' => [MezenUserController::class, 'adminList'],
    'admin_doctors' => [MezenUserController::class, 'adminDoctors'],
    'admin_patients' => [MezenUserController::class, 'adminPatients'],
    'admin_user_create' => [MezenUserController::class, 'adminCreateForm'],
    'admin_user_store' => [MezenUserController::class, 'adminStore'],
    'admin_user_edit' => [MezenUserController::class, 'adminEditForm'],
    'admin_user_update' => [MezenUserController::class, 'adminUpdate'],
    'admin_user_toggle' => [MezenUserController::class, 'adminToggleStatus'],
    'admin_user_reset_password' => [MezenUserController::class, 'adminResetPassword'],
    'admin_user_delete' => [MezenUserController::class, 'adminDelete'],

    'admin_stats_rdv' => [MezenAdminDashboardController::class, 'statsRdv'],
    'admin_stats_doctors' => [MezenAdminDashboardController::class, 'statsDoctors'],
    'admin_stats_meds' => [MezenAdminDashboardController::class, 'statsMeds'],

    'profile' => [MezenProfileController::class, 'index'],
    'profile_update' => [MezenProfileController::class, 'update'],
    'profile_password' => [MezenProfileController::class, 'passwordForm'],
    'profile_password_update' => [MezenProfileController::class, 'updatePassword'],

    '403' => [MezenErrorController::class, 'forbidden'],
    '404' => [MezenErrorController::class, 'notFound'],
];
