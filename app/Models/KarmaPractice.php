<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KarmaPractice extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['items', 'user_id', 'student_id'];

    protected $casts = ['items' => 'encrypted:array', 'submitted_at' => 'datetime', 'quantity' => 'integer', 'score' => 'integer'];

    public function paper(): array
    {
        $questions = $this->items;
        if (! $this->submitted_at) {
            foreach ($questions as &$item) {
                unset($item['correct']);
            }
        }

        return $this->toArray() + ['score' => $this->score, 'questions' => $questions];
    }
}
