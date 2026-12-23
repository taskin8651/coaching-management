<?php

namespace App\Services;

use App\Models\KarmaTurn;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class KarmaThreads
{
    private function path(): string
    {
        return 'karma/threads/'.(int) auth()->id().'.enc';
    }

    private function metadata(): array
    {
        $value = Storage::disk('local')->get($this->path());
        return $value ? json_decode(decrypt($value, false), true, 8, JSON_THROW_ON_ERROR) : [];
    }

    public function change(string $thread, string $action, ?string $title = null): void
    {
        Cache::lock('karma:threads:'.auth()->id(), 8)->block(3, function () use ($thread, $action, $title) {
            $meta = $this->metadata();
            if ($action === 'delete') {
                unset($meta[$thread]);
            } else {
                abort_unless(KarmaTurn::mine()->where('thread', $thread)->exists(), 404);
                if ($action === 'rename') {
                    $meta[$thread]['title'] = trim($title);
                } else {
                    $meta[$thread]['pinned'] = $action === 'pin';
                }
            }
            $disk = Storage::disk('local');
            abort_unless($meta ? $disk->put($this->path(), encrypt(json_encode($meta, JSON_THROW_ON_ERROR), false))
                : $disk->delete($this->path()), 503, 'Unable to update chat preferences.');
        });
    }

    public function listing()
    {
        $meta = $this->metadata();
        $pinned = array_keys(array_filter($meta, fn ($m) => $m['pinned'] ?? false));
        $latest = KarmaTurn::mine()->selectRaw('MAX(id) as last_id')->groupBy('thread');
        $base = KarmaTurn::mine()->whereIn('id', $latest)->latest('id');
        $rows = (clone $base)->whereNotIn('thread',$pinned)->limit(50)->get();
        if ($pinned) {
            $rows = (clone $base)->whereIn('thread',$pinned)->get()->concat($rows);
        }
        return $rows->map(fn ($row) => [
            'thread' => $row->thread, 'date' => $row->created_at->timezone('Asia/Kolkata')->format('d M H:i'),
            'title' => $meta[$row->thread]['title'] ?? mb_substr(explode("\n\nExcerpt:",$row->question)[0],0,90),
            'pinned' => $meta[$row->thread]['pinned'] ?? false,
        ])->values();
    }
}
