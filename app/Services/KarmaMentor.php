<?php

namespace App\Services;

use App\Models\KarmaPractice;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentAttendance;

class KarmaMentor
{
    public function advice(Student $student, array $preferences): string
    {
        $minutes = (int) ($preferences['minutes'] ?? 45);
        $goal = $preferences['goal'] ?? 'General';
        $today = today('Asia/Kolkata');
        $scores = KarmaPractice::where('student_id', $student->id)->whereNotNull('submitted_at')
            ->where('quantity', '>', 0)->whereNotNull('score')->latest('submitted_at')->limit(20)
            ->get(['subject','chapter','score','quantity'])->groupBy(fn ($row) => trim($row->subject.' / '.$row->chapter, ' /'))
            ->map(fn ($group) => round(100 * $group->sum('score') / $group->sum('quantity'), 1))->sort();
        $rates = ReportCard::where('student_id', $student->id)->where('published_to_parent', true)
            ->whereNotNull('marks_obtained')->where('total_marks', '>', 0)->latest('published_at')->limit(2)->get()
            ->map(fn ($card) => round(100 * $card->marks_obtained / $card->total_marks, 1));
        $missed = StudentAttendance::where('student_id', $student->id)->where('status', 'absent')
            ->whereBetween('attendance_date', [$today->copy()->startOfMonth()->toDateString(), $today->endOfDay()])->count();
        $lines = ["Study mentor • {$goal} • {$minutes} min"];
        if ($rates->isNotEmpty()) {
            $lines[] = 'Latest published score: '.$rates[0].'%'.($rates->count() > 1 ? sprintf(' (%+.1f points vs previous)', $rates[0] - $rates[1]) : '');
        }
        if ($missed) {
            $lines[] = "Absences this month: {$missed}. Collect missing notes before starting.";
        }
        $review = (int) floor($minutes / 4);
        $practice = $minutes - 2 * $review;
        if ($scores->isNotEmpty()) {
            $focus = $scores->keys()->first();
            $lines[] = 'Lowest recent practice score: '.$focus.' ('.$scores->first().'%).';
            $task = $scores->first() >= 85 ? 'Try a timed mixed set including '.$focus : 'Redo missed questions on '.$focus;
        } else {
            $focus = 'your current chapter';
            $lines[] = 'No scored chapter practice yet. Start with a short diagnostic test.';
            $task = 'Take a short chapter test in Tests & reports';
        }
        $lines[] = "1. {$review} min • Recall key ideas from {$focus} without notes.";
        $lines[] = "2. {$practice} min • {$task}.";
        $lines[] = "3. {$review} min • Check mistakes and write one correction for each.";
        $lines[] = 'Tomorrow, retry the missed questions without looking at the solution.';

        return implode("\n", $lines);
    }
}
