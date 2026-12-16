<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class FacultyLogBook extends Model implements HasMedia
{
    use \App\Traits\BelongsToAcademicYear;

    use HasFactory, InteractsWithMedia;

    public $table = 'faculty_log_books';

    protected $dates = [
        'lecture_date',
        'approved_at',
        'unique_key',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'is_salary_eligible' => 'boolean',
    ];

    protected $fillable = [
        'teacher_id',
        'branch_id',
        'batch_id',
        'subject_id',
        'lecture_date',
        'scheduled_start_time',
        'scheduled_end_time',
        'actual_start_time',
        'actual_end_time',
        'topic_taught',
        'remarks',
        'log_status',
        'approval_status',
        'scheduled_minutes',
        'salary_minutes',
        'is_salary_eligible',
        'approved_by',
        'approved_at',
    ];

    protected $appends = [
        'attachments',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('faculty_log_attachments');
    }

    public function getAttachmentsAttribute()
    {
        return $this->getMedia('faculty_log_attachments')->map(function ($file) {
            return [
                'id'   => $file->id,
                'name' => $file->file_name,
                'url'  => $file->getUrl(),
                'mime' => $file->mime_type,
                'size' => $file->size,
            ];
        });
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $log) {
            $log->unique_key = self::makeUniqueKey($log->getAttributes());
        });
    }

    public static function makeUniqueKey(array $data): string
    {
        return implode(':', [
            $data['teacher_id'] ?? 0,
            $data['batch_id'] ?? 0,
            $data['subject_id'] ?? 0,
            $data['lecture_date'] instanceof \DateTimeInterface ? $data['lecture_date']->format('Y-m-d') : ($data['lecture_date'] ?? ''),
            $data['scheduled_start_time'] ?? '',
        ]);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
