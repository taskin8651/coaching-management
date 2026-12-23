<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class KarmaQuiz
{
    public static function key(string $text): string
    {
        return preg_replace('/[^\pL\pN\pM+\/=<>×÷.^-]/u', '', strtr(mb_strtolower($text), ['−' => '-', '*' => '×']));
    }

    public function generate(string $question, int $offset, array $previous, bool $allowPartial = false, array $exclude = []): ?array
    {
        if (! preg_match('/\b(\d{1,3})\s*(?:mcqs?|questions?|प्रश्न|सवाल)/iu', $question, $m)) {
            return null;
        }
        $total = (int) $m[1];
        if ($total < 1 || $total > 50 || $offset >= $total) {
            return ['answer' => 'Choose between 1 and 50 practice questions.', 'source' => 'Karma AI'];
        }
        $size = min(5, $total - $offset);
        $failure = ['answer' => 'Practice set unavailable. Check the local model and retry.', 'source' => 'Karma AI'];
        $url = rtrim(config('karma.url'), '/');
        if (! preg_match('~^http://(127\.0\.0\.1|localhost):\d+$~', $url)) {
            return $failure;
        }
        $known = array_fill_keys(array_map([self::class, 'key'], $exclude), true);
        $deadline = microtime(true) + 115;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $remaining = (int) ceil($deadline - microtime(true));
            if ($remaining < 3) {
                break;
            }
            $batch = $allowPartial ? max(1, $size - 2 * $attempt) : $size;
            $prompt = $allowPartial ? preg_replace('/^\d+ MCQs\./', "$batch MCQs.", $question) : $question;
            try {
                $result = $this->generateSet($url, $prompt, $offset, $previous, $total, $batch, $remaining, $attempt);
            } catch (ConnectionException $e) {
                break;
            }
            if ($allowPartial && isset($result['questions'])) {
                $fresh = [];
                foreach ($result['questions'] as $item) {
                    $key = self::key($item['text']);
                    if ($key !== '' && ! isset($known[$key])) {
                        $fresh[$key] = $item;
                    }
                }
                if (! $fresh) {
                    continue;
                }
                return ['questions' => array_values($fresh)];
            }
            if ($result !== null && ($allowPartial || ! isset($result['questions']) || count($result['questions']) === $size)) {
                return $result;
            }
        }

        return $failure;
    }

    private function generateSet(string $url, string $question, int $offset, array $previous, int $total, int $size, int $remaining, int $attempt): ?array
    {
        $format = ['type' => 'array', 'minItems' => $size, 'maxItems' => $size, 'items' => [
            'type' => 'object', 'properties' => [
                'question' => ['type' => 'string'],
                'correct' => ['type' => 'string'],
                'distractors' => ['type' => 'array', 'minItems' => 3, 'maxItems' => 3, 'items' => ['type' => 'string']],
            ], 'required' => ['question', 'correct', 'distractors'],
        ]];
        $response = Http::withoutRedirecting()->connectTimeout(2)->timeout($remaining)->post($url.'/api/chat', [
            'model' => config('karma.model'), 'stream' => false, 'format' => $format,
            'options' => ['num_predict' => 260 * $size, 'temperature' => 0.45 + 0.15 * $attempt, 'num_ctx' => 4096],
            'messages' => [
                ['role' => 'system', 'content' => "Write exactly $size concise academic practice MCQs for this portion of the test starting after question $offset. Check the calculation and make sure only one option is valid. Use unambiguous positive questions. In the question field write only the question stem, never options, solutions or answer labels. Write the correct answer as plain text in correct, then three clearly incorrect alternatives in distractors. All four options must be distinct and nonempty. No A/B/C/D prefixes. No explanations. Match the requested subject. Use English unless a different output language is explicitly requested. Avoid repeating earlier questions. Use no institutional or student information."],
                ['role' => 'user', 'content' => $question.($attempt ? " Use a new example with different values or a different concept. Check all options." : "")."\nEarlier practice sets: ".implode("\n", array_column($previous, 'answer'))],
            ],
        ]);
        if (! $response->successful()) {
            return ['answer' => 'Practice set unavailable. Check the local model and retry.', 'source' => 'Karma AI'];
        }
        $items = json_decode((string) $response->json('message.content'), true);
        if (! is_array($items) || ! array_is_list($items) || count($items) > $size) {
            return null;
        }
        $questions = [];
        $lines = [];
        $key = [];
        foreach ($items as $item) {
            if (! is_string($item['question'] ?? null) || trim($item['question']) === '' || ! is_string($item['correct'] ?? null) ||
                ! is_array($item['distractors'] ?? null) || count($item['distractors']) !== 3 ||
                count(array_filter($item['distractors'], 'is_string')) !== 3) {
                continue;
            }
            if (preg_match('/(?:^|\s)[(]?[A-E][.)]\s+.*?\s[(]?[B-E][.)]\s+|(?:correct\s+answer|answer\s*key|solution)\s*[:=]/isu', $item['question'])) {
                continue;
            }
            $options = array_map(fn ($value) => trim(preg_replace('/^\s*[A-D][.)]\s+/i', '', $value)), array_merge([$item['correct']], array_values($item['distractors'])));
            if (in_array('', $options, true) || count(array_unique(array_map('mb_strtolower', $options))) !== 4) {
                continue;
            }
            $correct = $options[0];
            shuffle($options);
            $number = $offset + count($questions) + 1;
            $lines[] = $number.'. '.$item['question'];
            foreach ($options as $j => $option) {
                $lines[] = chr(65 + $j).') '.$option;
            }
            $questions[] = ['text' => trim($item['question']), 'options' => $options, 'correct' => array_search($correct, $options, true)];
            $key[] = $number.'. '.chr(65 + array_search($correct, $options, true));
        }
        if (! $questions) {
            return null;
        }
        $size = count($questions);
        $lines[] = "\nDraft answer key • Teacher review required\n".implode('  ', $key);

        return ['questions' => $questions, 'answer' => implode("\n", $lines), 'source' => 'AI practice · Verify answers', 'tutor' => true, 'next' => $offset + $size < $total ? $offset + $size : null];
    }
}
