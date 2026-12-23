<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KarmaPractice;
use App\Services\KarmaCurriculum;
use App\Services\KarmaEarlyMath;
use App\Services\KarmaQuiz;
use App\Services\KarmaStudyReports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KarmaStudyController extends Controller
{
    public function page(Request $request, KarmaStudyReports $reports)
    {
        abort_unless(config('karma.enabled'), 404);

        return response()->view('admin.karma-study', [
            'types' => $reports->types($request->user()),
            'children' => $reports->children($request->user()),
            'tracks' => KarmaCurriculum::subjects(),
            'recent' => KarmaPractice::where('user_id', $request->user()->id)->latest('id')->limit(20)
                ->get(['id', 'track', 'subject', 'chapter', 'quantity', 'score', 'created_at']),
        ])->header('Cache-Control', 'no-store');
    }

    public function practice(Request $request, KarmaQuiz $quiz, KarmaEarlyMath $math)
    {
        abort_unless(config('karma.enabled'), 404);
        $user = $request->user();
        $data = $request->validate([
            'action' => 'required|in:start,more,read,submit',
            'id' => 'required_unless:action,start|integer|min:1',
            'track' => 'nullable|string|max:80',
            'subject' => 'required_if:action,start|string|max:80',
            'chapter' => 'nullable|string|max:120',
            'quantity' => 'required_if:action,start|integer|between:1,50',
            'level' => 'required_if:action,start|in:Foundation,Standard,Advanced',
            'language' => 'required_if:action,start|in:English,Hindi,Hinglish',
            'answers' => 'required_if:action,submit|array|max:50',
            'answers.*' => 'nullable|integer|between:0,3',
        ]);
        $mine = fn () => KarmaPractice::where('user_id', $user->id);
        if ($data['action'] === 'start') {
            $paper = new KarmaPractice($request->only('track', 'subject', 'level', 'language', 'quantity'));
            $paper->chapter = $data['chapter'] ?? 'Mixed topics';
            $paper->user_id = $user->id;
            $paper->student_id = $user->can('my_portal_access') ? $user->studentProfile?->id : null;
            $paper->items = [];
        } else {
            $paper = $mine()->findOrFail($data['id']);
        }
        if ($data['action'] === 'submit') {
            $paper = DB::transaction(function () use ($mine, $data) {
                $paper = $mine()->lockForUpdate()->findOrFail($data['id']);
                abort_if($paper->submitted_at, 409, 'This test has already been graded.');
                $items = $paper->items;
                abort_unless(count($items) === $paper->quantity && array_is_list($data['answers']) && count($data['answers']) === count($items), 422, 'Incomplete paper or invalid answer list.');
                $score = 0;
                foreach ($items as $i => &$item) {
                    $item['selected'] = $data['answers'][$i] === null ? null : (int) $data['answers'][$i];
                    if ($item['selected'] === $item['correct']) {
                        $score++;
                    }
                }
                $paper->update(['items' => $items, 'score' => $score, 'submitted_at' => now()]);

                return $paper;
            });
        } elseif (in_array($data['action'], ['start', 'more'], true)) {
            $prior = $paper->items;
            $offset = count($prior);
            abort_if($paper->submitted_at || $offset >= $paper->quantity, 409, 'Paper already generated.');
            $fresh = $math->questions($paper, $prior);
            if ($fresh === null) {
                $target = KarmaCurriculum::guidance($paper->track);
                $topic = $paper->chapter === 'Mixed topics'
                    ? 'Cover different topics from this subject.'
                    : "Chapter: {$paper->chapter}. Stay within this chapter.";
                $question = "{$paper->quantity} MCQs. $target Subject: {$paper->subject}. $topic Level: {$paper->level}. Language: {$paper->language}.";
                $exclude = array_column($prior, 'text');
                $result = $quiz->generate($question, $offset, [['answer' => mb_substr(implode("\n", $exclude), -2400)]],
                    allowPartial: true, exclude: $exclude);
                $fresh = $result['questions'] ?? [];
            }
            if (! $fresh) {
                return response()->json(['message' => 'No new valid questions came back from the local model. Check Ollama and retry.'], 503);
            }
            $seen = array_merge($prior, $fresh);
            $paper = DB::transaction(function () use ($paper, $mine, $offset, $seen) {
                $locked = $paper->exists ? $mine()->lockForUpdate()->findOrFail($paper->id) : $paper;
                abort_if(count($locked->items) !== $offset || $locked->submitted_at, 409, 'Reopen this paper to see the latest set.');
                $locked->items = array_values($seen);
                $locked->save();

                return $locked;
            });
        }

        return response()->json($paper->paper())->header('Cache-Control', 'no-store');
    }

    public function report(Request $request, KarmaStudyReports $reports)
    {
        abort_unless(config('karma.enabled'), 404);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys($reports->types($request->user())))],
            'student_id' => 'nullable|integer|min:1',
            'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'format' => 'required|in:preview,xlsx',
        ]);
        $report = $reports->build($request->user(), $data);

        return $data['format'] === 'xlsx' ? $reports->download($report) :
            response()->json($report)->header('Cache-Control','no-store');
    }
}
