<?php

use Illuminate\Support\Facades\Route;

// ======================================================
// CONTROLEURS ADMINISTRATION CENTRALE
// ======================================================

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SchoolController;
use App\Http\Controllers\Admin\SchoolAdminController;

// ======================================================
// CONTROLEURS ESPACE ETABLISSEMENT
// ======================================================

use App\Http\Controllers\School\AcademicYearController;
use App\Http\Controllers\School\AssessmentController;
use App\Http\Controllers\School\AuthController as SchoolAuthController;
use App\Http\Controllers\School\DashboardController as SchoolDashboardController;
use App\Http\Controllers\School\EmployeeAttendanceController;
use App\Http\Controllers\School\Finances\EducationalLevelController;
use App\Http\Controllers\School\Finances\FeeController;
use App\Http\Controllers\School\Finances\FinancialReportController;
use App\Http\Controllers\School\Finances\InstallmentController;
use App\Http\Controllers\School\Finances\InvoiceController;
use App\Http\Controllers\School\Finances\PaymentController;
use App\Http\Controllers\School\Finances\ReceiptController;
use App\Http\Controllers\School\Finances\StudentFeeContractController;
use App\Http\Controllers\School\ReportCardController;
use App\Http\Controllers\School\SchoolSettingsController;
use App\Http\Controllers\School\StudentAttendanceController;
use App\Http\Controllers\School\StudentController;
use App\Http\Controllers\School\ClassController;
use App\Http\Controllers\School\StudentImportController;
use App\Http\Controllers\School\EmployeeController;
use App\Http\Controllers\School\SubjectController;
use App\Http\Controllers\School\TimetableController;

// ======================================================
// MIDDLEWARES
// ======================================================

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSchoolMember;
use App\Support\SchoolRole;

// ======================================================
// ACCUEIL
// ======================================================

Route::redirect('/', '/admin');

Route::redirect('/login', '/admin/login')
    ->name('login');

// ======================================================
// ADMINISTRATION CENTRALE KAMSTECH
// ======================================================

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::middleware('guest')->group(function () {

            Route::get('/login', [AdminAuthController::class, 'create'])
                ->name('login');

            Route::post('/login', [AdminAuthController::class, 'store'])
                ->middleware('throttle:5,1')
                ->name('login.store');
        });

        Route::middleware(['auth', EnsurePlatformAdmin::class])->group(function () {

            Route::post('/logout', [AdminAuthController::class, 'destroy'])
                ->name('logout');

            Route::get('/', AdminDashboardController::class)
                ->name('dashboard');

            Route::get('/schools/{school}/school-admin', [SchoolAdminController::class, 'create'])
                ->name('schools.admin.create');

            Route::post('/schools/{school}/school-admin', [SchoolAdminController::class, 'store'])
                ->name('schools.admin.store');

            Route::resource('schools', SchoolController::class);

            Route::patch('/schools/{school}/status', [SchoolController::class, 'toggleStatus'])
                ->name('schools.status');
        });
    });

// ======================================================
// CONNEXION DES ETABLISSEMENTS
// ======================================================

Route::get('/ecole/{school:slug}/connexion', [SchoolAuthController::class, 'create'])
    ->name('school.login');

Route::post('/ecole/{school:slug}/connexion', [SchoolAuthController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('school.login.store');

// ======================================================
// ESPACE PRIVE DES ETABLISSEMENTS
// ======================================================

Route::middleware(['auth', EnsureSchoolMember::class])
    ->prefix('ecole/{school:slug}')
    ->name('school.')
    ->group(function () {

        // TABLEAU DE BORD

        Route::get('/accueil', [SchoolDashboardController::class, 'home'])
            ->name('home');

        Route::get('/', SchoolDashboardController::class)
            ->middleware('school.role:' . implode(',', SchoolRole::STAFF))
            ->name('dashboard');

        Route::get('/emploi-du-temps', [TimetableController::class, 'index'])
            ->middleware('school.role:' . implode(',', SchoolRole::STAFF))
            ->name('timetable.index');

        // ==================================================
        // MODULE PRESENCES & ABSENCES
        // ==================================================

        Route::middleware('school.role:' . implode(',', SchoolRole::ATTENDANCE_TAKERS))
            ->group(function () {
                Route::get('/presences/eleves', [StudentAttendanceController::class, 'index'])
                    ->name('attendance.students.index');

                Route::post('/presences/eleves', [StudentAttendanceController::class, 'store'])
                    ->name('attendance.students.store');

                Route::get('/presences/historique', [StudentAttendanceController::class, 'history'])
                    ->name('attendance.students.history');

                Route::patch('/presences/{studentAttendance}/justifier', [StudentAttendanceController::class, 'justify'])
                    ->whereNumber('studentAttendance')
                    ->name('attendance.students.justify');
            });

        Route::middleware('school.role:' . implode(',', SchoolRole::EMPLOYEE_ATTENDANCE_MANAGERS))
            ->group(function () {
                Route::get('/presences/personnel', [EmployeeAttendanceController::class, 'index'])
                    ->name('attendance.employees.index');

                Route::post('/presences/personnel', [EmployeeAttendanceController::class, 'store'])
                    ->name('attendance.employees.store');
            });

        // ==================================================
        // MODULE NOTES & EXAMENS
        // ==================================================

        Route::middleware('school.role:' . implode(',', SchoolRole::GRADE_MANAGERS))
            ->group(function () {
                Route::get('/evaluations', [AssessmentController::class, 'index'])
                    ->name('assessments.index');

                Route::get('/evaluations/creer', [AssessmentController::class, 'create'])
                    ->name('assessments.create');

                Route::post('/evaluations', [AssessmentController::class, 'store'])
                    ->name('assessments.store');

                Route::get('/evaluations/{assessment}/notes', [AssessmentController::class, 'grades'])
                    ->whereNumber('assessment')
                    ->name('assessments.grades');

                Route::post('/evaluations/{assessment}/notes', [AssessmentController::class, 'saveGrades'])
                    ->whereNumber('assessment')
                    ->name('assessments.grades.save');

                Route::delete('/evaluations/{assessment}', [AssessmentController::class, 'destroy'])
                    ->whereNumber('assessment')
                    ->name('assessments.destroy');
            });

        // ==================================================
        // MODULE BULLETINS & MOYENNES
        // ==================================================

        Route::middleware('school.role:' . implode(',', SchoolRole::STAFF))
            ->group(function () {
                Route::get('/bulletins', [ReportCardController::class, 'index'])
                    ->name('report-cards.index');

                Route::get('/bulletins/classe/imprimer', [ReportCardController::class, 'printClass'])
                    ->name('report-cards.print-class');

                Route::get('/bulletins/eleve/{student}/imprimer', [ReportCardController::class, 'printOne'])
                    ->whereNumber('student')
                    ->name('report-cards.print-one');

                Route::get('/bulletins/eleves/{student}', [ReportCardController::class, 'show'])
                    ->whereNumber('student')
                    ->name('report-cards.show');
            });

        Route::post('/bulletins/eleves/{student}/appreciation', [ReportCardController::class, 'saveRemark'])
            ->whereNumber('student')
            ->middleware('school.role:' . implode(',', SchoolRole::GRADE_MANAGERS))
            ->name('report-cards.remark');

        // DECONNEXION

        Route::post('/deconnexion', [SchoolAuthController::class, 'destroy'])
            ->name('logout');

        // ==================================================
        // GESTION ADMINISTRATIVE DE L'ETABLISSEMENT
        // ==================================================

        Route::middleware('school.role:' . implode(',', SchoolRole::MANAGEMENT))
            ->group(function () {

        // ==================================================
        // MODULE CLASSES
        // ==================================================

        Route::get('/classes', [ClassController::class, 'index'])
            ->name('classes.index');

        Route::get('/classes/create', [ClassController::class, 'create'])
            ->name('classes.create');

        Route::post('/classes', [ClassController::class, 'store'])
            ->name('classes.store');

        Route::get('/classes/{schoolClass}/eleves', [ClassController::class, 'students'])
            ->whereNumber('schoolClass')
            ->name('classes.students');

        Route::get('/classes/{schoolClass}/edit', [ClassController::class, 'edit'])
            ->whereNumber('schoolClass')
            ->name('classes.edit');

        Route::put('/classes/{schoolClass}', [ClassController::class, 'update'])
            ->whereNumber('schoolClass')
            ->name('classes.update');

        Route::delete('/classes/{schoolClass}', [ClassController::class, 'destroy'])
            ->whereNumber('schoolClass')
            ->name('classes.destroy');

        Route::get('/classes/{schoolClass}', [ClassController::class, 'show'])
            ->whereNumber('schoolClass')
            ->name('classes.show');

        // ==================================================
        // MODULE ELEVES
        // ==================================================

        Route::get('/eleves', [StudentController::class, 'index'])
            ->name('students.index');

        Route::get('/eleves/inscription', [StudentController::class, 'create'])
            ->name('students.create');

        Route::post('/eleves', [StudentController::class, 'store'])
            ->name('students.store');

        Route::get('/eleves/{student}/edit', [StudentController::class, 'edit'])
            ->whereNumber('student')
            ->name('students.edit');

        Route::put('/eleves/{student}', [StudentController::class, 'update'])
            ->whereNumber('student')
            ->name('students.update');

        Route::delete('/eleves/{student}', [StudentController::class, 'destroy'])
            ->whereNumber('student')
            ->name('students.destroy');

        // IMPORTATION DES ELEVES

        Route::get('/eleves/importer', [StudentImportController::class, 'create'])
            ->name('students.import');

        Route::get('/eleves/importer/modele', [StudentImportController::class, 'template'])
            ->name('students.import.template');

        Route::post('/eleves/importer/apercu', [StudentImportController::class, 'preview'])
            ->name('students.import.preview');

        Route::post('/eleves/importer/confirmer', [StudentImportController::class, 'confirm'])
            ->name('students.import.confirm');

        // ==================================================
        // MODULE PERSONNEL
        // ==================================================

        Route::get('/personnel', [EmployeeController::class, 'index'])
            ->name('employees.index');

        Route::get('/personnel/creer', [EmployeeController::class, 'create'])
            ->name('employees.create');

        Route::post('/personnel', [EmployeeController::class, 'store'])
            ->name('employees.store');

        Route::get('/personnel/{employee}/modifier', [EmployeeController::class, 'edit'])
            ->whereNumber('employee')
            ->name('employees.edit');

        Route::put('/personnel/{employee}', [EmployeeController::class, 'update'])
            ->whereNumber('employee')
            ->name('employees.update');

        Route::delete('/personnel/{employee}', [EmployeeController::class, 'destroy'])
            ->whereNumber('employee')
            ->name('employees.destroy');

        // ==================================================
        // MODULE MATIERES
        // ==================================================

        Route::get('/matieres', [SubjectController::class, 'index'])
            ->name('subjects.index');

        Route::get('/matieres/creer', [SubjectController::class, 'create'])
            ->name('subjects.create');

        Route::post('/matieres', [SubjectController::class, 'store'])
            ->name('subjects.store');

        Route::get('/matieres/{subject}/modifier', [SubjectController::class, 'edit'])
            ->whereNumber('subject')
            ->name('subjects.edit');

        Route::put('/matieres/{subject}', [SubjectController::class, 'update'])
            ->whereNumber('subject')
            ->name('subjects.update');

        Route::delete('/matieres/{subject}', [SubjectController::class, 'destroy'])
            ->whereNumber('subject')
            ->name('subjects.destroy');

        // Affecter une matiere a une classe

        Route::post('/matieres/{subject}/classes', [SubjectController::class, 'storeClassAssignment'])
            ->whereNumber('subject')
            ->name('subjects.classes.store');

        // Modifier ou retirer une affectation de classe

        Route::put('/affectations-classes/{classSubject}', [SubjectController::class, 'updateClassAssignment'])
            ->whereNumber('classSubject')
            ->name('class-subjects.update');

        Route::delete('/affectations-classes/{classSubject}', [SubjectController::class, 'destroyClassAssignment'])
            ->whereNumber('classSubject')
            ->name('class-subjects.destroy');

        // Affecter un enseignant a une classe et une matiere

        Route::post('/affectations-classes/{classSubject}/enseignants', [SubjectController::class, 'storeTeacherAssignment'])
            ->whereNumber('classSubject')
            ->name('class-subjects.teachers.store');

        // Remplacer ou retirer un enseignant

        Route::put('/affectations-enseignants/{assignment}', [SubjectController::class, 'updateTeacherAssignment'])
            ->whereNumber('assignment')
            ->name('subject-teacher-assignments.update');

        Route::delete('/affectations-enseignants/{assignment}', [SubjectController::class, 'destroyTeacherAssignment'])
            ->whereNumber('assignment')
            ->name('subject-teacher-assignments.destroy');

        // ==================================================
        // MODULE ANNEES SCOLAIRES & PERIODES
        // ==================================================

        Route::get('/annees-scolaires', [AcademicYearController::class, 'index'])
            ->name('academic-years.index');

        Route::post('/annees-scolaires', [AcademicYearController::class, 'store'])
            ->name('academic-years.store');

        Route::put('/annees-scolaires/{academicYear}', [AcademicYearController::class, 'update'])
            ->whereNumber('academicYear')
            ->name('academic-years.update');

        Route::patch('/annees-scolaires/{academicYear}/activer', [AcademicYearController::class, 'setCurrent'])
            ->whereNumber('academicYear')
            ->name('academic-years.activate');

        Route::delete('/annees-scolaires/{academicYear}', [AcademicYearController::class, 'destroy'])
            ->whereNumber('academicYear')
            ->name('academic-years.destroy');

        Route::post('/annees-scolaires/{academicYear}/periodes', [AcademicYearController::class, 'storeTerm'])
            ->whereNumber('academicYear')
            ->name('academic-terms.store');

        Route::patch('/periodes/{academicTerm}/activer', [AcademicYearController::class, 'setCurrentTerm'])
            ->whereNumber('academicTerm')
            ->name('academic-terms.activate');

        Route::delete('/periodes/{academicTerm}', [AcademicYearController::class, 'destroyTerm'])
            ->whereNumber('academicTerm')
            ->name('academic-terms.destroy');

        // ==================================================
        // MODULE EMPLOI DU TEMPS (GESTION)
        // ==================================================

        Route::post('/emploi-du-temps', [TimetableController::class, 'store'])
            ->name('timetable.store');

        Route::get('/emploi-du-temps/{timetableEntry}/modifier', [TimetableController::class, 'edit'])
            ->whereNumber('timetableEntry')
            ->name('timetable.edit');

        Route::put('/emploi-du-temps/{timetableEntry}', [TimetableController::class, 'update'])
            ->whereNumber('timetableEntry')
            ->name('timetable.update');

        Route::delete('/emploi-du-temps/{timetableEntry}', [TimetableController::class, 'destroy'])
            ->whereNumber('timetableEntry')
            ->name('timetable.destroy');

        // ==================================================
        // MODULE PARAMETRES DE L'ETABLISSEMENT
        // ==================================================

        Route::get('/parametres', [SchoolSettingsController::class, 'index'])
            ->name('settings.index');

        Route::put('/parametres', [SchoolSettingsController::class, 'update'])
            ->name('settings.update');

            });

        // ==================================================
        // MODULE FINANCES & PAIEMENTS
        // ==================================================

        Route::middleware('school.role:' . implode(',', SchoolRole::FINANCE_MANAGERS))
            ->group(function () {
                Route::get('/finances', [FinancialReportController::class, 'index'])
                    ->name('finances.index');

                // Niveaux d'enseignement
                Route::get('/finances/niveaux', [EducationalLevelController::class, 'index'])
                    ->name('finances.levels.index');
                Route::post('/finances/niveaux', [EducationalLevelController::class, 'store'])
                    ->name('finances.levels.store');
                Route::delete('/finances/niveaux/{level}', [EducationalLevelController::class, 'destroy'])
                    ->whereNumber('level')
                    ->name('finances.levels.destroy');

                // Frais scolaires
                Route::get('/finances/frais', [FeeController::class, 'index'])
                    ->name('finances.fees.index');
                Route::get('/finances/frais/creer', [FeeController::class, 'create'])
                    ->name('finances.fees.create');
                Route::post('/finances/frais', [FeeController::class, 'store'])
                    ->name('finances.fees.store');
                Route::get('/finances/frais/{fee}', [FeeController::class, 'show'])
                    ->whereNumber('fee')
                    ->name('finances.fees.show');
                Route::get('/finances/frais/{fee}/modifier', [FeeController::class, 'edit'])
                    ->whereNumber('fee')
                    ->name('finances.fees.edit');
                Route::put('/finances/frais/{fee}', [FeeController::class, 'update'])
                    ->whereNumber('fee')
                    ->name('finances.fees.update');
                Route::delete('/finances/frais/{fee}', [FeeController::class, 'destroy'])
                    ->whereNumber('fee')
                    ->name('finances.fees.destroy');

                // Contrats financiers élèves
                Route::get('/finances/contrats', [StudentFeeContractController::class, 'index'])
                    ->name('finances.contracts.index');
                Route::get('/finances/contrats/creer', [StudentFeeContractController::class, 'create'])
                    ->name('finances.contracts.create');
                Route::post('/finances/contrats', [StudentFeeContractController::class, 'store'])
                    ->name('finances.contracts.store');
                Route::get('/finances/contrats/{contract}', [StudentFeeContractController::class, 'show'])
                    ->whereNumber('contract')
                    ->name('finances.contracts.show');
                Route::delete('/finances/contrats/{contract}', [StudentFeeContractController::class, 'destroy'])
                    ->whereNumber('contract')
                    ->name('finances.contracts.destroy');

                // Échéanciers / tranches
                Route::get('/finances/echeanciers', [InstallmentController::class, 'index'])
                    ->name('finances.installments.index');
                Route::get('/finances/echeanciers/creer', [InstallmentController::class, 'create'])
                    ->name('finances.installments.create');
                Route::post('/finances/echeanciers', [InstallmentController::class, 'store'])
                    ->name('finances.installments.store');
                Route::get('/finances/echeanciers/{installment}/modifier', [InstallmentController::class, 'edit'])
                    ->whereNumber('installment')
                    ->name('finances.installments.edit');
                Route::put('/finances/echeanciers/{installment}', [InstallmentController::class, 'update'])
                    ->whereNumber('installment')
                    ->name('finances.installments.update');
                Route::delete('/finances/echeanciers/{installment}', [InstallmentController::class, 'destroy'])
                    ->whereNumber('installment')
                    ->name('finances.installments.destroy');

                // Factures
                Route::get('/finances/factures', [InvoiceController::class, 'index'])
                    ->name('finances.invoices.index');
                Route::get('/finances/factures/creer', [InvoiceController::class, 'create'])
                    ->name('finances.invoices.create');
                Route::post('/finances/factures', [InvoiceController::class, 'store'])
                    ->name('finances.invoices.store');
                Route::get('/finances/factures/{invoice}', [InvoiceController::class, 'show'])
                    ->whereNumber('invoice')
                    ->name('finances.invoices.show');
                Route::delete('/finances/factures/{invoice}', [InvoiceController::class, 'destroy'])
                    ->whereNumber('invoice')
                    ->name('finances.invoices.destroy');

                // Paiements
                Route::get('/finances/paiements', [PaymentController::class, 'index'])
                    ->name('finances.payments.index');
                Route::get('/finances/paiements/creer', [PaymentController::class, 'create'])
                    ->name('finances.payments.create');
                Route::post('/finances/paiements', [PaymentController::class, 'store'])
                    ->name('finances.payments.store');
                Route::get('/finances/paiements/{payment}/modifier', [PaymentController::class, 'edit'])
                    ->whereNumber('payment')
                    ->name('finances.payments.edit');
                Route::put('/finances/paiements/{payment}', [PaymentController::class, 'update'])
                    ->whereNumber('payment')
                    ->name('finances.payments.update');
                Route::post('/finances/paiements/{payment}/annuler', [PaymentController::class, 'cancel'])
                    ->whereNumber('payment')
                    ->name('finances.payments.cancel');
                Route::get('/finances/paiements/{payment}/recu', [PaymentController::class, 'receipt'])
                    ->whereNumber('payment')
                    ->name('finances.payments.receipt');

                // Reçus
                Route::get('/finances/recus/{receipt}', [ReceiptController::class, 'show'])
                    ->whereNumber('receipt')
                    ->name('finances.receipts.show');
                Route::get('/finances/recus/{receipt}/imprimer', [ReceiptController::class, 'print'])
                    ->whereNumber('receipt')
                    ->name('finances.receipts.print');
            });
    });
