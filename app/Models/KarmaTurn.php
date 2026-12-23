<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KarmaTurn extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['question' => 'encrypted', 'reply' => 'encrypted', 'correction' => 'encrypted', 'flagged' => 'boolean'];

    public function scopeMine($query)
    {
        return $query->where('user_id', auth()->id());
    }

    public function summary(): array
    {
        return [
            'id' => $this->id, 'thread' => $this->thread, 'question' => $this->question,
            'answer' => $this->reply ?? 'Request this report again to check current permissions and data.',
            'source' => $this->source, 'flagged' => $this->flagged, 'correction' => $this->correction,
            'date' => $this->created_at->format('d M, H:i'),
        ];
    }
}
