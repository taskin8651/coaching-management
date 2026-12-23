<?php

namespace App\Services;

use App\Models\FeePayment;
use App\Models\ReportCard;
use App\Models\StudentAttendance;
use Carbon\CarbonInterface;

class KarmaProgress
{
    public function answer(int $id, string $kind, string $question, CarbonInterface $today, bool $compare): string
    {
        if ($kind === 'performance') {
            return $this->performance($id, $today);
        }
        $q = mb_strtolower($question);
        $last = preg_match('/last month|previous month|pich+h?l[ae] (mahine?|mahina|month)|पिछले महीने|पिछला महीना/u', $q);
        $from = $today->copy()->startOfMonth();
        $to = $today->copy()->endOfDay();
        if ($compare) {
            $count = 2;
            if (preg_match('/(\d+)\s*(?:months?|mahin|मही)/u', $q, $m)) {
                $count = (int) $m[1];
                if ($count < 1 || $count > 12) {
                    return 'Please choose 1 to 12 months.';
                }
                if (preg_match('/last|past|पिछल|pich/u', $q) && ! preg_match('/including|current|इस महीने/u', $q)) {
                    $from->subMonth();
                    $to = $from->copy()->endOfMonth();
                }
            }
            $from->subMonths($count - 1);
        } elseif ($last) {
            $from->subMonth();
            $to = $from->copy()->endOfMonth();
        } elseif (preg_match('/yesterday|बीते कल|aaj|today|आज/u', $q)) {
            $from = $today->copy();
            if (preg_match('/yesterday|बीते कल/u', $q)) {
                $from->subDay();
            }
            $to = $from->copy()->endOfDay();
        }

        $range = [$from->toDateString(), $to];
        if ($kind === 'presence') {
            $rows = StudentAttendance::where('student_id', $id)->whereBetween('attendance_date', $range)->get(['attendance_date', 'status']);
            $column = 'attendance_date';
        } elseif ($kind === 'feesTrend') {
            $rows = FeePayment::where('student_id', $id)->where('payment_status', '!=', 'cancelled')->whereBetween('payment_date', $range)->get(['payment_date', 'paid_amount']);
            $column = 'payment_date';
        } else {
            $rows = ReportCard::where('student_id', $id)->where('published_to_parent', true)->whereBetween('published_at', $range)->where('total_marks', '>', 0)->whereNotNull('marks_obtained')->get(['published_at', 'marks_obtained', 'total_marks']);
            $column = 'published_at';
        }
        $months = $rows->groupBy(fn ($row) => substr((string) $row->$column, 0, 7));
        $lines = [];
        for ($date = $from->copy(); $date->lte($to); $date->addMonthNoOverflow()) {
            $part = $months->get($date->format('Y-m'), collect());
            $label = $date->format($from->isSameDay($to) ? 'd M Y' : 'M Y');
            $value = match ($kind) {
                'feesTrend' => $part->isEmpty() ? 'No payments recorded' : 'Paid ₹'.number_format($part->sum('paid_amount'), 2),
                'marksTrend' => $part->isEmpty() ? 'No published marks' : round(100 * $part->sum('marks_obtained') / $part->sum('total_marks'), 1).'% • '.$part->count().' published report(s)',
                default => $this->presence($part->pluck('status')),
            };
            $lines[] = $label.' • '.$value;
        }
        if ($kind === 'presence' && ! $compare && ! $last && $rows->isNotEmpty() && ! $from->isSameDay($to)) {
            $present = $rows->whereIn('status', ['late', 'present'])->count();
            $target = preg_match('/(\d{1,3})\s*%/', $q, $m) ? (int) $m[1] : null;
            if ($target > 0 && $target < 100) {
                $need = max(0, (int) ceil(($target * $rows->count() - 100 * $present) / (100 - $target)));
                $lines[] = $need ? "To reach $target% attendance, attend the next $need ".($need === 1 ? "class" : "classes")." in a row, assuming one attendance entry per class." : "$target% target reached.";
            } elseif ($present < $rows->count()) {
                $lines[] = 'Get notes for the classes you missed. You can also ask “How can I reach 85% attendance?”';
            }
        }

        return implode("\n", $lines);
    }

    private function presence($statuses): string
    {
        if ($statuses->isEmpty()) {
            return 'No attendance recorded';
        }
        $present = $statuses->intersect(['present', 'late'])->count();
        $absent = $statuses->filter(fn ($s) => $s === 'absent')->count();

        return "$present/{$statuses->count()} present (including late) • ".round(100 * $present / $statuses->count(), 1)."% • $absent absent";
    }

    private function performance(int $id, CarbonInterface $today): string
    {
        $cards = ReportCard::with('exam')->where('student_id', $id)->where('published_to_parent', true)
            ->where('total_marks', '>', 0)->whereNotNull('marks_obtained')->orderByDesc('published_at')->limit(2)->get();
        $attendance = StudentAttendance::where('student_id', $id)->whereBetween('attendance_date', [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfDay()])->pluck('status');
        $lines = ['Attendance '.$today->format('M Y').' • '.$this->presence($attendance)];
        $rates = [];
        foreach ($cards as $card) {
            $rate = round(100 * $card->marks_obtained / $card->total_marks, 1);
            $rates[] = $rate;
            $lines[] = ($card->exam?->title ?? 'Published test')." • $card->marks_obtained/$card->total_marks ($rate%)";
        }
        if (! $rates) {
            $lines[] = 'No published results yet. Ask your teacher for a short practice test.';
        } else {
            if (count($rates) === 2) {
                $lines[] = 'Latest vs previous • '.sprintf('%+.1f', $rates[0] - $rates[1]).' percentage points';
            }
            $missed = round($cards[0]->total_marks - $cards[0]->marks_obtained, 2);
            $lines[] = $missed > 0 ? "Marks missed on your last test: $missed. Retry the questions you missed, then take a short test without notes." : 'Full marks. Try a timed mixed-topic paper next.';
        }
        if ($attendance->contains('absent')) {
            $lines[] = 'Ask your teacher for notes and homework from the classes you missed.';
        }

        return implode("\n",$lines);
    }
}
