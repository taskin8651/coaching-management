<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class KarmaLibrary
{
    private function path(): string
    {
        return storage_path('app/karma-library.json');
    }

    public function all(): array
    {
        return is_file($this->path()) ? json_decode(File::get($this->path()), true, 512, JSON_THROW_ON_ERROR) : [];
    }

    public function change(array $input): array
    {
        $lock = fopen($this->path().'.lock', 'c');
        try {
            abort_unless(flock($lock, LOCK_EX), 503);
            $docs = $this->all();
            $id = $input['id'] ?? (string) Str::uuid();
            $previous = $docs[$id] ?? null;
            if (isset($input['id'])) {
                abort_unless(isset($docs[$id]) && $docs[$id]['version'] === ($input['version'] ?? null), 409);
            }
            if ($input['action'] === 'remove') {
                unset($docs[$id]);
            } else {
                $docs[$id] = [
                    'id' => $id, 'version' => (string) Str::uuid(),
                    'title' => $input['title'], 'pages' => array_values($input['pages']),
                    'published' => (bool) $input['published'],
                ];
            }
            $json = json_encode($docs, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            abort_if(strlen($json) > 3000000 || count($docs) > 50, 422, 'Library limit reached (50 files or 3 MB of text).');
            File::replace($this->path(), $json);
            if ($previous) {
                app(KarmaSemantic::class)->forget($previous);
            }

            return $docs;
        } finally {
            fclose($lock);
        }
    }

    private function terms(string $s): array
    {
        $aliases = [
            'admissions' => 'admission', 'प्रवेश' => 'admission', 'दाखिला' => 'admission', 'एडमिशन' => 'admission',
            'फीस' => 'fees', 'शुल्क' => 'fees', 'fee' => 'fees', 'नीट' => 'neet', 'जेईई' => 'jee', 'छात्रवृत्ति' => 'scholarship',
            'स्कॉलरशिप' => 'scholarship', 'बैच' => 'batch', 'समय' => 'timing', 'timings' => 'timing', 'पता' => 'address',
            'कागजात' => 'documents', 'दस्तावेज' => 'documents', 'document' => 'documents', 'प्रक्रिया' => 'process',
        ];
        $words = preg_split('/[^\pL\pN\pM]+/u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY);
        $stop = explode(' ', 'the what when which is of to for a an and are do please how tell me about can hai hain kab ka ki ke kya kahan se aur mein mujhe batao kitni kitna kaise kya क्या कब कैसे का की के है हैं में और कितनी कितना');
        $terms = [];
        foreach (array_diff($words, $stop) as $word) {
            $terms[$aliases[$word] ?? $word] = true;
        }

        return $terms;
    }

    public function search(string $question): ?array
    {
        $query = $this->terms($question);
        if (! $query) {
            return null;
        }
        $best = null;
        $top = 0;
        $docs = $this->all();
        foreach ($docs as $doc) {
            if (! $doc['published']) {
                continue;
            }
            $title = $this->terms($doc['title']);
            foreach ($doc['pages'] as $page => $text) {
                foreach (preg_split('/\R+/u', $text ?? '', -1, PREG_SPLIT_NO_EMPTY) as $line) {
                    foreach (mb_str_split($line, 620) as $part) {
                        $body = $this->terms($part);
                        $matches = count(array_intersect_key($query, $body));
                        $total = count(array_intersect_key($query, $body + $title));
                        if (! $matches || $total < min(2, count($query)) || $total * 2 < count($query)) {
                            continue;
                        }
                        $score = ($matches + $total) / (1 + log(1 + count($body)) / 8);
                        if ($score > $top) {
                            $top = $score;
                            $best = ['answer' => trim($part), 'source' => $doc['title'].' · Page '.($page + 1)];
                        }
                    }
                }
            }
        }

        return $best ?? app(KarmaSemantic::class)->retrieve($question, $docs);
    }
}
