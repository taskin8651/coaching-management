<?php

namespace App\Services;

class KarmaCurriculum
{
    public static function subjects(): array
    {
        $common = ['Mathematics', 'English', 'Hindi'];
        $tracks = [];
        foreach (range(1, 12) as $grade) {
            $subjects = match (true) {
                $grade <= 5 => ['Environmental Studies', 'Science', 'General Knowledge', 'Computer Studies'],
                $grade <= 10 => ['Science', 'Social Science', 'Physics', 'Chemistry', 'Biology', 'History', 'Geography', 'Civics', 'Economics', 'Sanskrit', 'Computer Science', 'Information Technology'],
                default => ['Physics', 'Chemistry', 'Biology', 'Computer Science', 'Informatics Practices', 'Applied Mathematics', 'Accountancy', 'Business Studies', 'Economics', 'History', 'Geography', 'Political Science', 'Psychology', 'Sociology', 'Physical Education', 'Home Science', 'Sanskrit'],
            };
            $tracks['Class '.$grade] = array_merge($common, $subjects);
        }
        $tracks['NEET UG'] = ['Physics', 'Chemistry', 'Biology', 'Botany', 'Zoology'];
        $tracks['JEE Main'] = $tracks['JEE Advanced'] = ['Physics', 'Chemistry', 'Mathematics'];

        return $tracks;
    }

    public static function guidance(?string $track): string
    {
        if (! $track) {
            return '';
        }
        $style = match ($track) {
            'NEET UG' => 'Use precise NCERT-level concepts and medical entrance practice questions.',
            'JEE Main' => 'Use engineering entrance concepts and short application or numerical problems.',
            'JEE Advanced' => 'Use multi-step engineering entrance reasoning. Keep exactly one correct option.',
            default => 'Use vocabulary and concepts appropriate to this class. Avoid higher-grade prerequisites.',
        };

        return "Target: $track. $style Adjust difficulty within this target.";
    }
}
