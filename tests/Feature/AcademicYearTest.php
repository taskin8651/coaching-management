<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentBatch;
use App\Models\User;
use App\Services\AcademicSession;
use App\Services\ReceiptNumberService;
use App\Services\StudentPromotion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcademicYearTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null, 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        // The historical payment-mode ALTER uses MySQL-only MODIFY ENUM syntax.
        $paths = collect(glob(database_path('migrations/*.php')))
            ->reject(fn ($path) => str_contains($path, 'widen_fee_payments_payment_mode')
                || str_contains($path, 'scope_academic_records'))
            ->values()->all();
        $this->artisan('migrate', ['--path' => $paths, '--realpath' => true, '--force' => true])->assertSuccessful();
        if ($this->name() === 'test_legacy_fee_links_follow_the_recorded_year') {
            DB::table('academic_years')->insert(['name' => '2019-20']);
            $id = DB::table('fee_structures')->insertGetId(['academic_year' => '2019-20']);
            DB::table('fee_payments')->insert(['fee_structure_id' => $id]);
            DB::table('students')->insert(['student_code' => 'legacy']);
        }
        (require database_path('migrations/2026_12_16_000001_scope_academic_records.php'))->up();
    }

    public function test_legacy_fee_links_follow_the_recorded_year(): void
    {
        $session = app(AcademicSession::class);
        $this->assertSame('legacy', Student::sole()->student_code);
        $this->assertSame(0, \App\Models\FeePayment::count());
        $session->within(AcademicYear::whereName('2019-20')->firstOrFail(), function () {
            $payment = \App\Models\FeePayment::sole();
            $this->assertEquals($payment->academic_year_id, $payment->feeStructure->academic_year_id);
        });
    }

    public function test_dashboard_displays_selected_year_and_its_months(): void
    {
        $this->withoutExceptionHandling();
        $year = $this->future();
        $user = User::forceCreate(['name' => 'Test', 'email' => 'staff@example.org', 'password' => 'unused']);
        \Illuminate\Support\Facades\Gate::before(fn () => true);
        $this->actingAs($user)->withSession(['academic_year_id' => $year->id])
            ->get(route('admin.home'))->assertOk()->assertSee('2090-91')
            ->assertViewHas('monthlyFee', fn ($data) => $data->first()['label'] === 'Apr' && $data->last()['label'] === 'Mar');
    }

    private function future(): AcademicYear
    {
        return AcademicYear::create(['name' => '2090-91', 'status' => 'active', 'is_current' => false]);
    }

    public function test_scope_and_validation_follow_selection_and_restore_after_switch(): void
    {
        $session = app(AcademicSession::class);
        $current = $session->year();
        $batch = Batch::create(['name' => 'Original']);
        $this->assertEquals($current->id, $batch->academic_year_id);
        $session->within($this->future(), function () use ($batch) {
            $this->assertNull(Batch::find($batch->id));
            $this->assertTrue(Validator::make(['id' => $batch->id], ['id' => 'exists:batches,id'])->fails());
            $this->assertSame('2090-91', app(ReceiptNumberService::class)->academicYearFor(now()));
            Batch::create(['name' => 'Next']);
        });
        $this->assertSame(['Original'], Batch::pluck('name')->all());
    }

    public function test_promotion_preserves_original_and_rejects_duplicates(): void
    {
        $session = app(AcademicSession::class);
        $future = $this->future();
        $id = DB::table('users')->insertGetId(['name' => 'Test', 'email' => 'test@example.org', 'password' => 'unused']);
        $student = Student::create(['user_id' => $id, 'student_code' => 'A1', 'biometric_id' => '101', 'class_name' => '9']);
        $target = $session->within($future, fn () => Batch::create(['name' => 'Next', 'max_students' => 20]));
        $promotion = app(StudentPromotion::class);
        $promoted = $promotion->promote($student, $target->id, '10');
        $this->assertSame('9', Student::sole()->class_name);
        $this->assertSame(0, StudentBatch::count());
        $session->within($future, function () use ($promoted, $id) {
            $this->assertEquals($id, Student::sole()->user_id);
            $this->assertSame('10', Student::sole()->class_name);
            $this->assertEquals($promoted->id, StudentBatch::sole()->student_id);
            $this->assertSame(0, StudentAttendance::count());
        });

        $this->expectException(ValidationException::class);
        $promotion->promote($student, $target->id, '10');
    }

    public function test_switch_requires_permission_and_does_not_change_global_current(): void
    {
        $year = $this->future();
        $user = User::forceCreate(['name' => 'Test', 'email' => 'staff@example.org', 'password' => 'unused']);
        $this->actingAs($user)->post(route('admin.academic-years.switch'), ['academic_year_id' => $year->id])
            ->assertSessionHas('popup_error')->assertSessionMissing('academic_year_id');
        \Illuminate\Support\Facades\Gate::define('fee_master_access', fn () => true);
        $this->post(route('admin.academic-years.switch'), ['academic_year_id' => $year->id])
            ->assertSessionHas('academic_year_id', $year->id);
        $this->assertFalse($year->refresh()->is_current);
    }
}
