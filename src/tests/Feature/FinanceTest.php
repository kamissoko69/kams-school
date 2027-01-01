<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\EducationalLevel;
use App\Models\FeeInstallment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\School;
use App\Models\SchoolFee;
use App\Models\Student;
use App\Models\StudentFeeContract;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private function createSchoolWithUser(
        string $name,
        string $slug,
        string $email,
        string $role = SchoolRole::ADMIN
    ): array {
        $school = School::create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);

        $user = User::factory()->create([
            'email' => $email,
            'platform_role' => 'school_user',
        ]);

        $school->users()->attach($user->id, [
            'role' => $role,
            'is_active' => true,
        ]);

        return [$school, $user];
    }

    private function createFinanceFixtures(School $school): array
    {
        $level = EducationalLevel::create([
            'school_id' => $school->id,
            'name' => 'CP',
            'order' => 1,
            'is_active' => true,
        ]);

        $year = AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'starts_at' => '2026-10-01',
            'ends_at' => '2027-07-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'school_id' => $school->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $fee = SchoolFee::create([
            'school_id' => $school->id,
            'educational_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'label' => 'Scolarité annuelle CP',
            'base_amount' => 100000,
            'currency' => 'XOF',
            'billing_frequency' => 'annual',
            'is_active' => true,
        ]);

        $contract = StudentFeeContract::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'educational_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'base_amount' => 100000,
            'discount_amount' => 0,
            'discount_type' => null,
            'custom_amount' => null,
            'additional_fees_total' => 0,
            'total_amount' => 100000,
            'status' => 'active',
        ]);

        return [$student, $level, $year, $fee, $contract];
    }

    public function test_accountant_and_admin_can_access_finances_while_teacher_is_forbidden(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara', 'admin@test.local');

        $accountant = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($accountant->id, ['role' => SchoolRole::ACCOUNTANT, 'is_active' => true]);

        $teacher = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($teacher->id, ['role' => SchoolRole::TEACHER, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('school.finances.index', $school->slug))
            ->assertOk();

        $this->actingAs($accountant)
            ->get(route('school.finances.index', $school->slug))
            ->assertOk();

        $this->actingAs($teacher)
            ->get(route('school.finances.index', $school->slug))
            ->assertForbidden();
    }

    public function test_levels_fees_and_contracts_with_auto_installments_workflow(): void
    {
        [$school, $user] = $this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara', 'admin@test.local');
        $this->actingAs($user);

        $year = AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'starts_at' => '2026-10-01',
            'ends_at' => '2027-07-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'school_id' => $school->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Moussa',
            'last_name' => 'Keita',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        // 1. Créer un niveau
        $this->post(route('school.finances.levels.store', $school->slug), [
            'name' => 'Lycée',
            'order' => 1,
        ])->assertRedirect(route('school.finances.levels.index', $school->slug));

        $level = EducationalLevel::where('school_id', $school->id)->firstOrFail();

        // 2. Créer un tarif scolaire
        $this->post(route('school.finances.fees.store', $school->slug), [
            'educational_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'label' => 'Scolarité Lycée',
            'base_amount' => 150000,
            'currency' => 'XOF',
            'billing_frequency' => 'annual',
            'is_active' => '1',
        ])->assertRedirect(route('school.finances.fees.index', $school->slug));

        $fee = SchoolFee::where('school_id', $school->id)->firstOrFail();
        $this->assertTrue($fee->is_active);

        // 3. Créer un contrat avec remise 10% + frais annexes 15000 + 3 tranches auto
        // (150000 - 15000 + 15000 = 150000 -> 3 tranches de 50000)
        $this->post(route('school.finances.contracts.store', $school->slug), [
            'student_id' => $student->id,
            'educational_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'base_amount' => 150000,
            'discount_type' => 'percentage',
            'discount_amount' => 10,
            'additional_fees_total' => 15000,
            'installments_count' => 3,
            'first_due_date' => '2026-10-05',
        ])->assertRedirect();

        $contract = StudentFeeContract::where('school_id', $school->id)->firstOrFail();
        $this->assertEquals(150000.00, (float) $contract->total_amount);
        $this->assertSame(3, $contract->installments()->count());
        $this->assertEquals(150000.00, (float) $contract->installments()->sum('amount_due'));

        // Suppression des frais bloquée tant qu'un contrat existe
        $this->delete(route('school.finances.fees.destroy', [$school->slug, $fee->id]))
            ->assertSessionHasErrors();
    }

    public function test_payment_updates_invoice_and_installment_creates_receipt_and_cancellation_reverts(): void
    {
        [$school, $user] = $this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara', 'admin@test.local');
        [$student, , , , $contract] = $this->createFinanceFixtures($school);
        $this->actingAs($user);

        $installment = FeeInstallment::create([
            'school_id' => $school->id,
            'student_fee_contract_id' => $contract->id,
            'student_id' => $student->id,
            'installment_number' => 1,
            'due_date' => '2026-11-01',
            'amount_due' => 50000,
            'amount_paid' => 0,
            'status' => 'pending',
        ]);

        $invoice = Invoice::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'student_fee_contract_id' => $contract->id,
            'invoice_number' => 'INV-2026-001',
            'issue_date' => '2026-10-01',
            'due_date' => '2026-10-31',
            'total_amount' => 100000,
            'amount_paid' => 0,
            'status' => 'draft',
        ]);

        $this->post(route('school.finances.payments.store', $school->slug), [
            'student_id' => $student->id,
            'invoice_id' => $invoice->id,
            'fee_installment_id' => $installment->id,
            'student_fee_contract_id' => $contract->id,
            'payment_date' => '2026-10-15',
            'amount' => 50000,
            'method' => 'orange_money',
            'reference' => 'OM-12345',
        ])->assertRedirect(route('school.finances.payments.index', $school->slug));

        $payment = Payment::where('school_id', $school->id)->firstOrFail();

        $this->assertDatabaseHas('payment_receipts', [
            'school_id' => $school->id,
            'payment_id' => $payment->id,
            'receipt_number' => 'REC-000001',
        ]);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'amount_paid' => 50000,
            'status' => 'partially_paid',
        ]);

        $this->assertDatabaseHas('fee_installments', [
            'id' => $installment->id,
            'amount_paid' => 50000,
            'status' => 'paid',
        ]);

        // Affichage des pages reçu, facture et tableau de bord sans erreur Blade
        $receipt = PaymentReceipt::where('payment_id', $payment->id)->firstOrFail();
        $this->get(route('school.finances.payments.receipt', [$school->slug, $payment->id]))->assertOk();
        $this->get(route('school.finances.receipts.show', [$school->slug, $receipt->id]))->assertOk();
        $this->get(route('school.finances.receipts.print', [$school->slug, $receipt->id]))->assertOk();
        $this->get(route('school.finances.invoices.show', [$school->slug, $invoice->id]))->assertOk();
        $this->get(route('school.finances.index', $school->slug))->assertOk();

        // Annulation du paiement -> solde facture & tranche recalculés + trace dans payment_annulations
        $this->post(route('school.finances.payments.cancel', [$school->slug, $payment->id]), [
            'cancellation_reason' => 'Erreur de saisie',
        ])->assertRedirect();

        $this->assertDatabaseHas('payment_annulations', [
            'school_id' => $school->id,
            'payment_id' => $payment->id,
            'cancellation_reason' => 'Erreur de saisie',
        ]);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'amount_paid' => 0,
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('fee_installments', [
            'id' => $installment->id,
            'amount_paid' => 0,
            'status' => 'pending',
        ]);
    }

    public function test_finances_enforce_strict_multi_tenant_isolation_and_student_consistency(): void
    {
        [$schoolA, $adminA] = $this->createSchoolWithUser('Ecole A', 'ecole-a', 'a@test.local');
        [$schoolB] = $this->createSchoolWithUser('Ecole B', 'ecole-b', 'b@test.local');

        [$studentA] = $this->createFinanceFixtures($schoolA);
        [$studentB, , , $feeB, $contractB] = $this->createFinanceFixtures($schoolB);

        $invoiceB = Invoice::create([
            'school_id' => $schoolB->id,
            'student_id' => $studentB->id,
            'student_fee_contract_id' => $contractB->id,
            'invoice_number' => 'INV-B-001',
            'issue_date' => '2026-10-01',
            'due_date' => '2026-10-31',
            'total_amount' => 100000,
            'amount_paid' => 0,
            'status' => 'draft',
        ]);

        $paymentB = Payment::create([
            'school_id' => $schoolB->id,
            'student_id' => $studentB->id,
            'invoice_id' => $invoiceB->id,
            'payment_date' => '2026-10-15',
            'amount' => 25000,
            'method' => 'cash',
        ]);

        $receiptB = PaymentReceipt::create([
            'school_id' => $schoolB->id,
            'payment_id' => $paymentB->id,
            'receipt_number' => 'REC-000001',
            'issued_at' => now(),
        ]);

        $this->actingAs($adminA);

        // Accès direct à une autre école -> 403
        $this->get(route('school.finances.index', $schoolB->slug))->assertForbidden();

        // IDOR par ID sur l'école A vers des enregistrements de l'école B -> 404
        $this->get(route('school.finances.fees.show', [$schoolA->slug, $feeB->id]))->assertNotFound();
        $this->get(route('school.finances.fees.edit', [$schoolA->slug, $feeB->id]))->assertNotFound();
        $this->delete(route('school.finances.fees.destroy', [$schoolA->slug, $feeB->id]))->assertNotFound();
        $this->get(route('school.finances.contracts.show', [$schoolA->slug, $contractB->id]))->assertNotFound();
        $this->get(route('school.finances.invoices.show', [$schoolA->slug, $invoiceB->id]))->assertNotFound();
        $this->get(route('school.finances.payments.receipt', [$schoolA->slug, $paymentB->id]))->assertNotFound();
        $this->get(route('school.finances.receipts.show', [$schoolA->slug, $receiptB->id]))->assertNotFound();

        // Impossible d'associer un paiement de l'école A à une facture de l'école B
        $this->post(route('school.finances.payments.store', $schoolA->slug), [
            'student_id' => $studentA->id,
            'invoice_id' => $invoiceB->id,
            'payment_date' => '2026-10-15',
            'amount' => 10000,
            'method' => 'cash',
        ])->assertSessionHasErrors('invoice_id');
    }
}
