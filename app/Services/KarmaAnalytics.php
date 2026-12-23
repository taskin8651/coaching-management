<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Branch;
use App\Models\FeeInstallment;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentBatch;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\User;

class KarmaAnalytics
{
    public const SOURCES = [
        'strength' => ['Student count by batch', 'Insights strength'],
        'absences' => ['Students marked absent', 'Insights absences'],
        'highest_dues' => ['Highest pending student fees', 'Insights highest_dues'],
        'teacher_load' => ['Scheduled classes per teacher', 'Insights teacher_load'],
        'branch_income' => ['Fee collection by branch', 'Insights branch_income'],
        'new_admissions' => ['New admissions by day', 'Insights new_admissions'],
    ];

    private const GATES = [
        'strength' => ['student_access', 'batch_access', 'student_batch_access'],
        'absences' => ['student_access', 'student_attendance_access'],
        'highest_dues' => ['student_access', 'fee_installment_access'],
        'teacher_load' => ['teacher_access', 'timetable_access'],
        'branch_income' => ['branch_access', 'fee_payment_access'],
        'new_admissions' => ['student_access'],
    ];

    public static function detect(string $question): ?string
    {
        $q = KarmaGuide::normalize($question);
        $has = fn ($pattern) => preg_match("~$pattern~u", $q);
        if ($has('\b(my|meri|mera|maine|homework|explain|generate|quiz|mcqs?)\b|मेरी|मेरा')) {
            return null;
        }
        return match (true) {
            $has('branch|ब्रांच|शाखा') && $has('collection|revenue|कमाई|कलेक्शन|fees? jama') => 'branch_income',
            $has('absent|अनुपस्थित|गैरहाजिर') && $has('who|list|kon|kaun|students?|बच्चे|कौन|छात्र') => 'absences',
            $has('fees?|dues?|बकाया|फीस') && $has('pending|dues?|outstanding|baki|baaki|बकाया') && $has('highest|largest|max|most|top|sabse|सबसे') => 'highest_dues',
            $has('teacher|faculty|टीचर|शिक्षक') && $has('classes|class count|lectures|periods|kitni class|क्लास') => 'teacher_load',
            $has('admissions?|एडमिशन|दाखिल') && $has('new|naye|nae|kitne|how many|नए|कितने|daily|by day') && !$has('year|saal|साल|why|kyu') => 'new_admissions',
            $has('students?|bachche|bache|बच्चे|छात्र|विद्यार्थी|strength') && $has('batch|बैच|cbse|icse|class|कक्षा|\b\d{1,2}(st|nd|rd|th)\b') &&
                $has('kitne|how many|count|total|strength|कितने|संख्या') => 'strength',
            default => null,
        };
    }

    public function report(User $user, string $prompt): array
    {
        [, $key, $raw] = array_pad(explode(' ', $prompt, 3), 3, '');
        if (!isset(self::GATES[$key]) || !$user->is_admin || !$user->can(self::GATES[$key])) {
            return ['source'=>'ERP','answer'=>'You do not have access to this report.'];
        }
        $q = KarmaGuide::normalize($raw);
        $today = today('Asia/Kolkata');
        $day = match (true) {
            (bool) preg_match('/yesterday|बीते कल|kal tha/u', $q) => $today->copy()->subDay(),
            $key === 'teacher_load' && preg_match('/tomorrow|\bkal\b|कल/u', $q) => $today->copy()->addDay(),
            default => $today,
        };
        $start = $day->copy();
        $end = $day->copy();
        if (in_array($key, ['branch_income','new_admissions','absences'], true)) {
            if (preg_match('/last month|previous month|pich+h?le mahine|पिछले महीने/u', $q)) {
                $start = $today->copy()->startOfMonth()->subMonth();
                $end = $start->copy()->endOfMonth();
            } elseif (!$day->isBefore($today) && !preg_match('/today|aaj|आज/u', $q)
                && ($key !== 'absences' || preg_match('/month|mahine|महीने/u', $q))) {
                $start = $today->copy()->startOfMonth();
            }
        }
        $range = [$start->toDateString(), $end->copy()->endOfDay()];
        $period = ($start->isSameDay($end) ? '' : $start->format('d M').' – ').$end->format('d M Y');
        $rows = [];
        $money = in_array($key, ['highest_dues','branch_income'], true);
        $note = '';
        switch ($key) {
            case 'strength':
                $period = app(AcademicSession::class)->year()->name;
                $batches = Batch::where('status','active')->orderBy('name')->get(['id','name']);
                $batches = $batches->filter(fn ($b) => KarmaCatalogue::matchesBatch($q, $b->name));
                $students = Student::where('status','active')->whereIn('batch_id', $batches->pluck('id'))
                    ->get(['id','batch_id'])->groupBy('batch_id');
                $assigned = StudentBatch::where('status','active')->whereIn('batch_id', $batches->pluck('id'))
                    ->whereIn('student_id', Student::where('status','active')->select('id'))
                    ->get(['student_id','batch_id'])->groupBy('batch_id');
                $all = collect();
                foreach ($batches as $b) {
                    $ids = $students->get($b->id, collect())->pluck('id')
                        ->merge($assigned->get($b->id, collect())->pluck('student_id'))->unique();
                    $all = $all->merge($ids);
                    $rows[] = [$b->name, $ids->count()];
                }
                $note = 'Unique active students: '.$all->unique()->count().'. Each batch counts a student once.';
                break;
            case 'absences':
                $entries = StudentAttendance::whereBetween('attendance_date',$range)->where('status','absent')
                    ->whereIn('student_id', Student::select('id'));
                if (KarmaCatalogue::hasBatchFilter($q)) {
                    if (!$user->can('batch_access')) {
                        return ['source'=>'ERP','answer'=>'You do not have access to this report.'];
                    }
                    $entries->whereIn('batch_id', Batch::get(['id','name'])->filter(fn ($b) => KarmaCatalogue::matchesBatch($q,$b->name))->pluck('id'));
                }
                $days = $entries->selectRaw('student_id, COUNT(DISTINCT attendance_date) AS days_absent')
                    ->groupBy('student_id')->pluck('days_absent','student_id');
                foreach (Student::whereIn('id',$days->keys())->with('user:id,name')->get() as $s) {
                    $rows[] = [($s->user?->name ?: 'Student').' #'.$s->id, (int) $days[$s->id]];
                }
                $note = count($rows).' students with an absent entry. Values count distinct dates, not full-day absences.';
                break;
            case 'highest_dues':
                $period = app(AcademicSession::class)->year()->name;
                $dues = FeeInstallment::where('due_amount','>',0)->where(fn ($b) => $b->whereNull('status')->orWhere('status','!=','cancelled'))
                    ->whereIn('student_id', Student::select('id'))->groupBy('student_id')->selectRaw('student_id, SUM(due_amount) AS pending')
                    ->orderByDesc('pending')->orderBy('student_id')->limit(10)->pluck('pending','student_id');
                foreach (Student::whereIn('id',$dues->keys())->with('user:id,name')->get() as $s) {
                    $rows[] = [($s->user?->name ?: 'Student').' #'.$s->id, (float) $dues[$s->id]];
                }
                $note = 'Top 10 outstanding balances, including future installments.';
                break;
            case 'teacher_load':
                $slots = Timetable::where('status','!=','cancelled')
                    ->where(fn ($b) => $b->whereDate('schedule_date',$day)->orWhere(fn ($weekly) => $weekly->whereNull('schedule_date')
                        ->whereRaw('LOWER(TRIM(day_of_week)) = ?', [strtolower($day->format('l'))])))
                    ->with(['substitutions'=>fn ($s) => $s->whereDate('substitution_date',$day)->latest('id')])->get();
                $counts = $slots->map(fn ($r) => $r->substitutions->first()?->substitute_teacher_id ?? $r->teacher_id)->filter()->countBy();
                foreach (Teacher::whereIn('id',$counts->keys())->with('user:id,name')->get() as $t) {
                    $rows[] = [($t->user?->name ?: 'Teacher').' #'.$t->id, $counts[$t->id]];
                }
                $note = 'Scheduled slots with substitutions. Cancelled and unassigned slots excluded.';
                break;
            case 'branch_income':
                $totals = FeePayment::where('payment_status','!=','cancelled')->whereBetween('payment_date',$range)
                    ->groupBy('branch_id')->selectRaw('branch_id, SUM(paid_amount) AS collected')->pluck('collected','branch_id');
                foreach (Branch::orderBy('name')->get(['id','name']) as $b) {
                    $rows[] = [$b->name, (float) ($totals[$b->id] ?? 0)];
                }
                $note = 'Gross payments assigned to branches. Excludes cancelled payments, before refunds.';
                break;
            case 'new_admissions':
                $dates = Student::whereBetween('admission_date',$range)->selectRaw('DATE(admission_date) AS joined, COUNT(*) AS admissions')
                    ->groupByRaw('DATE(admission_date)')->pluck('admissions','joined');
                for ($cursor=$start->copy(); $cursor->lte($end); $cursor->addDay()) {
                    $rows[] = [$cursor->format('d M'), (int) ($dates[$cursor->toDateString()] ?? 0)];
                }
                $note = 'Total admissions: '.$dates->sum();
        }
        if ($key !== 'new_admissions') {
            usort($rows, fn ($a,$b) => $b[1] <=> $a[1] ?: strnatcasecmp($a[0],$b[0]));
        }
        $title = self::SOURCES[$key][0];
        $lines = array_map(fn ($r) => $r[0].' • '.($money ? '₹'.number_format($r[1],2) : $r[1]), $rows);
        $answer = $title.' • '.$period."\n".($rows ? $note."\n".implode("\n",$lines) : 'No matching records.');
        return ['source'=>'ERP','answer'=>$answer,'report'=>compact('title','period','note','rows','money')];
    }
}
