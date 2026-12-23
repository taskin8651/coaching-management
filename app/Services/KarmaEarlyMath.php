<?php

namespace App\Services;

use App\Models\KarmaPractice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class KarmaEarlyMath
{
    // The model proposes operands. Local arithmetic builds and checks each answer key.
    public function questions(KarmaPractice $paper, array $prior): ?array
    {
        if ($paper->track !== 'Class 1' || ! in_array(strtolower($paper->subject), ['mathematics', 'maths', 'math'], true)) {
            return null;
        }
        $types = match (mb_strtolower(trim($paper->chapter))) {
            'mixed topics', 'numbers', 'number sense' => ['add', 'subtract', 'next', 'before', 'missing', 'larger', 'smaller'],
            'addition', 'add', 'plus', 'जोड़' => ['add'],
            'subtraction', 'subtract', 'minus', 'घटाव' => ['subtract'],
            'addition and subtraction', 'addition & subtraction' => ['add', 'subtract'],
            'comparison', 'comparing numbers' => ['larger', 'smaller'],
            default => null,
        };
        if (! $types) {
            return null;
        }
        $limit = match ($paper->level) {
            'Foundation' => 10,
            'Advanced' => 50,
            default => 20,
        };
        $offset = count($prior);
        $count = min(5, $paper->quantity - $offset);
        $pairs = $this->pairs($limit, $count, $offset);
        $seen = [];
        foreach ($prior as $item) {
            $seen[KarmaQuiz::key($item['text'])] = true;
        }
        $questions = [];
        for ($i = 0; $i < $count; $i++) {
            $kind = $types[($offset + $i) % count($types)];
            $pair = $pairs[$i] ?? [];
            $a = is_int($pair['a'] ?? null) ? $pair['a'] : random_int(0, $limit);
            $b = is_int($pair['b'] ?? null) ? $pair['b'] : random_int(0, $limit);
            // Walk every possible pair if the model repeats a previous exercise.
            $width = $limit + 1;
            $space = $width * $width;
            $start = max(0, min($limit, $a)) * $width + max(0, min($limit, $b));
            for ($step = 0; $step < $space; $step++) {
                $n = ($start + $step * ($width + 1)) % $space;
                $x = intdiv($n, $width);
                $y = $n % $width;
                if (($kind === 'add' && $x + $y > $limit)
                    || ($kind === 'subtract' && $x < $y)
                    || (in_array($kind, ['larger', 'smaller'], true) && $x === $y)
                    || ($kind === 'next' && $x === $limit)
                    || ($kind === 'before' && $x === 0)
                    || ($kind === 'missing' && ($x === 0 || $x === $limit))) {
                    continue;
                }
                [$text, $answer] = $this->exercise($kind, $x, $y, $paper->language);
                $key = KarmaQuiz::key($text);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $choices = array_values(array_diff(range(max(0, $answer - 4), min($limit, $answer + 4)), [$answer]));
                shuffle($choices);
                if (in_array($kind, ['larger', 'smaller'], true)) {
                    $other = $x === $answer ? $y : $x;
                    $choices = array_merge([$other], array_diff($choices, [$other]));
                }
                $options = array_merge([$answer], array_slice($choices, 0, 3));
                shuffle($options);
                $questions[] = ['text' => $text, 'correct' => array_search($answer, $options, true), 'options' => array_map('strval', $options)];
                break;
            }
        }

        return $questions;
    }

    private function exercise(string $kind, int $x, int $y, string $language): array
    {
        $lang = match ($language) {
            'Hindi' => 1, 'Hinglish' => 2, default => 0,
        };

        return match ($kind) {
            'add' => ["$x + $y = ?", $x + $y],
            'subtract' => ["$x − $y = ?", $x - $y],
            'next' => [["What comes after $x?", "$x के बाद कौन सी संख्या आती है?", "$x ke baad kaunsa number aata hai?"][$lang], $x + 1],
            'before' => [["What comes before $x?", "$x से पहले कौन सी संख्या आती है?", "$x se pehle kaunsa number aata hai?"][$lang], $x - 1],
            'missing' => [($x - 1).', __, '.($x + 1), $x],
            'larger' => [["Which is greater, $x or $y?", "$x और $y में कौन बड़ा है?", "$x aur $y mein kaunsa bada hai?"][$lang], max($x, $y)],
            'smaller' => [["Which is smaller, $x or $y?", "$x और $y में कौन छोटा है?", "$x aur $y mein kaunsa chhota hai?"][$lang], min($x, $y)],
        };
    }

    private function pairs(int $limit, int $count, int $offset): array
    {
        $url = rtrim(config('karma.url'), '/');
        if (! preg_match('~^http://(127\.0\.0\.1|localhost):\d+$~', $url)) {
            return [];
        }
        $integer = ['type' => 'integer', 'minimum' => 0, 'maximum' => $limit];
        try {
            $response = Http::withoutRedirecting()->connectTimeout(1)->timeout(12)->post($url.'/api/chat', [
                'model' => config('karma.model'), 'stream' => false,
                'format' => ['type' => 'array', 'minItems' => $count, 'maxItems' => $count, 'items' => [
                    'type' => 'object', 'properties' => ['a' => $integer, 'b' => $integer], 'required' => ['a', 'b'],
                ]],
                'options' => ['num_predict' => 45 * $count, 'temperature' => 0.85],
                'messages' => [['role' => 'user', 'content' => "Plan $count varied Class 1 arithmetic exercises after exercise $offset. Choose distinct pairs a and b from 0 to $limit. Alternate small and large numbers."]],
            ]);
            $pairs = json_decode((string) $response->json('message.content'), true);

            return is_array($pairs) ? $pairs : [];
        } catch (ConnectionException $e) {
            return [];
        }
    }
}
