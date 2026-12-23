<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class KarmaGuide
{
    public function path(): string
    {
        return storage_path('app/karma-guide.txt');
    }

    public function read(): array
    {
        $text = is_file($this->path()) ? File::get($this->path()) : '';

        return ['guide' => $text, 'version' => hash('sha256', $text)];
    }

    public static function normalize(string $value): string
    {
        return trim(preg_replace('/[^\pL\pM\pN]+/u', ' ', mb_strtolower($value)));
    }

    public static function privateText(string $text): bool
    {
        return (bool) preg_match('/@|https?:\/\/|(?:\d[ \-().]*){7,}|\b(?:password|otp|passcode|aadhaar|aadhar|roll no|student id|my name is|mera naam)\b|मेरा नाम|पासवर्ड/iu', $text);
    }

    public static function queueFields(string $question, array $payload): array
    {
        if (empty($payload['suggestions']) || ! in_array($payload['source'], ['Academy guide', 'Karma AI'], true)
            || preg_match('/currently unavailable|stopped responding/i', $payload['answer'])
            || self::privateText($question) || mb_strlen($question) > 300) {
            return [];
        }
        $key = self::normalize($question);
        if (mb_strlen($key) < 3) {
            return [];
        }

        return ['training_status' => 'pending', 'training_key' => hash_hmac('sha256', $key, config('app.key'))];
    }

    public function save(string $text, ?string $version, bool $append = false): array
    {
        return Cache::lock('karma-guide-write', 15)->block(5, function () use ($text, $version, $append) {
            $current = $this->read();
            abort_if($version !== null && ! hash_equals($current['version'], $version), 409, 'The guide has changed. Reload before saving.');
            $text = $append ? trim(rtrim($current['guide'])."\n".$text) : $text;
            if (mb_strlen($text) > 100000) {
                throw ValidationException::withMessages(['guide' => 'The guide is limited to 100,000 characters.']);
            }
            $keys = [];
            foreach (preg_split('/\R/u', $text) as $index => $line) {
                if (! str_contains($line, '=>')) {
                    continue;
                }
                [$phrases, $answer] = explode('=>', $line, 2);
                foreach (explode('|', $phrases) as $phrase) {
                    $key = self::normalize($phrase);
                    if ($key === '' || trim($answer) === '' || str_contains($phrases, '=')) {
                        throw ValidationException::withMessages(['guide' => 'Check the question and answer on line '.($index + 1).'.']);
                    }
                    if (isset($keys[$key]) && $keys[$key] !== trim($answer)) {
                        throw ValidationException::withMessages(['guide' => 'A different answer already uses “'.trim($phrase).'”. Edit that entry first.']);
                    }
                    $keys[$key] = trim($answer);
                }
            }
            File::replace($this->path(), $text);

            return $this->read();
        });
    }
}
