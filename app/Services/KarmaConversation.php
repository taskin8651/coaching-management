<?php

namespace App\Services;

class KarmaConversation
{
    public static function prompt(string $question, ?string $previous = null): string
    {
        if ($mapped = KarmaIntents::resolve($question)) {
            return $mapped;
        }
        if ($insight = KarmaAnalytics::detect($question)) {
            return 'Insights '.$insight.' '.$question;
        }
        if ($catalogue = KarmaCatalogue::recognize($question, $previous)) {
            return $catalogue;
        }
        $q = KarmaGuide::normalize($question);
        $q = preg_replace('/^(?:(?:please|pls|plz|can you|could you|mujhe|bhai|sir) )+| (?:please|pls|plz|bata do|bta do|batao|btao)$/u', '', $q);
        // Only correct a single edit to a known report word in a short request.
        if (mb_strlen($q) <= 100 && !preg_match('/\b(explain|quiz|define|generate|solve|essay|mcqs?)\b/u', $q)) {
            $fixed = preg_replace_callback('/\b[a-z]{5,14}\b/', static function ($m) {
                foreach (['attendance','timetable','homework','tomorrow','subject','teacher','installment','schedule','performance','mentor'] as $word) {
                    if ($word[0] === $m[0][0] && levenshtein($word, $m[0]) === 1 && $m[0] !== $word.'s') {
                        return $word;
                    }
                }
                return $m[0];
            }, $q);
            $q = strtr($fixed, ['attandance' => 'attendance', 'attendence' => 'attendance', 'attandence' => 'attendance',
                'tmrw' => 'tomorrow', 'tommorow' => 'tomorrow', 'time table' => 'timetable', 'home work' => 'homework']);
        }
        if (preg_match('/^(?:my |mera |meri |personal |ai )?(?:study |ai )?mentor(?: advice)?$|^(?:what should i (?:revise|study) first|aaj revision kaise karu|padhai kaise karu|आज क्या रिवाइज करूँ|मेरी पढ़ाई की सलाह)$/u', $q)) {
            return 'My study mentor';
        }
        if (!preg_match('/\d|compare|trend|batch|target|reach|improve|class|students?|total|low|%|absent|present|पिछले|तुलना/iu', $question) && mb_strlen($q) <= 55 && preg_match('/^(?:(?:my|meri|aaj|today|ki|ka|show|this|month|last|kal|yesterday|is|mahine|pichle|pichhle|kitni|hai|h|kya|percent|percentage|in|for|the|what|was|how|much|check|attendance|hazri|hajri|हाजिरी|मेरी|आज|की|है|कितनी|उपस्थिति)(?: |$))+$/u', $q)
            && preg_match('/attendance|hazri|hajri|हाजिरी|उपस्थिति/u', $q) && !preg_match('/\bkal\b/', $q)) {
            $period = preg_match('/last|pich/u', $q) ? 'last month' : (preg_match('/aaj|today|आज/u', $q) ? 'today' : (str_contains($q, 'yesterday') ? 'yesterday' : 'this month'));
            return 'My attendance '.$period;
        }
        if (preg_match('/^(?:my |mera |meri |aaj ka |aaj |show my )?(homework|assignment|grihkarya|होमवर्क|गृहकार्य)(?: kya hai| kya h| mila hai| dikhao)?$/u', $q)) {
            return 'My homework';
        }
        if (preg_match('/^(?:my |meri |mera |show |show my )?(timetable|schedule|routine|class timing|class ka time|class kitne baje hai|समय सारणी)$/u', $q)) {
            return 'My timetable today';
        }
        if (preg_match('/^(?:my |mera |meri |mere |show my )?(?:result|marks|report card|score card|नतीजा|रिजल्ट)(?: dikhao| kya hai| kya h)?$/u', $q)) {
            return 'My report card';
        }
        if (preg_match('/^(?:my |meri |mera |mere )?(?:fees?|dues|payment|फीस|फीस का बैलेंस)(?: kitni| baki| baaki| pending| left| remaining| due| hai| h| balance| बकाया| कितनी| है)*$/u', $q)) {
            return 'My fee balance';
        }
        $tomorrow = preg_match('/\b(kal|tomorrow|tmrw)\b|कल/u', $q);
        $day = $tomorrow ? 'tomorrow' : 'today';
        $dateOnly = preg_match('/^(?:(?:and|aur|और) )?(today|aaj|aj|kal|tomorrow|tmrw|आज|कल)(?: ka| ki| ka kya| का)?$/u', $q);
        $schedule = $previous && preg_match('/timetable|schedule|class|क्लास|कक्षा/iu', $previous);
        if ($schedule && preg_match('/^(?:(?:aur|and|what about|उसका|और) )?(?:(?:who is|what is|which|kaun|kon|kya|kis|konsa|kaunsa|the|my|uska|uske|is|in|which room is|what|कौन|किस|क्या) )*(teacher|sir|faculty|room|time|timing|subject|टीचर|शिक्षक|समय|रूम)(?: (?:kaun|kon|kya|hai|h|name|number|no|ka|naam|batao|konsa|me|mein|है|कौन|क्या))*$/u', $q)) {
            $when = str_contains(strtolower($previous), 'next class') ? 'next class' :
                (preg_match('/tomorrow|\bkal\b|कल/iu', $previous) ? 'tomorrow' : 'today');

            return 'My timetable '.$when.' with teacher';
        }
        if ($dateOnly && $schedule) {
            return 'My timetable '.$day;
        }
        if ($dateOnly && $previous && preg_match('/holiday|chh?utti|छुट्टी/iu', $previous)) {
            return 'My holiday '.$day;
        }
        if ($previous && preg_match('/fee|installment/iu', $previous) && preg_match('/^(due date|kab tak|kab dena hai|when is it due|aur kab|कब तक)$/u', $q)) {
            return 'My next installment';
        }
        if ($previous && preg_match('/attend|attand|उपस्थिति/iu', $previous) && preg_match('/^(?:aur |and )?([1-9]\d)(?: percent)?(?: ke liye)?$/u', $q, $match)) {
            return 'How can I reach '.$match[1].'% attendance?';
        }
        if (preg_match('/^(?:my |mere |meri )?(?:study materials?|notes)(?: do| dikhao)?$/u', $q)) {
            return 'My study materials';
        }
        if (preg_match('/^(?:my |mere |meri )?(physics|chemistry|maths?|mathematics|biology|science|english|hindi|social science|computer science|history|geography|economics|accounts)(?: ke| ki)? notes(?: do| dikhao| please)?$/u', $q, $match)) {
            return 'My study materials '.$match[1];
        }
        if (preg_match('/^(?:my |mera |meri |make my |create my )?(?:personalized |personal |weekly )?study (?:plan|timetable)(?: banao| bana do)?$/u', $q)) {
            return 'My weekly study plan';
        }
        if (preg_match('/^(?:my |mere |mera )?(?:weak subjects?|kis subject (?:me|mein) (?:mere )?(?:marks|number) kam (?:hai|hain|h))$/u', $q)) {
            return 'My weak chapters';
        }
        if (preg_match('/\b(?:quiz|mcqs?|explain|generate|define|chapter|test|exam|attendance|homework|notes|syllabus|admission)\b/u', $q)) {
            return $question;
        }
        if (preg_match('/\b(?:my|meri|mera|next|agli|agla|kab|when|due)\b|मेरी|अगली/u', $q) && preg_match('/install?ment|kist|किस्त|fee[s]? (?:due date|kab)|फीस कब/u', $q)) {
            return 'My next installment';
        }
        if (preg_match('/\b(?:holiday|chh?utti|chh?uti|coaching (?:band|closed)|academy closed)\b|छुट्टी|कोचिंग बंद/u', $q)
            && preg_match('/\b(?:aaj|aj|kal|today|tomorrow|tmrw)\b|आज|कल/u', $q)) {
            return 'My holiday '.$day;
        }
        if (preg_match('/\b(?:next|agli|agla) (?:class|period|lecture)\b|अगली क्लास/u', $q)) {
            return 'My timetable next class';
        }
        if (preg_match('/\b(?:today|tomorrow|tmrw|aaj|aj|kal)\b|आज|कल/u', $q)
            && preg_match('/\b(?:class(?:es)?|lecture|period|subjects?|timetable|schedule|time table|padh\w*|padna|teacher)\b|पढ़|पढ|क्लास|कक्षा|विषय/u', $q)) {
            return 'My timetable '.$day.(preg_match('/teacher|sir|faculty/u', $q) ? ' with teacher' : '');
        }
        if (preg_match('/^(?:(?:who teaches|who is my|mere|mera|meri) )?([\pL\pM ]{2,40}?) (?:(?:ka |ke |ki )?(?:teacher|faculty|sir)(?: kaun| kon)?(?: h| hai)?|(?:kon|kaun) padhata hai)$/u', $q, $match)
            && ! preg_match('/^(?:total|all|count|my|the|class|a|school|academy)$/', $match[1])) {
            return 'My subject teacher '.$match[1];
        }
        if (preg_match('/^who teaches (?:me )?([\pL\pM ]{2,40})$/u', $q, $match)) {
            return 'My subject teacher '.$match[1];
        }
        return $question;
    }

    public static function followUps(string $prompt, string $answer): array
    {
        if (preg_match('/access to this report|select a child|unavailable/i', $answer)) {
            return [];
        }
        if (str_contains($answer, 'Base timetable')) {
            $day = preg_match('/tomorrow|kal|कल/iu', $prompt) ? 'today' : 'tomorrow';
            $options = ['Show my timetable '.$day, 'When is my next class?'];
            if (!str_contains($answer, 'No classes listed.') && !str_contains($prompt, 'with teacher')) {
                array_unshift($options, 'Who is the teacher?');
            }
            return array_values(array_filter($options, fn ($item) => !($item === 'When is my next class?' && str_contains($prompt, 'next class'))));
        }
        return match (true) {
            str_contains($answer, 'Pending ₹') => ['When is my next installment?', 'Compare my fees for the last 3 months'],
            str_contains($answer, 'present (including late)') => ['How can I reach 90% attendance?', 'Compare attendance for the last 3 months'],
            str_contains($answer, 'Latest homework') => ['When is my next exam?', 'Show my timetable tomorrow'],
            str_contains($answer, 'Upcoming exams') => ['Show my report card', 'Which are my weak chapters?'],
            str_contains($prompt, 'My study materials') => ['My weekly study plan', 'My homework'],
            $prompt === 'My study mentor' => ['My weekly study plan', 'My weak chapters', 'My performance'],
            str_contains($prompt, 'My weekly study plan') => ['My weak chapters', 'My study materials'],
            str_contains($prompt, 'My holiday') => ['Show my timetable tomorrow', 'Latest notices'],
            default => [],
        };
    }
}
