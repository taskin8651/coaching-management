<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Branch;
use App\Models\Course;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KarmaCatalogue
{
    private const DENIED = 'You do not have access to this report.';
    private const KINDS = ['fees','courses','batches','subjects','branches','structures'];

    private static function normalized(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['०'=>'0','१'=>'1','२'=>'2','३'=>'3','४'=>'4','५'=>'5',
            '६'=>'6','७'=>'7','८'=>'8','९'=>'9','आठवीं'=>'8th','आठवी'=>'8th','आठवां'=>'8th','eighth'=>'8th']);
        $text = preg_replace('/\b(?:class|grade|std)\s*(?=\d)/u', 'class ', $text);
        $text = preg_replace('/(?<!\d)(1[012]|[1-9])(?:st|nd|rd|th|वीं|वी|वाँ|वा)(?![\pL\d])/u', '$1', $text);
        return KarmaGuide::normalize($text);
    }

    private static function grade(string $q): ?string
    {
        $q = preg_replace('/\b\d+ 0\b/', '', $q);
        if (preg_match('/\b(1[012]|[1-9])\b/', $q, $m)) {
            return $m[1];
        }
        if (preg_match('/\b(xii|xi|ix|viii|vii|vi|iv|iii|ii|x|v)\b/', $q, $m)) {
            return (string) array_search($m[1], ['', 'i','ii','iii','iv','v','vi','vii','viii','ix','x','xi','xii'], true);
        }
        return null;
    }

    public static function hasBatchFilter(string $q): bool
    {
        return self::grade(self::normalized($q)) !== null || preg_match('/\b(cbse|icse|gseb|nios|neet|jee|commerce|humanities|morning|evening)\b/u',$q);
    }

    public static function matchesBatch(string $question, string $batch): bool
    {
        $q = self::normalized($question);
        $name = self::normalized($batch);
        $grade = self::grade($q);
        if ($grade && $grade !== self::grade($name)) {
            return false;
        }
        foreach (['cbse','icse','gseb','nios','neet','jee','commerce','humanities','morning','evening'] as $term) {
            if (str_contains(" $q ", " $term ") && !str_contains(" $name ", " $term ")) {
                return false;
            }
        }
        return true;
    }

    public static function recognize(string $question, ?string $previous): ?string
    {
        $q = self::normalized($question);
        if (preg_match('/\b(?:pending|outstanding|balance|installments?|baki|baaki|payment|refunds?|collection|compare|paid|dues?|total|count|discount|concession|scholarship|attendance|exam|homework|quiz|mcqs?|explain|chapter|notes|result|admissions?|student id)\b|जमा|बकाया|छात्रवृत्ति/u', $q)) {
            return null;
        }
        $grade = self::grade($q);
        $fee = preg_match('/\b(?:fees?|fees?structure|fis|feez|charges?|price|cost)\b|फीस|फ़ीस|शुल्क/u', $q);
        $batch = preg_match('/\bbatch(?:es)?\b|बैच/u', $q);
        $course = preg_match('/\bcourses?\b|कोर्स/u', $q);
        $subjects = preg_match('/\bsubjects?\b|विषय/u', $q);
        $hasContext = $previous && preg_match('/^Catalogue (fees|courses|batches|subjects|structures) (.*)$/u', $previous, $prior);
        if ($hasContext && preg_match('/^(?:(?:aur|and|what about|और) )?(?:class )?(?:\d{1,2}|cbse|icse|hq|surat|evening|morning|fees?|subjects?|batches|timings?)(?: ka| ki| ke| ka kya)?$/u', $q)) {
            $type = $fee ? 'fees' : ($subjects ? 'subjects' : ($batch || str_contains($q,'timing') ? 'batches' : $prior[1]));
            return 'Catalogue '.$type.' '.($grade ? $q : self::normalized($prior[2]).' '.$q);
        }
        if ($fee && ($grade || $batch || preg_match('/\b(neet|jee|nios|commerce|humanities|high school)\b/',$q) || preg_match('/\b(?:fee structure|fee chart|course fee list|course fees list|fees list|fee list|fees structure|course fees?|tuition fees?)\b|कोर्स की फीस/u', $q))) {
            if (preg_match('/\b(neet|jee)\b/', $q) && !$grade && !auth()->user()?->can('course_access')) {
                return null; // Preserve academy guide answers for entrance programmes.
            }
            return 'Catalogue fees '.$q;
        }
        if ($batch && !$fee && ($grade || !preg_match('/^batch timings?\b/', $q)) && !preg_match('/teacher|students?|faculty|assigned|total|how many|kitne|kitni|timetable|schedule|attendance|शिक्षक/u', $q)) {
            return 'Catalogue batches '.$q;
        }
        if ($subjects && ($grade || preg_match('/^(?:my |list |show |all )?subjects?$/u', $q))
            && !preg_match('/weak|kamzor|marks|today|tomorrow|aaj|kal|आज|कल/u', $q)) {
            return 'Catalogue subjects '.$q;
        }
        if ($course && !$fee && !preg_match('/how many|kitne|kitni|teacher|students?|duration of action|exam/u', $q)) {
            return 'Catalogue courses '.$q;
        }
        if (preg_match('/^(?:(?:all|our|show|list|active|academy|my) )*(?:branches|branch list|branch names|ब्रांच|शाखाएं)$/u', $q)) {
            return 'Catalogue branches '.$q;
        }

        return null;
    }

    public function answer(User $user, string $request, ?int $child): string
    {
        [, $kind, $question] = array_pad(explode(' ', $request, 3), 3, '');
        if (!in_array($kind, self::KINDS, true)) {
            return self::DENIED;
        }
        $q = self::normalized($question);
        $grade = self::grade($q);
        $admin = $user->is_admin;
        $teacher = $user->roles->contains('title', 'Teacher');
        if ($teacher && $kind === 'batches' && preg_match('/my batch|mere batch|meri batch|मेरे बैच/u', $q)) {
            return app(KarmaRecords::class)->answer($user, 'Assigned teacher batches', null) ?? self::DENIED;
        }
        $gate = ['courses'=>'course_access','fees'=>'course_access','structures'=>'fee_structure_access',
            'branches'=>'branch_access','batches'=>'batch_access','subjects'=>'subject_access'][$kind];
        $own = null;
        $branch = null;
        if (!$admin && !$teacher && $user->can('my_portal_access')) {
            $own = $user->studentProfile;
            if (!$own && $user->roles->contains('title', 'Parent')) {
                $children = Student::where('guardian_user_id', $user->id);
                if (!$child && (clone $children)->count() > 1) {
                    return 'Please select a child in My Portal, then ask again.';
                }
                $own = $children->when($child, fn ($s) => $s->whereKey($child))->first();
                if (!$own) {
                    return self::DENIED;
                }
            }
        }
        if ($own && (!$own->course_id || !$own->branch_id)) {
            return 'Your course or branch is not assigned. Please check with the office.';
        }
        if ($own && !in_array($kind, ['courses','batches','fees','subjects'], true)) {
            return self::DENIED;
        }
        if (!$own && !$user->can($gate)) {
            return self::DENIED;
        }
        if ($teacher && !$admin && ($kind === 'structures' || $kind === 'branches')) {
            return self::DENIED;
        }
        if (!$admin && !$own && !$teacher) {
            $branch = Branch::where('manager_id', $user->id)->value('id') ?: $user->staffProfile?->branch_id;
            if (!$branch) {
                return self::DENIED;
            }
        }
        $branches = Branch::where('status', 'active')->orderBy('name')->get(['id','name','city']);
        $branchTerms = [];
        foreach ($branches as $b) {
            $name = self::normalized($b->name);
            $branchTerms[] = $name;
            $branchTerms[] = preg_replace('/^.*?academy +/', '', $name);
            if (filled($b->city)) {
                $branchTerms[] = self::normalized($b->city);
            }
        }
        $has = static fn ($s, $word) => $word !== '' && str_contains(' '.$s.' ', ' '.$word.' ');
        $filter = collect($branchTerms)->sortByDesc(fn ($term) => mb_strlen($term))->first(fn ($word) => $has($q, $word));
        $scopeBranch = $own?->branch_id ?: $branch;
        if ($scopeBranch) {
            $branches = $branches->where('id', $scopeBranch);
        }
        if ($filter) {
            $branches = $branches->filter(fn ($b) => $has(self::normalized($b->name.' '.$b->city), $filter));
        }
        $branchNames = $branches->pluck('name','id');
        if ($kind === 'branches') {
            return $branches->isEmpty() ? 'No matching active branch.' : "Active branches\n".$branches->map(fn ($b) => $b->name.($b->city ? ' • '.$b->city : ''))->implode("\n");
        }
        $courseQuery = Course::where('status', 'active')->whereIn('branch_id', $branchNames->keys());
        $batchQuery = Batch::where('status', 'active')->whereIn('branch_id', $branchNames->keys());
        if ($own) {
            $batchIds = $own->studentBatches()->where('status', 'active')->pluck('batch_id')->push($own->batch_id)->filter();
            $batchQuery->whereIn('id', $batchIds);
            $courseQuery->whereKey($own->course_id);
        } elseif ($teacher && !$admin) {
            if (!$user->teacherProfile) {
                return self::DENIED;
            }
            $assignments = TeacherAssignment::where('teacher_id', $user->teacherProfile->id)->where('status', 'active')->get();
            $courseQuery->whereIn('id', $assignments->pluck('course_id'));
            $batchQuery->whereIn('id', $assignments->pluck('batch_id'));
        }
        $courses = $courseQuery->orderBy('name')->get(['id','branch_id','name','duration','fee'])->keyBy('id');
        $batches = $batchQuery->whereIn('course_id', $courses->keys())->orderBy('name')
            ->get(['id','name','course_id','branch_id','start_time','end_time']);
        $specificCourse = $courses->first(fn ($course) => !self::grade(self::normalized($course->name))
            && $has($q, self::normalized($course->name)));
        if ($specificCourse) {
            $courses = $courses->where('name', $specificCourse->name);
            $batches = $batches->whereIn('course_id', $courses->keys());
        }
        $terms = collect(['cbse','icse','gseb','nios','neet','jee','commerce','humanities','morning','evening','group'])
            ->filter(fn ($word) => $has($q, $word));
        $matches = static function ($label) use ($grade, $terms, $has) {
            $normalized = self::normalized($label);
            return (!$grade || self::grade($normalized) === $grade)
                && $terms->every(fn ($term) => $has($normalized, $term));
        };
        $batches = $batches->filter(fn ($b) => $matches($b->name.' '.$courses[$b->course_id]->name));
        $linked = $batches->pluck('course_id');
        $visible = $courses->filter(fn ($c) => $matches($c->name) || $linked->contains($c->id));
        $year = app(AcademicSession::class)->year()->name;
        $label = ['courses'=>'Courses','fees'=>'Course fees','batches'=>'Batches','subjects'=>'Subjects','structures'=>'Fee structures'][$kind];
        $header = $label.' • '.($grade ? "Class {$grade} • " : '').$year;
        $lines = [];
        if ($kind === 'courses') {
            foreach ($visible as $c) {
                $lines[] = implode(' • ', array_filter([$c->name, $branchNames[$c->branch_id], $c->duration]));
            }
        } elseif ($kind === 'batches') {
            foreach ($batches as $b) {
                $time = $b->start_time && $b->end_time ? substr($b->start_time,0,5).'–'.substr($b->end_time,0,5) : 'Timing not set';
                $lines[] = $b->name.' • '.$branchNames[$b->branch_id].' • '.$time;
            }
        } elseif ($kind === 'subjects') {
            $subjectIds = DB::table('batch_subject')->whereIn('batch_id', $batches->pluck('id'))->pluck('subject_id');
            $subjects = Subject::where('status','active')->whereIn('branch_id', $branchNames->keys())
                ->when($terms->isNotEmpty() || $own || $grade || ($teacher && !$admin),
                    fn ($s) => $s->whereIn('id', $subjectIds), fn ($s) => $s->whereIn('course_id', $visible->keys()))
                ->orderBy('name')->get(['name','branch_id']);
            foreach ($subjects->groupBy('branch_id') as $id => $list) {
                $lines[] = $branchNames[$id].' • '.$list->pluck('name')->unique()->implode(', ');
            }
        } else {
            $priced = [];
            if (($own && $kind === 'fees') || (($admin || $branch) && $user->can('fee_structure_access'))) {
                $today = today('Asia/Kolkata');
                $structures = FeeStructure::where('status','active')->whereIn('branch_id', $branchNames->keys())
                    ->where(fn ($s) => $s->whereNull('effective_from')->orWhereDate('effective_from','<=',$today))
                    ->where(fn ($s) => $s->whereNull('effective_to')->orWhereDate('effective_to','>=',$today))
                    ->orderByDesc('version_no')->get()->unique(fn ($s) => $s->root_fee_structure_id ?: $s->id);
                foreach ($structures as $s) {
                    $batch = $batches->firstWhere('id', $s->batch_id);
                    if (($s->batch_id && !$batch) || ($s->course_id && !$courses->has($s->course_id))) {
                        continue;
                    }
                    if ($own && $s->standard && !$batch) {
                        $standard = self::grade(self::normalized($s->standard));
                        if (!$standard || !$batches->contains(fn ($b) => self::grade(self::normalized($b->name)) === $standard)) {
                            continue;
                        }
                    }
                    if ($own && (!$s->course_id || ($s->board && !$s->batch_id && !$batches->contains(fn ($b) => $has(self::normalized($b->name), self::normalized($s->board)))))) {
                        continue;
                    }
                    if (!$matches(implode(' ', [$s->standard,$s->board,$s->title,$batch?->name,$courses->get($s->course_id)?->name]))) {
                        continue;
                    }
                    $title = $own ? ($batch?->name ?? $courses[$s->course_id]->name) : $s->title;
                    $lines[] = $title.' • '.$branchNames[$s->branch_id].' • '.self::price($s->total_fee);
                    if ($s->total_fee > 0 && ((!$s->batch_id && !$s->standard && !$s->board) || $own || ($grade && !$s->batch_id && !$s->board))) {
                        $priced[] = $s->course_id;
                    }
                }
            }
            if ($kind === 'fees') {
                foreach ($visible as $c) {
                    if (in_array($c->id, $priced)) {
                        continue;
                    }
                    $batchNames = $batches->where('course_id', $c->id)->pluck('name')->implode(', ');
                    $detail = ($grade || $terms->isNotEmpty()) && $batchNames ? ' ('.$batchNames.')' : '';
                    $lines[] = $c->name.$detail.' • '.$branchNames[$c->branch_id].($c->duration ? ' • '.$c->duration : '').' • '.self::price($c->fee);
                }
            }
        }
        if (!$lines) {
            return $header."\nNo matching active record in your scope. Please check the class, board or branch with the office.";
        }

        if ($kind === 'fees') {
            usort($lines, fn ($a, $b) => (int) str_ends_with($a, 'Fee not configured') <=> (int) str_ends_with($b, 'Fee not configured'));
        }
        return $header."\n".implode("\n", array_unique($lines));
    }

    private static function price($amount): string
    {
        return (float) $amount > 0 ? '₹'.number_format((float) $amount, 2) : 'Fee not configured';
    }
}
