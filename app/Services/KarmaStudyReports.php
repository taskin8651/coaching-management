<?php

namespace App\Services;

use App\Models\FeePayment;
use App\Models\KarmaPractice;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KarmaStudyReports
{
    public function children(User $user)
    {
        if (! $user->can('my_portal_access') || $user->studentProfile) {
            return collect();
        }

        return Student::where('guardian_user_id', $user->id)->with('user')->get();
    }

    public function types(User $user): array
    {
        $types = ['practice' => 'My chapter practice'];
        $self = $user->can('my_portal_access') && ($user->studentProfile || $this->children($user)->isNotEmpty());
        $admin = $user->is_admin;
        if ($self || ($admin && $user->can(['student_access', 'report_card_access']))) {
            $types['results'] = 'Published results by subject';
        }
        if ($self || ($admin && $user->can(['student_access', 'student_attendance_access']))) {
            $types['attendance'] = 'Monthly attendance';
        }
        if ($self || ($admin && $user->can(['student_access', 'fee_payment_access']))) {
            $types['payments'] = 'Monthly student payments';
        }
        if ($self) {
            $types['chapters'] = 'Student chapter analysis';
        }
        if ($admin && $user->can('fee_payment_access')) {
            $types['collection'] = 'All branches · fee collection';
        }
        if ($user->roles->contains('title', 'Teacher') && $user->can('report_card_access') && $user->teacherProfile) {
            $types['batch'] = 'My assigned batches · published results';
        }

        return $types;
    }

    private function student(User $user, ?int $id): Student
    {
        if ($user->can('my_portal_access') && $user->studentProfile) {
            return $user->studentProfile;
        }
        $query = Student::query();
        if (! $user->is_admin) {
            abort_unless($user->can('my_portal_access'), 403);
            $query->where('guardian_user_id', $user->id);
            if (! $id && (clone $query)->count() === 1) {
                return $query->firstOrFail();
            }
        }
        abort_unless($id, 422, 'Choose a student first.');

        return $query->findOrFail($id);
    }

    private function chapters($query): array
    {
        $parts = $query->selectRaw('track, subject, chapter, count(*) as attempts, sum(score) as correct_count, sum(quantity) as total')
            ->groupBy('track', 'subject', 'chapter')->get();

        return $parts->map(fn ($r) => [($r->track ? $r->track.' · ' : '').$r->subject, $r->chapter, (int) $r->attempts, (int) $r->correct_count, (int) $r->total,
            round(100 * $r->correct_count / $r->total, 1)])->sortBy(5)->values()->all();
    }

    public function chapterAdvice(int $studentId): string
    {
        $rows = $this->chapters(KarmaPractice::where('student_id', $studentId)->whereNotNull('submitted_at'));
        if (! $rows) {
            return 'No chapter scores yet. Complete a chapter test in Tests & reports to see which chapters need more practice. Overall exam marks alone cannot show this.';
        }

        return implode("\n", array_map(fn ($r) => "$r[0] • $r[1] — $r[3]/$r[4] ($r[5]%)", array_slice($rows, 0, 3)))."\n".$this->advice($rows, true);
    }

    private function advice(array $rows, bool $chapter): string
    {
        if (! $rows) {
            return 'No scores in this period. Try a wider date range.';
        }
        $r = $rows[0];
        $topic = $chapter ? $r[0].' / '.$r[1] : $r[0];
        $sample = $chapter ? $r[4] : $r[1];
        $note = $sample < ($chapter ? 10 : 2) ? 'Limited data. Confirm with another test. ' : '';
        if ($r[count($r) - 1] >= 90) {
            return $note.'Try a timed mixed practice set to check retention.';
        }

        return $note."Start with $topic. Review mistakes, practise five related questions and retest in two days.";
    }

    public function build(User $user, array $data): array
    {
        $type = $data['type'];
        $types = $this->types($user);
        abort_unless(isset($types[$type]), 403);
        $from = CarbonImmutable::parse($data['from'], 'Asia/Kolkata')->startOfDay();
        $to = CarbonImmutable::parse($data['to'], 'Asia/Kolkata')->endOfDay();
        abort_if($to->lt($from) || $to->gt($from->addYear()->endOfDay()), 422, 'Choose a period of at most one year.');
        $range = [$from->toDateString(), $to->toDateTimeString()];
        $scope = 'My practice';
        if (! in_array($type, ['practice', 'collection', 'batch'], true)) {
            $student = $this->student($user, $data['student_id'] ?? null);
            $scope = ($student->user?->name ?? 'Student').' (#'.$student->id.')';
        }
        $note = '';
        if ($type === 'practice' || $type === 'chapters') {
            $query = KarmaPractice::whereBetween('submitted_at', [$from->utc(), $to->utc()]);
            if ($type === 'practice') {
                $query->where('user_id', $user->id);
            } else {
                $query->where('student_id', $student->id);
            }
            $columns = ['Class / subject', 'Chapter', 'Tests', 'Correct', 'Questions', 'Score %'];
            $rows = $this->chapters($query);
            $note = 'AI practice only. '.$this->advice($rows, true);
        } elseif ($type === 'results' || $type === 'batch') {
            $batch = $type === 'batch';
            $query = ReportCard::query()->with(['exam.subject', 'batch'])->where('published_to_parent', true)
                ->whereBetween('published_at', $range)->whereNotNull('marks_obtained')->where('total_marks', '>', 0);
            if ($batch) {
                $scope = 'Current teacher assignments';
                $teacher = $user->teacherProfile->id;
                $query->whereExists(fn ($q) => $q->selectRaw('1')->from('teacher_assignments as ta')
                    ->join('exams as ex', 'ex.id', '=', 'report_cards.exam_id')
                    ->where('ta.teacher_id', $teacher)->where('ta.status', 'active')
                    ->whereColumn('ta.batch_id', 'report_cards.batch_id')
                    ->whereColumn('ex.batch_id', 'ta.batch_id')
                    ->where(fn ($match) => $match->whereNull('ta.subject_id')->orWhereColumn('ta.subject_id', 'ex.subject_id')));
            } else {
                $query->where('student_id', $student->id);
            }
            $columns = [$batch ? 'Batch / subject' : 'Subject', 'Reports', 'Marks', 'Possible', 'Score %'];
            $rows = $query->get()->groupBy(fn ($r) => ($batch ? ($r->batch?->name ?? 'Batch').' / ' : '').($r->exam?->subject?->name ?? $r->exam?->title ?? 'Unassigned'))
                ->map(fn ($group, $name) => [(string) $name, $group->count(), (float) $group->sum('marks_obtained'), (float) $group->sum('total_marks'), round(100 * $group->sum('marks_obtained') / $group->sum('total_marks'), 1)])
                ->sortBy(4)->values()->all();
            $note = 'By publication date. Exam title is used if the subject is missing. '.$this->advice($rows, false);
        } elseif ($type === 'attendance') {
            $columns = ['Month', 'Entries', 'Present', 'Late', 'Absent', 'Attendance %'];
            $rows = StudentAttendance::where('student_id', $student->id)->whereBetween('attendance_date', $range)
                ->selectRaw("substr(attendance_date,1,7) as period, count(*) as entries, sum(case when status='present' then 1 else 0 end) as attended, sum(case when status='late' then 1 else 0 end) as late_count, sum(case when status='absent' then 1 else 0 end) as missed")
                ->groupBy('period')->orderBy('period')->get()->map(fn ($r) => [$r->period, (int) $r->entries, (int) $r->attended, (int) $r->late_count, (int) $r->missed, round(100 * ($r->attended + $r->late_count) / $r->entries, 1)])->all();
            $note = 'Late counts as present. Months without records are omitted.';
        } else {
            $query = FeePayment::where('payment_status', '!=', 'cancelled')->whereBetween('payment_date', $range);
            if ($type === 'collection') {
                $scope = 'All branches';
            } else {
                $query->where('student_id', $student->id);
            }
            $columns = ['Month', 'Payments', 'Paid (INR)'];
            $rows = $query->selectRaw('substr(payment_date,1,7) as period, count(*) as entries, sum(paid_amount) as paid')
                ->groupBy('period')->orderBy('period')->get()->map(fn ($r) => [$r->period, (int) $r->entries, (float) $r->paid])->all();
            $note = 'Total INR '.number_format(array_sum(array_column($rows, 2)), 2).'. Cancelled payments excluded. Refunds are separate.';
        }

        return ['title' => $types[$type], 'scope' => $scope, 'period' => $from->format('d M Y').' – '.$to->format('d M Y'), 'columns' => $columns, 'rows' => $rows, 'note' => $note];
    }

    public function download(array $report)
    {
        return response()->streamDownload(function () use ($report) {
            $book = new Spreadsheet;
            $sheet = $book->getActiveSheet();
            $sheet->setTitle('Karma report');
            $end = chr(64 + count($report['columns']));
            foreach ([$report['title'], $report['scope'].' · '.$report['period'], $report['note']] as $i => $line) {
                $n = $i + 1;
                $sheet->mergeCells("A$n:$end$n")->setCellValueExplicit('A'.$n, $line, DataType::TYPE_STRING);
                $sheet->getRowDimension($n)->setRowHeight($n === 3 ? 48 : 25);
            }
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('124B51');
            $sheet->getStyle('A3')->getAlignment()->setWrapText(true);
            foreach (array_merge([$report['columns']], $report['rows']) as $r => $values) {
                foreach ($values as $i => $value) {
                    $sheet->setCellValueExplicit(chr(65 + $i).($r + 5), $value, is_string($value) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
                }
            }
            foreach (range('A', $end) as $col) {
                $sheet->getColumnDimension($col)->setWidth($col === 'A' ? 35 : 24);
            }
            $sheet->getStyle("A5:{$end}5")->getFill()->setFillType('solid')->getStartColor()->setRGB('15565B');
            $sheet->getStyle("A5:{$end}5")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->freezePane('A6');
            $sheet->setAutoFilter("A5:$end".(5 + count($report['rows'])));
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'Karma-report-'.now()->format('Ymd').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }
}
