<?php

namespace App\Services;

use App\Models\User;

class KarmaSuggestions
{
    private const TOPICS = [
        'fees' => 'fees?|payment|install?ments?|dues?|refund|scholarships?|scholership|discount|concession|baki|paisa|फीस|शुल्क|छात्रवृत्ति|भुगतान|बकाया',
        'attendance' => 'attendance|attendence|attandance|attendanc|attandence|attendanse|absent|present today|haziri|hajri|हाजिरी|उपस्थिति',
        'schedule' => 'class(es)?|batches|batch|timings?|schedule|timetable|periods?|holidays?|chutti|chhutti|छुट्टी|बैच|क्लास|समय',
        'exam' => 'exams?|tests?|results?|marks?|scores?|rank|performance|grades?|report card|परीक्षा|अंक|रिजल्ट',
        'work' => 'homework|assignments?|worksheets?|notes|होमवर्क|गृहकार्य',
        'academy' => 'academy|karma|coaching|admissions?|admision|admisson|registration|enroll?ment|hostel|transport|canteen|bus service|branches|branch|office|faculty|teachers?|contact|address|phone|प्रवेश|एडमिशन|कोचिंग|पता',
    ];

    private function topic(string $question): ?string
    {
        foreach (self::TOPICS as $name => $pattern) {
            if (preg_match("~(?<![\\pL\\pM])(?:$pattern)(?![\\pL\\pM])~iu", $question)) {
                return $name;
            }
        }

        return null;
    }

    public function needsGuide(string $question): bool
    {
        $topic = $this->topic($question);

        if (preg_match('/^(?:explain|define|teach me|help me study)\b/i', $question) && $this->studyTopic($question) && ! in_array($topic, ['fees', 'academy'], true)) {
            return false;
        }

        return in_array($topic, ['fees', 'academy', 'attendance'], true)
            || (bool) preg_match('/\b(?:batches|batch|timings?|holidays?|chh?utti|timetable)\b|छुट्टी|बैच/iu', $question)
            || ($topic && preg_match('/\b(?:my|our|mera|meri|mere|kab|kitn[aei]|where|when|aaj|kal|today|tomorrow)\b|मेरी|मेरा|कब/iu', $question));
    }

    public function decorate(User $user, string $question, array $payload): array
    {
        $answer = trim($payload['answer']);
        $source = $payload['source'];
        $isTutor = str_starts_with($source, 'AI tutor');
        if ($isTutor && str_starts_with($answer, 'I am sorry,')) {
            $payload['source'] = 'Karma AI';
            unset($payload['tutor']);
        } elseif ($isTutor && preg_match('~^(?:NO_MATCH\b|I (?:am sorry|cannot|can.t|do not know|don.t know|am unable|am not sure|do not have access|don.t have access)|I.m (?:sorry|unable|not sure)|Sorry\b|Could you (?:please )?(?:clarify|rephrase)|Please (?:clarify|rephrase))~iu', $answer)) {
            $answer = "I am sorry, I couldn't find a reliable answer. Could you add the subject or tell me which part you need help with?";
            $payload['source'] = 'Karma AI';
            unset($payload['tutor']);
        } elseif ($source === 'ERP' && str_ends_with($answer, 'No classes listed.')) {
            $payload['suggestions'] = $this->related($user, 'timetable '.$question);
            $payload['answer'] = $answer.' If you expected a class, ask the office to check your batch and timetable.';

            return $payload;
        } elseif ($source === 'ERP' && preg_match('/\bNo (?:attendance recorded|fee record|published (?:report|results)|classes listed|upcoming exams|approved homework|active notices|chapter scores|assigned batches|unique match)\b/i', $answer)) {
            $answer = 'I am sorry, I couldn’t find a matching record. '.$answer;
        } elseif (! str_starts_with($answer, 'I am sorry,')) {
            return $payload;
        }
        $payload['answer'] = $answer;
        $payload['suggestions'] = $this->related($user, $question);

        return $payload;
    }

    public function related(User $user, string $question): array
    {
        $topic = $this->topic($question);
        $choices = [];
        if ($user->can('my_portal_access')) {
            $choices = match ($topic) {
                'fees' => ['What is my fee balance?', 'Compare my fees for the last 3 months', 'What are the latest notices?'],
                'attendance' => ['What is my attendance this month?', 'Show last month’s attendance', 'How can I reach 85% attendance?'],
                'schedule' => ['Show my timetable today', 'Show my timetable tomorrow', 'What are the latest notices?'],
                'exam' => ['When is my next exam?', 'Show my report card', 'Which are my weak chapters?'],
                'work' => ['What is my homework?', 'Show my timetable tomorrow', 'When is my next exam?'],
                'academy' => ['What are the latest notices?', 'Show my timetable', 'What is my fee balance?'],
                default => [],
            };
        } elseif ($user->is_admin) {
            $options = match ($topic) {
                'fees' => ['fee_installment_access' => 'Pending fees', 'fee_payment_access' => 'Fee collection this month', 'refund_access' => 'Total refunds'],
                'attendance', 'schedule' => ['student_attendance_access' => 'Today attendance', 'batch_access' => 'Total batches'],
                'academy' => ['student_access' => 'Admissions count this month', 'enquiry_access' => 'New enquiries today', 'batch_access' => 'Total batches'],
                default => [],
            };
            foreach ($options as $permission => $prompt) {
                if ($user->can($permission)) {
                    $choices[] = $prompt;
                }
            }
        } elseif ($user->roles->contains('title', 'Teacher') && in_array($topic, ['schedule', 'attendance', 'academy', 'work'], true)) {
            if ($user->can('timetable_access')) {
                $choices = ['Show my timetable today', 'Show my timetable tomorrow'];
            }
            if ($user->canAny(['dashboard_access', 'timetable_access', 'batch_access'])) {
                $choices[] = 'My batches';
            }
        }

        if (! $topic || in_array($topic, ['exam', 'work'], true)) {
            $subject = $this->studyTopic($question);
            if ($subject) {
                $choices = ["Explain $subject in simple terms", "Give a worked example of $subject", "Create 3 MCQs on $subject"];
            }
        }
        if (preg_match('/scholarship|scholership|छात्रवृत्ति/iu', $question)) {
            array_unshift($choices, 'How do I prepare for a merit-based entrance test?');
        }
        if (preg_match('/admis|admiss|registration|enroll?ment|प्रवेश|एडमिशन/iu', $question)) {
            array_unshift($choices, 'What documents should I prepare before applying for a course?', 'How should I prepare for an entrance exam?');
        } elseif (preg_match('/hostel|accommodation|transport|bus\b/iu', $question)) {
            array_unshift($choices, 'What should I check before choosing student accommodation?', 'How can I balance commuting and studying?');
        }
        if (! $topic && ! $choices && $user->can('my_portal_access')) {
            $choices = ['Show my timetable today', 'What is my attendance this month?', 'When is my next exam?'];
        }
        $extra = match ($topic) {
            'fees' => ['What should I include in a financial aid application?', 'Help me plan my study budget'],
            'attendance', 'schedule' => ['How can I catch up on missed lessons?', 'Help me plan a weekly study routine'],
            'academy' => ['What documents should I prepare before applying for a course?', 'How should I choose a course?'],
            default => ['Help me make a study plan', 'How can I revise a difficult chapter?', 'Give me tips for solving MCQs'],
        };
        $guide = $topic ? $this->guideMatches($question, $topic) : [];
        $result = [];
        foreach (array_unique(array_merge($guide, $choices, $extra)) as $choice) {
            if (mb_strtolower(trim($choice, " ?.!")) !== mb_strtolower(trim($question, " ?.!"))) {
                $result[] = $choice;
            }
        }

        return array_slice($result, 0, 3);
    }

    // Only suggest short English lookup phrases from shared guide entries, never their answers.
    private function guideMatches(string $question, string $topic): array
    {
        $path = storage_path('app/karma-guide.txt');
        if (! is_readable($path)) {
            return [];
        }
        $words = preg_split('/[^\pL\pM]+/u', mb_strtolower($question));
        $matches = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
            if (! str_contains($line, '=>')) {
                continue;
            }
            [$aliases, $answer] = explode('=>', $line, 2);
            if (trim($answer) === '') {
                continue;
            }
            foreach (explode('|', $aliases) as $key) {
                $key = trim($key);
                if (! preg_match('/^[a-z][a-z -]{3,60}$/i', $key) || $this->topic($key) !== $topic) {
                    continue;
                }
                if (preg_match('/\b(neet|jee|cuet|iit|cbse|icse|upsc|ssc)\b/i', $key, $course)
                    && ! in_array(strtolower($course[1]), $words, true)) {
                    continue;
                }
                $terms = explode(' ', strtolower($key));
                $common = array_intersect($terms, $words);
                if (! $common) {
                    continue;
                }
                $label = preg_replace_callback('/\b(neet|jee|cuet|iit|cbse|icse|upsc|ssc)\b/i', fn ($m) => strtoupper($m[1]), ucfirst($key));
                $matches[$label.'?'] = count($common);
                break;
            }
        }
        arsort($matches);

        return array_slice(array_keys($matches), 0, 2);
    }

    private function studyTopic(string $question): ?string
    {
        foreach (['गुरुत्वाकर्षण' => 'gravity', 'प्रकाश संश्लेषण' => 'photosynthesis', 'गणित' => 'mathematics',
            'भौतिकी' => 'physics', 'रसायन' => 'chemistry', 'जीव विज्ञान' => 'biology', 'नीट' => 'NEET', 'जेईई' => 'JEE'] as $term => $subject) {
            if (str_contains($question, $term)) {
                return $subject;
            }
        }
        if (preg_match('/\b(NEET|JEE|physics|chemistry|biology|maths?|mathematics|algebra|calculus|photosynthesis|gravity|fractions?|polynomials?|trigonometry|electricity|accountancy|history|geography|economics|english|probability|quadratic equations?)\b/i', $question, $m)) {
            return $m[1];
        }
        if ($this->topic($question)) {
            return null;
        }
        if (preg_match('/^(?:explain|what is|define|teach me|help me understand) ([a-z][a-z -]{2,45})[?.!]*$/i', trim($question), $m)
            && ! preg_match('/\b(?:my|our|your|his|her|name|password|otp|phone|address|email|id|account)\b/i', $m[1])) {
            return trim($m[1]);
        }

        if (preg_match('/^([a-z][a-z -]{2,38}) (?:samjhao|kya hai|ka matlab|ke baare mein)[?.!]*$/i', $question, $m)
            && ! preg_match('/\b(?:mera|meri|my|otp|password|account|naam|id)\b/i', $m[1])) {
            return trim($m[1]);
        }

        return null;
    }
}
