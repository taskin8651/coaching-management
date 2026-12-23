<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KarmaTurn;
use App\Services\KarmaConnection;
use App\Services\KarmaMemory;
use App\Services\KarmaThreads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class KarmaHistoryController extends Controller
{
    public function history(Request $request)
    {
        abort_unless(config('karma.enabled'), 404);
        $data = $request->validate([
            'action' => 'required|in:list,read,delete,flag,stats,correct,status,rate,memory,remember,forget,rename,pin,unpin',
            'title' => 'required_if:action,rename|string|max:90',
            'goal' => 'required_if:action,remember|in:General,Class 6,Class 7,Class 8,Class 9,Class 10,Class 11,Class 12,JEE,NEET',
            'language' => 'required_if:action,remember|in:English,Hindi,Hinglish',
            'minutes' => 'required_if:action,remember|integer|min:15|max:180',
            'recall' => 'required_if:action,remember|boolean',
            'thread' => 'required_if:action,read,delete,rename,pin,unpin|uuid',
            'id' => 'required_if:action,flag,correct,rate|integer',
            'vote' => 'required_if:action,rate|in:up,down',
            'correction' => 'required_if:action,correct|string|max:3000',
            'before' => 'sometimes|integer|min:1',
        ]);
        $action = $data['action'];
        $mine = KarmaTurn::mine();
        if (in_array($action, ['memory', 'remember', 'forget'], true)) {
            $memory = app(KarmaMemory::class);
            if ($action !== 'memory') {
                $memory->save($request->user(), $action === 'forget' ? [] : $request->only('goal','language','minutes','recall'));
            }
            $result = ['profile' => $memory->read($request->user())];
        } elseif ($action === 'rate') {
            $turn = $mine->findOrFail($data['id']);
            Cache::put('karma:vote:'.$turn->id, $data['vote'], now()->addDays(30));
            $result = ['ok' => true];
        } elseif ($action === 'list') {
            $result = app(KarmaThreads::class)->listing();
        } elseif (in_array($action, ['rename','pin','unpin'], true)) {
            app(KarmaThreads::class)->change($data['thread'], $action, $data['title'] ?? null);
            $result = ['ok'=>true];
        } elseif ($action === 'read') {
            $result = $mine->where('thread', $data['thread'])->when(isset($data['before']), fn ($q) => $q->where('id', '<', $data['before']))
                ->latest('id')->limit(30)->get()->reverse()->values()->map(function ($turn) use ($request) {
                    $summary = $turn->summary();
                    $summary['vote'] = Cache::get('karma:vote:'.$turn->id);
                    if (! $turn->correction && str_starts_with($summary['answer'], 'I am sorry,')) {
                        $summary['suggestions'] = app(\App\Services\KarmaSuggestions::class)->related($request->user(), $summary['question']);
                    }

                    return $summary;
                });
        } elseif ($action === 'delete') {
            $result = ['deleted' => $mine->where('thread', $data['thread'])->delete()];
            if ($result['deleted']) {
                app(KarmaThreads::class)->change($data['thread'], 'delete');
            }
        } elseif ($action === 'flag') {
            $turn = $mine->findOrFail($data['id']);
            abort_if($turn->kind === 'erp', 422, 'Check ERP records with the office.');
            $turn->update(['flagged' => true]);
            $result = ['ok' => true];
        } else {
            abort_unless($request->user()->is_admin, 403);
            if ($action === 'status') {
                $result = app(KarmaConnection::class)->status();
            } elseif ($action === 'correct') {
                $turn = KarmaTurn::where('flagged', true)->findOrFail($data['id']);
                $turn->update(['correction' => $data['correction'], 'flagged' => false]);
                $result = ['ok' => true];
            } else {
                $recent = KarmaTurn::where('created_at', '>=', now()->subDays(30));
                $keys = (clone $recent)->latest('id')->limit(100)->pluck('id')->map(fn ($id) => 'karma:vote:'.$id)->all();
                $votes = $keys ? array_count_values(array_filter(Cache::many($keys))) : [];
                $result = [
                    'up' => $votes['up'] ?? 0, 'down' => $votes['down'] ?? 0,
                    'users' => (clone $recent)->distinct()->count('user_id'),
                    'byType' => $recent->selectRaw('kind, COUNT(*) as total, AVG(elapsed_ms) as ms')->groupBy('kind')->get(),
                    'review' => KarmaTurn::where('flagged', true)->oldest('id')->limit(20)->get()->map->summary(),
                ];
            }
        }

        return response()->json($result)->header('Cache-Control', 'no-store');
    }
}
