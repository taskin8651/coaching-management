<?php

namespace App\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KarmaIntents
{
    // Admins choose a preset. The existing ERP reader always enforces the caller's permissions.
    public const REPORTS = [
        'today_teacher' => ["Today's timetable with teachers", 'My timetable today with teacher'],
        'tomorrow_teacher' => ["Tomorrow's timetable with teachers", 'My timetable tomorrow with teacher'],
        'next_teacher' => ['Next class with teacher', 'My timetable next class with teacher'],
        'holiday_today' => ['Holiday today', 'My holiday today'],
        'attendance_yesterday' => ['Attendance yesterday', 'My attendance yesterday'],
        'attendance_trend' => ['Attendance · Last 3 months', 'My attendance last 3 months'],
        'marks_trend' => ['Marks · Last 3 months', 'My marks last 3 months'],
        'payment_trend' => ['Payments · Last 3 months', 'My fee payments last 3 months'],
        'today' => ["Today's timetable", 'My timetable today'],
        'tomorrow' => ["Tomorrow's timetable", 'My timetable tomorrow'],
        'next_class' => ['Next class', 'My timetable next class'],
        'installment' => ['Next installment', 'My next installment'],
        'holiday' => ['Holiday tomorrow', 'My holiday tomorrow'],
        'materials' => ['Study materials', 'My study materials'],
        'mentor' => ['Personal study mentor', 'My study mentor'],
        'plan' => ['Weekly study plan', 'My weekly study plan'],
        'fees' => ['Fee balance', 'My fee balance'],
        'attendance' => ['Attendance this month', 'My attendance this month'],
        'attendance_today' => ['Attendance today', 'My attendance today'],
        'attendance_last' => ['Attendance last month', 'My attendance last month'],
        'result' => ['Latest report card', 'My report card'],
        'exam' => ['Upcoming exams', 'Next exam'],
        'homework' => ['Homework', 'My homework'],
        'notices' => ['Latest notices', 'Latest notices'],
        'progress' => ['Academic performance', 'My performance'],
        'chapters' => ['Weak chapters', 'Weak chapters'],
    ];

    public const CATALOGUE = [
        'course_fees' => ['Course fees by class or batch', 'Catalogue fees'],
        'courses' => ['Courses and duration', 'Catalogue courses'],
        'batches' => ['Batches and timings', 'Catalogue batches'],
        'subjects' => ['Subjects by class or batch', 'Catalogue subjects'],
        'branches' => ['Branches and cities', 'Catalogue branches'],
        'structures' => ['Active fee structures', 'Catalogue structures'],
    ];

    public const MANAGEMENT = [
        'best_batch' => ['Highest batch attendance', 'Highest batch attendance'],
        'admissions_year' => ['Year-to-date admissions comparison', 'Compare admissions by year'],
        'collection_today' => ['Fee collection today', 'Fee collection today'],
        'collection_last' => ['Fee collection last month', 'Fee collection last month'],
        'teacher_batches' => ['Assigned teacher batches', 'Assigned teacher batches'],
        'students' => ['Students and new admissions', 'Total students'],
        'collection' => ['Fee collection this month', 'Fee collection this month'],
        'collection_trend' => ['Collection trend', 'Last 6 months collection'],
        'outstanding' => ['Outstanding fees', 'Pending fees'],
        'expenses' => ['Monthly expenses', 'Monthly expenses'],
        'salary' => ['Salary paid this month', 'Salary paid this month'],
        'refunds' => ['Refunds this month', 'Total refunds this month'],
        'leads' => ['New enquiries today', 'New enquiries today'],
        'stock' => ['Low inventory', 'Low stock'],
        'cash_flow' => ['Monthly cash flow', 'Cash flow this month'],
        'batch_attendance' => ['Lowest batch attendance', 'Lowest batch attendance'],
    ];

    public static function reports(): array
    {
        $grades = [];
        for ($i = 1; $i <= 12; $i++) {
            $grades['grade_fee_'.$i] = ['Class '.$i.' fees', 'Catalogue fees class '.$i];
        }

        $variants = array_map(fn ($row) => [$row[0], $row[1]], KarmaQuestions::variants());
        return self::REPORTS + KarmaAnalytics::SOURCES + self::CATALOGUE + $grades + self::MANAGEMENT + $variants + KarmaRecords::countSources();
    }

    private static function fingerprint(string $phrase): string
    {
        return hash('sha256', KarmaGuide::normalize($phrase));
    }

    public static function resolve(string $question): ?string
    {
        $intent = DB::table('karma_intents')->where('fingerprint', self::fingerprint($question))->value('intent');

        $intent ??= KarmaQuestions::match($question);
        if (!$intent) {
            return null;
        }
        $prompt = self::reports()[$intent][1] ?? null;
        return (isset(self::CATALOGUE[$intent]) || isset(KarmaAnalytics::SOURCES[$intent])) ? $prompt.' '.$question : $prompt;
    }

    public static function mappings(): array
    {
        return DB::table('karma_intents')->orderBy('id')->get()->groupBy('group_key')
            ->map(function ($rows) {
                $row = $rows->first();

                return ['id' => $row->id, 'question' => $row->phrase, 'aliases' => $rows->skip(1)->pluck('phrase')->implode(' | '),
                    'intent' => $row->intent, 'answer' => self::reports()[$row->intent][0] ?? 'Unavailable report'];
            })->reverse()->values()->all();
    }

    public static function save(string $phrases, string $intent, ?int $replace): void
    {
        $group = (string) Str::uuid();
        $rows = [];
        foreach (explode('|', $phrases) as $phrase) {
            $phrase = trim($phrase);
            if (mb_strlen(KarmaGuide::normalize($phrase)) < 3 || KarmaGuide::privateText($phrase)) {
                throw ValidationException::withMessages(['question' => 'Use a complete question without personal details.']);
            }
            $hash = self::fingerprint($phrase);
            $rows[$hash] = ['group_key' => $group, 'phrase' => $phrase, 'intent' => $intent, 'fingerprint' => $hash];
        }
        try {
            DB::transaction(function () use ($replace, $rows) {
                if ($replace) {
                    self::remove($replace);
                }
                DB::table('karma_intents')->insert(array_values($rows));
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['question' => 'A phrase already belongs to another ERP link. Search for it and edit that link.']);
        }
    }

    public static function remove(int $id): void
    {
        $group = DB::table('karma_intents')->where('id', $id)->value('group_key');
        abort_unless($group && DB::table('karma_intents')->where('group_key', $group)->delete(), 409, 'This link has changed. Refresh before editing.');
    }
}
