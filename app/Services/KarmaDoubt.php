<?php

namespace App\Services;

class KarmaDoubt
{
    // Only solve a complete linear equation. Never evaluate code or guess missing symbols.
    public static function solve(string $text): ?string
    {
        $s = mb_strtolower(trim(strtr($text, ['−' => '-', '–' => '-', '×' => '*'])));
        $s = preg_replace('/^(?:solve(?: for x)?|find x|हल करें)\s*:?\s*/u', '', $s);
        if (!preg_match('/^([+-]?)\s*(?:(\d{1,5})\s*\*?\s*)?x(?:\s*([+-])\s*(\d{1,5}))?\s*=\s*([+-]?\d{1,5})[.?]?$/u', $s, $m)) {
            return null;
        }
        $a = ($m[1] === '-' ? -1 : 1) * ($m[2] === '' ? 1 : (int) $m[2]);
        $b = ($m[3] === '-' ? -1 : 1) * (int) $m[4];
        $c = (int) $m[5];
        if (!$a) {
            return $b === $c ? 'Every value of x satisfies this equation.' : 'No solution. The two constants are different.';
        }
        $n = $c - $b;
        $value = $n % $a === 0 ? (string) ($n / $a) : ($a < 0 ? -$n : $n).'/'.abs($a);
        $move = $b < 0 ? 'Add '.abs($b).' to both sides' : 'Subtract '.$b.' from both sides';
        $steps = $b ? [$move.". **{$a}x = {$n}**"] : [];
        $steps[] = "Divide both sides by {$a}. **x = {$value}**";
        $steps[] = "Check by substitution. {$a} × ({$value}) ".($b < 0 ? '− ' : '+ ').abs($b)." = {$c}.";
        $out = ["## Solution"];
        foreach ($steps as $i => $step) {
            $out[] = ($i + 1).'. '.$step;
        }
        return implode("\n", $out);
    }
}
