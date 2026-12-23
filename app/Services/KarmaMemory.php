<?php

namespace App\Services;

use App\Models\KarmaTurn;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class KarmaMemory
{
    private function path(User $user): string
    {
        return 'karma/preferences/'.(int) $user->id.'.enc';
    }

    public function read(User $user): array
    {
        $file = Storage::disk('local')->get($this->path($user));

        return $file ? json_decode(decrypt($file, false), true, 8, JSON_THROW_ON_ERROR) : [];
    }

    public function save(User $user, array $profile): void
    {
        $disk = Storage::disk('local');
        $path = $this->path($user);
        $ok = $profile ? $disk->put($path, encrypt(json_encode($profile, JSON_THROW_ON_ERROR), false)) : $disk->delete($path);
        abort_unless($ok, 503, 'Unable to change study memory.');
    }

    // Explicit opt-in. Use only the user's own retained academic exchanges.
    public function recall(string $question, ?string $thread): array
    {
        $continue = preg_match('/^(continue|resume|resume last lesson|pick up|last lesson|continue my last lesson|pichli class se|aage padhao|आगे पढ़ाओ)$/u', KarmaGuide::normalize($question));
        $terms = fn ($s) => array_unique(array_filter(explode(' ', KarmaGuide::normalize($s)),
            fn ($word) => mb_strlen($word) >= 4 && !in_array($word, ['what','when','give','explain','example','examples','please','again','class','teach','more','question','about','with','solve','batao','samjhao','this','that','chapter','simple','previous','last','lesson','help','from','practice','show','step','steps','kaise'])));
        $words = $terms($question);
        if (!$continue && !$words) {
            return [];
        }
        $turns = KarmaTurn::mine()->where('kind', 'tutor')->where('flagged', false)
            ->when($thread, fn ($q) => $q->where('thread', '!=', $thread))
            ->latest('id')->limit(60)->get();
        $best = 0;
        $match = [];
        foreach ($turns as $turn) {
            $q = $turn->question;
            $answer = $turn->correction ?? $turn->reply;
            if (!$answer || preg_match('/^(continue|resume|continue my last lesson|resume last lesson|आगे पढ़ाओ)$/u', KarmaGuide::normalize($q)) || str_contains($q, 'Excerpt:') || KarmaGuide::privateText($q.' '.$answer)) {
                continue;
            }
            $score = $continue ? 1 : count(array_intersect($words, $terms($q)));
            if ($score > $best) {
                $best = $score;
                $match = [['question' => mb_substr($q, 0, 300), 'answer' => mb_substr($answer, 0, 500)]];
                if ($continue) {
                    break;
                }
            }
        }

        return $match;
    }
}
