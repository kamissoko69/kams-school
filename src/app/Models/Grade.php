<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $fillable = [
        'school_id',
        'assessment_id',
        'student_id',
        'score',
        'is_absent',
        'appreciation',
        'graded_by',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'is_absent' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /**
     * Retourne la note ramenée sur 20 pour uniformiser les calculs de moyennes.
     */
    public function scoreOutOfTwenty(): ?float
    {
        if ($this->is_absent || $this->score === null) {
            return null;
        }

        $max = (float) ($this->assessment?->max_score ?? 20);
        if ($max <= 0) {
            return null;
        }

        return ((float) $this->score / $max) * 20;
    }
}
