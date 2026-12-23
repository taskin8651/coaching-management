<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\BiometricDeviceLog;
use App\Models\Branch;
use App\Models\Concession;
use App\Models\Course;
use App\Models\Enquiry;
use App\Models\Event;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\Expense;
use App\Models\ExternalContact;
use App\Models\ExtraClass;
use App\Models\FacultyLogBook;
use App\Models\FeeAccount;
use App\Models\FeeHead;
use App\Models\FeeInstallment;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Holiday;
use App\Models\Homework;
use App\Models\InventoryItem;
use App\Models\MaintenanceRequest;
use App\Models\Notice;
use App\Models\Permission;
use App\Models\Refund;
use App\Models\ReportCard;
use App\Models\Role;
use App\Models\SalaryPayment;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffTimetable;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentBatch;
use App\Models\StudentCreditTransaction;
use App\Models\StudentFeeLedger;
use App\Models\StudentRemark;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\Timetable;
use App\Models\User;
use App\Models\WhatsappNotificationLog;
use Illuminate\Support\Str;

class KarmaRecords
{
    use \App\Http\Controllers\Admin\Concerns\FiltersHolidayAudience;

    private const MODULES = [
        'attendance setting' => [\App\Models\AttendanceSetting::class, 'staff_attendance_access'],
        'enquiry' => [Enquiry::class, 'enquiry_access'],
        'enquiry follow up' => [\App\Models\EnquiryFollowUp::class, 'enquiry_access'],
        'erp alert log' => [\App\Models\ErpAlertLog::class, 'dashboard_access'],
        'event enrollment' => [\App\Models\EventEnrollment::class, 'event_access'],
        'event fee rule' => [\App\Models\EventFeeRule::class, 'event_access'],
        'exam result' => [\App\Models\ExamResult::class, 'exam_access'],
        'exam self assessment' => [\App\Models\ExamSelfAssessment::class, 'exam_access'],
        'expense' => [Expense::class, 'expense_access'],
        'fee installment item' => [\App\Models\FeeInstallmentItem::class, 'fee_installment_access'],
        'fee payment' => [FeePayment::class, 'fee_payment_access'],
        'fee payment allocation' => [\App\Models\FeePaymentAllocation::class, 'fee_payment_access'],
        'fee structure installment' => [\App\Models\FeeStructureInstallment::class, 'fee_structure_access'],
        'fee structure item' => [\App\Models\FeeStructureItem::class, 'fee_structure_access'],
        'holiday target' => [\App\Models\HolidayTarget::class, 'holiday_access'],
        'homework submission' => [\App\Models\HomeworkSubmission::class, 'homework_access'],
        'inventory transaction' => [\App\Models\InventoryTransaction::class, 'inventory_access'],
        'karma practice' => [\App\Models\KarmaPractice::class, 'dashboard_access'],
        'karma turn' => [\App\Models\KarmaTurn::class, 'dashboard_access'],
        'receipt number sequence' => [\App\Models\ReceiptNumberSequence::class, 'fee_payment_access'],
        'refund' => [Refund::class, 'refund_access'],
        'salary payment' => [SalaryPayment::class, 'salary_payment_access'],
        'student' => [Student::class, 'student_access'],
        'student attendance' => [StudentAttendance::class, 'student_attendance_access'],
        'teacher assignment' => [TeacherAssignment::class, 'teacher_access'],
        'timetable substitution' => [\App\Models\TimetableSubstitution::class, 'timetable_access'],
        'whatsapp setting' => [\App\Models\WhatsappSetting::class, 'whatsapp_settings_access'],
        'branch' => [Branch::class, 'branch_access'],
        'course' => [Course::class, 'course_access'],
        'subject' => [Subject::class, 'subject_access'],
        'batch' => [Batch::class, 'batch_access'],
        'teacher' => [Teacher::class, 'teacher_access'],
        'staff' => [Staff::class, 'staff_access'],
        'user' => [User::class, 'user_access'],
        'role' => [Role::class, 'role_access'],
        'permission' => [Permission::class, 'permission_access'],
        'audit log' => [AuditLog::class, 'audit_log_access'],
        'student batch' => [StudentBatch::class, 'student_batch_access'],
        'staff attendance' => [StaffAttendance::class, 'staff_attendance_access'],
        'faculty log book' => [FacultyLogBook::class, 'faculty_log_access'],
        'extra class' => [ExtraClass::class, 'extra_class_access'],
        'holiday' => [Holiday::class, 'holiday_access'],
        'exam type' => [ExamType::class, 'exam_type_access'],
        'exam' => [Exam::class, 'exam_access'],
        'study material' => [StudyMaterial::class, 'study_material_access'],
        'timetable' => [Timetable::class, 'timetable_access'],
        'staff timetable' => [StaffTimetable::class, 'staff_timetable_access'],
        'homework' => [Homework::class, 'homework_access'],
        'student remark' => [StudentRemark::class, 'student_remark_access'],
        'notice' => [Notice::class, 'notice_access'],
        'fee head' => [FeeHead::class, 'fee_master_access'],
        'academic year' => [AcademicYear::class, 'fee_master_access'],
        'fee account' => [FeeAccount::class, 'fee_account_access'],
        'fee structure' => [FeeStructure::class, 'fee_structure_access'],
        'fee installment' => [FeeInstallment::class, 'fee_installment_access'],
        'concession' => [Concession::class, 'concession_access'],
        'student fee ledger' => [StudentFeeLedger::class, 'student_fee_ledger_access'],
        'student credit transaction' => [StudentCreditTransaction::class, 'credit_access'],
        'event' => [Event::class, 'event_access'],
        'external contact' => [ExternalContact::class, 'external_contact_access'],
        'report card' => [ReportCard::class, 'report_card_access'],
        'maintenance request' => [MaintenanceRequest::class, 'maintenance_access'],
        'inventory item' => [InventoryItem::class, 'inventory_access'],
        'whatsapp notification log' => [WhatsappNotificationLog::class, 'whatsapp_logs_access'],
        'biometric device log' => [BiometricDeviceLog::class, 'biometric_logs_access'],
    ];

    public static function countSources(): array
    {
        $reports = [];
        foreach (self::MODULES as $label => [$model]) {
            $reports['count_'.str_replace(' ', '_', $label)] = [Str::title($label).' · Count', 'Count module '.$label];
        }
        ksort($reports);
        return $reports;
    }

    private function moduleCount(User $user, string $question): ?string
    {
        $question = preg_replace('/[?!.।]+$/u', '', trim(mb_strtolower($question)));
        if (! preg_match('/^(?:(?:total|count|how many|kitne|kitni|कितने) (.+?)|(.+?) (?:count|kitne|kitni))(?: hain?)?$/u', $question, $parts)) {
            return null;
        }
        $module = Str::singular($parts[1] ?: $parts[2]);
        $module = ['branches' => 'branch', 'batches' => 'batch', 'बैच' => 'batch', 'टीचर' => 'teacher', 'शिक्षक' => 'teacher', 'courses' => 'course', 'homeworks' => 'homework'][$module] ?? $module;
        $module = Str::after($module, 'module ');
        if (! isset(self::MODULES[$module])) {
            return null;
        }
        [$model, $gate] = self::MODULES[$module];
        if (! $user->is_admin || ! $user->can($gate)) {
            return 'You do not have access to this report.';
        }

        $year = in_array(\App\Traits\BelongsToAcademicYear::class, class_uses_recursive($model), true);
        $scope = $year ? app(AcademicSession::class)->year()->name.', all dates' : 'All branches, all dates';
        $title = Str::title($module).' records • '.$scope;
        $field = match ($module) {
            'fee payment', 'salary payment' => 'payment_status',
            'faculty log book', 'extra class', 'student remark' => 'approval_status',
            'report card' => 'published_to_parent',
            'inventory transaction' => 'transaction_type',
            'holiday', 'student credit transaction' => 'type',
            'fee structure installment' => 'amount_type',
            'karma turn' => 'kind',
            default => 'status',
        };
        if (!\Illuminate\Support\Facades\Schema::hasColumn((new $model)->getTable(), $field)) {
            return $title.' • '.number_format($model::query()->count());
        }
        $counts = $model::query()->selectRaw($field.', COUNT(*) AS records')->groupBy($field)->orderByDesc('records')->get();
        $detail = $counts->map(function ($row) use ($field) {
            $value = $row->getRawOriginal($field);
            if ($field === 'published_to_parent') {
                $value = $value ? 'Published' : 'Unpublished';
            }
            $name = filled($value) ? Str::headline((string) $value) : 'Unspecified';
            return $name.' • '.number_format($row->records);
        });
        return $title.' • '.number_format($counts->sum('records')).($detail->isEmpty() ? '' : "\n".$detail->implode("\n"));
    }

    public function answer(User $user, string $question, ?int $child): ?string
    {
        if (str_starts_with($question, 'Catalogue ')) {
            return app(KarmaCatalogue::class)->answer($user, $question, $child);
        }
        if (str_starts_with($question, 'Count module ')) {
            return $this->moduleCount($user, $question) ?? 'This report is unavailable.';
        }
        if ($report = app(KarmaReports::class)->answer($user, $question)) {
            return $report;
        }
        if (!preg_match('/^(total students|student count|kitne students|students kitne)\b/i', $question) && ($summary = $this->moduleCount($user, $question))) {
            return $summary;
        }
        $matches = fn ($pattern) => preg_match("~($pattern)~iu", $question);
        $today = today('Asia/Kolkata');
        $month = $matches('month|mahine|mahina|महीन');
        $date = $month ? $today->copy()->startOfMonth() : $today;
        $end = $today->copy()->endOfDay();
        if ($matches('last month|previous month|pich[h]?le mahine|पिछले महीने')) {
            $date->startOfMonth()->subMonth();
            $end = $date->copy()->endOfMonth();
        } elseif ($matches('yesterday|बीते कल')) {
            $date = $today->copy()->subDay();
            $end = $date->copy()->endOfDay();
        }
        $period = $date->format('d M Y').($date->isSameDay($end) ? '' : ' – '.$end->format('d M Y'));
        $denied = 'You do not have access to this report.';

        if ($matches('pending fees?|fees? pending|outstanding fees?|बकाया फीस') && $user->is_admin) {
            if (! $user->can('fee_installment_access')) {
                return $denied;
            }
            $dues = FeeInstallment::where('due_amount', '>', 0);
            $count = (clone $dues)->distinct()->count('student_id');

            return "All branches • Outstanding installments (including future dues)\nStudents $count • ₹".number_format($dues->sum('due_amount'), 2);
        }

        if ($matches('expenses?|kharch|खर्च|salary paid|salary payment|वेतन भुगतान|refunds? (total|paid|amount)|total refunds?|कुल रिफंड')) {
            [$permission, $query, $column, $amount, $label] = match (true) {
                (bool) $matches('salary|वेतन') => ['salary_payment_access', SalaryPayment::where('payment_status', '!=', 'cancelled'), 'payment_date', 'paid_amount', 'Salary payments'],
                (bool) $matches('refund|रिफंड') => ['refund_access', Refund::where('status', 'completed'), 'refund_date', 'amount', 'Completed refunds'],
                default => ['expense_access', Expense::where('status', 'paid'), 'expense_date', 'amount', 'Paid expenses'],
            };
            if (! $user->is_admin || ! $user->can($permission)) {
                return $denied;
            }

            return "$period • $label (all branches) ₹".number_format($query->whereBetween($column, [$date->toDateString(), $end])->sum($amount), 2);
        }

        if ($matches('low stock|कम स्टॉक')) {
            if (! $user->is_admin || ! $user->can('inventory_access')) {
                return $denied;
            }
            $items = InventoryItem::whereColumn('current_stock', '<=', 'low_stock_level')->orderBy('current_stock');
            $count = (clone $items)->count();

            return "All branches • Low stock items $count\n".$items->limit(10)->get()->map(fn ($item) => "$item->name • $item->current_stock $item->unit")->implode("\n");
        }

        if ($matches('collection|aaj kitni fees? jama|कलेक्शन|आज कितनी फीस जमा')) {
            if (! $user->is_admin || ! $user->can('fee_payment_access')) {
                return $denied;
            }
            $amount = FeePayment::where('payment_status', '!=', 'cancelled')
                ->whereBetween('payment_date', [$date->toDateString(), $end])->sum('paid_amount');

            return "$period • Fee collection (all branches) ₹".number_format($amount, 2);
        }

        if ($matches('total students|student count|kitne students|students kitne|admissions? (today|this month)|कितने छात्र|admissions? count|kitne admission|^admissions?\b.*(month|today|mahine|yesterday)|कितने एडमिशन')) {
            if (! $user->is_admin || ! $user->can('student_access')) {
                return $denied;
            }
            $count = Student::whereBetween('admission_date', [$date->toDateString(), $end])->count();

            return 'All branches • Total students '.Student::count()."\nAdmissions ($period) $count";
        }

        if ($matches('enquir(y|ies)|inquir(y|ies)|पूछताछ')) {
            if (! $user->is_admin || ! $user->can('enquiry_access')) {
                return $denied;
            }
            $count = Enquiry::whereBetween('enquiry_date', [$date->toDateString(), $end])->count();

            return "$period • Enquiries (all branches) $count";
        }

        if ($matches('attendance|absent|present today|उपस्थिति|हाजिरी|अनुपस्थित') && $user->is_admin) {
            if (! $user->can('student_attendance_access')) {
                return $denied;
            }
            $counts = StudentAttendance::whereBetween('attendance_date', [$date->toDateString(), $end])
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            if ($counts->isEmpty()) {
                return "$period • No attendance recorded.";
            }

            return "$period • Attendance entries (all branches)\n".$counts
                ->map(fn ($total, $status) => ucfirst($status).' '.$total)->implode(' • ');
        }

        if ($question === 'Assigned teacher batches' && !$user->roles->contains('title', 'Teacher')) {
            return $denied;
        }
        if ($matches('assigned teacher batches|my batch|mere batch|meri batch|kaun.*batch|assigned batch|मेरे बैच|मेरी बैच') && $user->roles->contains('title', 'Teacher')) {
            if (! $user->teacherProfile || ! $user->canAny(['dashboard_access', 'timetable_access', 'batch_access'])) {
                return $denied;
            }
            $ids = TeacherAssignment::where('teacher_id', $user->teacherProfile->id)->where('status', 'active')->pluck('batch_id');
            $scheduled = Timetable::where('teacher_id', $user->teacherProfile->id)
                ->where('status', '!=', 'cancelled')
                ->where(fn ($q) => $q->whereNull('schedule_date')->orWhereDate('schedule_date', '>=', $today))
                ->pluck('batch_id');
            $names = Batch::whereIn('id', $ids->merge($scheduled)->filter()->unique())
                ->where('status', 'active')->orderBy('name')->pluck('name');

            return $names->isEmpty() ? 'No assigned batches.' : 'Assigned batches • '.$names->implode(', ');
        }

        $compare = $matches('compare|comparison|trend|तुलना|महीनेवार|month.wise|mahine.wise|pich[h]?le \d+|last \d+|पिछले \d+');
        $kind = match (true) {
            str_starts_with($question, 'My holiday ') => 'holiday',
            str_starts_with($question, 'My study materials') => 'materials',
            $question === 'My study mentor' => 'mentor',
            $question === 'My weekly study plan' => 'plan',
            $question === 'My next installment' => 'installment',
            str_starts_with($question, 'My subject teacher ') => 'faculty',
            (bool) $matches('weak (topic|chapter)|chapter.*(analysis|weak|kamzor)|कमजोर (अध्याय|टॉपिक)|kamzor (chapter|topic)') => 'chapters',
            (bool) $matches('performance|progress report|पढ़ाई कैसी|प्रदर्शन|marks.*(improve|badha|kam k)|अंक.*बढ़|padhai.*(kaise|kaisi)') => 'performance',
            $compare && $matches('result|marks|score|अंक|रिजल्ट|नतीज|test') => 'marksTrend',
            $compare && $matches('fees?|payment|फीस|भुगतान') => 'feesTrend',
            (bool) $matches('attendance|attandance|attendence|\d{1,2}%.*(classes|क्लास)|present kitn|absent|हाजिरी|हाज़िरी|उपस्थिति|गैरहाजिर') => 'presence',
            (bool) $matches('next exam|upcoming exam|agla (exam|test)|exam kab|अगली परीक्षा|परीक्षा कब') => 'exams',
            (bool) $matches('my homework|mera homework|homework due|aaj ka homework|होमवर्क|गृहकार्य') => 'homework',
            (bool) $matches('notices?|सूचना|नोटिस') => 'notices',
            (bool) $matches('timetable|time table|meri class|kaunsi class|class kab|class hai|क्लास|कक्षा|my class|kal .*class|aaj .*class|कल की क्लास|समय सारणी|class schedule|\b(?:aaj|aj|kal|today|tomorrow)\b.*\bsubjects?\b|\bsubjects?\b.*\b(?:aaj|aj|kal|today|tomorrow)\b|(?:आज|कल).*विषय') => 'schedule',
            (bool) $matches('my fees?\b|meri fees?\b|kitna (paisa|dues)|fee balance|fees? kitni|कितनी फीस|kitni fees? (pending|baki)|fees? jama|फीस जमा|मेरी फीस|fees? due|pending fees?|fees? pending|fees? baki|बकाया') => 'fees',
            (bool) $matches('my marks|mere marks|kitne marks|marks kitne|last exam|कितने अंक|मार्क्स|mera result|last test|my result|report card|मेरा रिजल्ट|मेरे अंक') => 'result',
            default => null,
        };
        if (! $kind) {
            return null;
        }

        $day = $matches('tomorrow|\bkal\b|कल') ? $today->copy()->addDay() : $today;
        if ($kind === 'schedule' && $user->roles->contains('title', 'Teacher') && $user->can('timetable_access')) {
            $teacher = $user->teacherProfile;

            return $teacher ? $this->schedule(Timetable::where('teacher_id', $teacher->id), $day, $question) : $denied;
        }
        if (! $user->can('my_portal_access')) {
            return $denied;
        }
        $student = $user->studentProfile;
        if (! $student) {
            $children = Student::where('guardian_user_id', $user->id);
            if (! $child && (clone $children)->count() > 1) {
                return 'Please select a child in My Portal, then ask again.';
            }
            $student = $children->when($child, fn ($q) => $q->whereKey($child))->first();
        }
        if (! $student) {
            return $denied;
        }
        $label = ($student->user?->name ?? 'Student').' • ';
        if ($kind === 'mentor') {
            $prefs = $student->user_id == $user->id ? app(KarmaMemory::class)->read($user) : [];
            return $label.app(KarmaMentor::class)->advice($student, $prefs);
        }
        if ($kind === 'chapters') {
            return $label.app(KarmaStudyReports::class)->chapterAdvice($student->id);
        }
        if ($kind === 'installment') {
            $due = FeeInstallment::where('student_id', $student->id)->where('due_amount', '>', 0)
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'cancelled'))
                ->orderByRaw('due_date IS NULL')->orderBy('due_date')->first();
            if (!$due) {
                return $label.'No unpaid installments listed.';
            }
            $date = $due->due_date ? \Carbon\Carbon::parse($due->due_date) : null;
            $when = $date ? ($date->lt($today) ? 'Overdue since ' : 'Due ').$date->format('d M Y') : 'Due date not assigned';

            return $label."Earliest unpaid installment\n".$when.' • ₹'.number_format($due->due_amount, 2);
        }
        if ($kind === 'holiday') {
            $days = \App\Models\Holiday::with('targets')->forBranchOrGlobal($student->branch_id)
                ->whereRaw('COALESCE(start_date, date) <= ?', [$day->toDateString()])
                ->whereRaw('COALESCE(end_date, start_date, date) >= ?', [$day->toDateString()])->get();
            $visible = $this->filterHolidaysForViewer($days, [
                'is_admin' => false, 'is_manager' => false, 'is_student' => true, 'is_parent' => false,
                'is_teacher' => false, 'is_staff' => false, 'branch_id' => $student->branch_id,
            ], collect([$student->id]));

            return $label.$day->format('D, d M').' • '.($visible->isEmpty()
                ? 'No holiday listed for you. Check notices for schedule changes.'
                : $visible->map(fn ($h) => $h->name.' ('.$h->type.')')->implode(', '));
        }
        if ($kind === 'fees') {
            $fees = FeeInstallment::where('student_id', $student->id)->get();

            return $label.($fees->isEmpty() ? 'No fee record found.' :
                'Paid ₹'.number_format($fees->sum('paid_amount'), 2)."\nPending ₹".number_format($fees->sum('due_amount'), 2));
        }
        if (in_array($kind, ['presence', 'feesTrend', 'marksTrend', 'performance'], true)) {
            return $label.app(KarmaProgress::class)->answer($student->id, $kind, $question, $today, (bool) $compare);
        }
        if ($kind === 'result') {
            $card = ReportCard::with('exam')->where('student_id', $student->id)
                ->where('published_to_parent', true)->latest('published_at')->first();

            return $label.($card ? ($card->exam?->title ?? 'Latest report')." • $card->marks_obtained/$card->total_marks" : 'No published report card.');
        }

        $ids = $student->studentBatches()->where('status', 'active')->pluck('batch_id')->push($student->batch_id)->filter();
        if ($kind === 'materials') {
            $subjects = $student->studentBatches()->where('status', 'active')->pluck('subject_id')
                ->merge(\Illuminate\Support\Facades\DB::table('batch_subject')->whereIn('batch_id', $ids)->pluck('subject_id'))->filter();
            $subject = trim(Str::after($question, 'My study materials'));
            $names = in_array($subject, ['math','maths','mathematics'], true) ? ['math','maths','mathematics'] : [$subject];
            $materials = \App\Models\StudyMaterial::where('status', 'active')->with('subject')
                ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $student->branch_id))
                ->where(fn ($q) => $q->whereIn('batch_id', $ids)
                    ->orWhere(fn ($general) => $general->whereNull('batch_id')
                        ->where(fn ($s) => $s->whereNull('subject_id')->orWhereIn('subject_id', $subjects))))
                ->when($subject !== '', fn ($q) => $q->whereHas('subject', fn ($s) => $s->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(name)'), $names)))
                ->latest()->limit(5)->get();

            return $label."Study materials\n".($materials->isEmpty() ? 'No matching materials listed for your batch.' :
                $materials->map(fn ($m) => ($m->subject?->name ?? 'General').' • '.$m->title)->implode("\n")."\nOpen My Portal → Study Materials for available files.");
        }
        if ($kind === 'plan') {
            $focus = \App\Models\KarmaPractice::where('student_id', $student->id)->whereNotNull('submitted_at')
                ->where('quantity', '>', 0)->selectRaw('subject, chapter, SUM(score) * 1.0 / SUM(quantity) as rate')
                ->groupBy('subject', 'chapter')->orderBy('rate')->limit(3)->get()
                ->map(fn ($p) => trim($p->subject.' '.$p->chapter))->filter()->values();
            $basis = 'Practice topics, lowest score first';
            if ($focus->isEmpty()) {
                $basis = 'Subjects from your timetable';
                $focus = Timetable::whereIn('batch_id', $ids)->where('status', '!=', 'cancelled')
                    ->where(fn ($q) => $q->whereNull('schedule_date')->orWhereBetween('schedule_date', [$today->toDateString(), $today->copy()->addDays(6)->endOfDay()]))
                    ->with('subject')->get()->pluck('subject.name')->filter()->unique()->values();
            }
            if ($focus->isEmpty()) {
                return $label.'Complete a chapter test or ask the office to add your batch timetable for a personal plan.';
            }
            $prefs = $student->user_id == $user->id ? app(KarmaMemory::class)->read($user) : [];
            $total = (int) ($prefs['minutes'] ?? 45);
            $review = (int) round($total / 3);
            $timed = $total - $review;
            $recall = (int) round(2 * $total / 9);
            $exercises = $total - 2 * $recall;
            $lines = ["Suggested study plan • {$total} minutes daily", $basis];
            for ($i = 0; $i < 7; $i++) {
                $topic = $focus[$i % $focus->count()];
                $task = match (true) {
                    $i === 6 => "Mixed test ({$timed} min) and error review ({$review} min)",
                    $i >= 3 => $topic." — timed practice ({$timed} min), correct mistakes ({$review} min)",
                    default => $topic." — recall ({$recall} min), exercises ({$exercises} min), review ({$recall} min)",
                };
                $lines[] = $today->copy()->addDays($i)->format('D d M').' • '.$task;
            }

            return $label.implode("\n", $lines);
        }
        if ($kind === 'faculty') {
            $name = Str::after($question, 'My subject teacher ');
            $names = in_array($name, ['math', 'maths', 'mathematics'], true) ? ['math', 'maths', 'mathematics'] : [$name];
            $teachers = Timetable::whereIn('batch_id', $ids)->where('status', '!=', 'cancelled')
                ->where(fn ($q) => $q->whereNull('schedule_date')->orWhereDate('schedule_date', '>=', $today))
                ->whereHas('subject', fn ($q) => $q->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(name)'), $names))
                ->with('teacher.user:id,name')->get()->pluck('teacher.user.name')->filter()->unique();

            return $label.Str::title($name).' • '.($teachers->isEmpty() ? 'No teacher listed in your timetable.' : $teachers->implode(', '));
        }
        if ($kind === 'exams') {
            $assigned = $student->studentBatches()->where('status', 'active')->whereNotNull('subject_id')->get();
            $exams = Exam::whereIn('batch_id', $ids)->where('status', '!=', 'cancelled')
                ->whereDate('exam_date', '>=', $today)
                ->where(function ($q) use ($assigned) {
                    $q->whereNull('subject_id');
                    foreach ($assigned as $assignment) {
                        $q->orWhere(fn ($r) => $r->where('subject_id', $assignment->subject_id)->where('batch_id', $assignment->batch_id));
                    }
                })->orderBy('exam_date')->orderBy('start_time')->limit(5)->get();

            return $label.($exams->isEmpty() ? 'No upcoming exams listed.' : "Upcoming exams\n".$exams->map(fn ($exam) => $exam->exam_date->format('d M Y').' '.substr((string) $exam->start_time, 0, 5).' • '.$exam->title)->implode("\n"));
        }

        if ($kind === 'homework') {
            $work = Homework::where('approval_status', 'approved')
                ->where(fn ($q) => $q->whereIn('batch_id', $ids)
                    ->orWhereHas('submissions', fn ($sub) => $sub->where('student_id', $student->id)))
                ->latest('homework_date')->limit(5)->get();

            return $label."Latest homework\n".($work->isEmpty() ? 'No approved homework.' :
                $work->map(fn ($row) => $row->title.' • '.($row->due_date ? 'Due '.substr($row->due_date, 0, 10) : 'No deadline'))->implode("\n"));
        }
        if ($kind === 'notices') {
            $notices = Notice::where('status', 'published')->whereDate('publish_date', '<=', $today)
                ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', $today))
                ->where(function ($q) use ($ids, $student) {
                    $q->whereIn('target_audience', ['all', 'students'])
                        ->orWhere(fn ($b) => $b->where('target_audience', 'batch')->whereIn('batch_id', $ids));
                    foreach (['branch', 'course'] as $target) {
                        $column = $target.'_id';
                        if ($student->$column) {
                            $q->orWhere(fn ($b) => $b->where('target_audience', $target)->where($column, $student->$column));
                        }
                    }
                })->latest('publish_date')->limit(4)->get();

            return $label."Notices\n".($notices->isEmpty() ? 'No active notices.' :
                $notices->map(fn ($row) => $row->title."\n".mb_substr(strip_tags($row->description ?? ''), 0, 350))->implode("\n\n"));
        }

        return $label.$this->schedule(Timetable::whereIn('batch_id', $ids), $day, $question);
    }

    private function schedule($query, $day, string $question): string
    {
        $next = str_contains($question, 'next class');
        $teacher = str_contains($question, 'with teacher');
        $end = $day->copy()->addDays($next ? 7 : 0);
        $slots = $query->with('subject')->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q->whereNull('schedule_date')
                ->orWhereBetween('schedule_date', [$day->toDateString(), $end->endOfDay()]))
            ->orderBy('start_time')->get();
        $now = now('Asia/Kolkata');
        for ($i = 0; $i <= ($next ? 7 : 0); $i++) {
            $date = $day->copy()->addDays($i);
            $rows = $slots->filter(fn ($r) => $r->schedule_date
                ? substr((string) $r->schedule_date, 0, 10) === $date->toDateString()
                : strcasecmp(trim((string) $r->day_of_week), $date->format('l')) === 0);
            if ($next) {
                $rows = $rows->filter(fn ($r) => $date->copy()->setTimeFromTimeString($r->start_time)->gt($now))->take(1);
                if ($rows->isEmpty()) {
                    continue;
                }
            }
            if ($teacher && $rows->isNotEmpty()) {
                $rows->load(['teacher.user:id,name',
                    'substitutions' => fn ($q) => $q->whereDate('substitution_date', $date)->latest('id'),
                    'substitutions.substituteTeacher.user:id,name']);
            }
            return $date->format('D, d M')." • Base timetable\n".($rows->isEmpty() ? 'No classes listed.' :
                $rows->map(function ($r) use ($teacher) {
                    $line = (trim((string) $r->subject?->name) ?: 'Subject not assigned')
                        .' • '.substr($r->start_time, 0, 5).'–'.substr($r->end_time, 0, 5)
                        .($r->room ? ' • '.$r->room : '');
                    if ($teacher) {
                        $change = $r->substitutions->first();
                        $faculty = $change ? $change->substituteTeacher : $r->teacher;
                        $line .= ' • Teacher: '.($faculty?->user?->name ?: 'Not assigned');
                    }
                    return $line;
                })->implode("\n"));
        }

        return 'No upcoming class listed through '.$end->format('d M Y').'.';
    }
}
