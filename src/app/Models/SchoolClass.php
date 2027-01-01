<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    public const CYCLE_FIRST = 'first_cycle';
    public const CYCLE_SECOND = 'second_cycle';
    public const CYCLE_LYCEE = 'lycee';

    public const CYCLES = [
        self::CYCLE_FIRST => '1er Cycle fondamental (1re–6e)',
        self::CYCLE_SECOND => '2e Cycle fondamental (7e–9e / DEF)',
        self::CYCLE_LYCEE => 'Lycée / Secondaire (10e–12e)',
    ];

    protected $table = 'school_classes';

    protected $fillable = [
        'school_id',
        'name',
        'level',
        'cycle',
        'educational_level_id',
        'academic_year',
        'capacity',
        'status',
    ];

    /**
     * Détermine le cycle scolaire effectif (utilisé pour le calcul des bulletins maliens).
     */
    public function effectiveCycle(): string
    {
        if (is_string($this->cycle) && array_key_exists($this->cycle, self::CYCLES)) {
            return $this->cycle;
        }

        $level = mb_strtolower(trim((string) $this->level));
        $name = mb_strtolower(trim((string) $this->name));
        $haystack = $level . ' ' . $name;

        if (str_contains($level, 'fondamental 1') || str_contains($level, 'préscolaire') || str_contains($level, 'prescolaire') || str_contains($haystack, '1er cycle') || str_contains($haystack, 'premier cycle')) {
            return self::CYCLE_FIRST;
        }

        if (str_contains($level, 'fondamental 2') || str_contains($haystack, '2e cycle') || str_contains($haystack, '2ème cycle') || str_contains($haystack, 'second cycle') || str_contains($haystack, 'def')) {
            return self::CYCLE_SECOND;
        }

        if (str_contains($level, 'lycée') || str_contains($level, 'lycee') || str_contains($level, 'secondaire') || preg_match('/\b(10|11|12)\s*(?:e|è|eme|ème|re)?\b|\b(terminale|tse|tsexp|tss|tll|tseco|tcf|tgc|tal)\b/u', $name)) {
            return self::CYCLE_LYCEE;
        }

        if (preg_match('/\b[7-9]\s*(?:e|è|eme|ème)\b/u', $name)) {
            return self::CYCLE_SECOND;
        }

        if (preg_match('/\b[1-6]\s*(?:er|re|ère|e|è|eme|ème)\b|\b(cp|ce1|ce2|cm1|cm2|ci)\b/u', $name)) {
            return self::CYCLE_FIRST;
        }

        return self::CYCLE_LYCEE;
    }

    public function cycleLabel(): string
    {
        return self::CYCLES[$this->effectiveCycle()] ?? self::CYCLES[self::CYCLE_LYCEE];
    }

    public function usesCoefficients(): bool
    {
        return $this->effectiveCycle() !== self::CYCLE_FIRST;
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function educationalLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'class_id');
    }

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'class_id');
    }

    public function timetableEntries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class, 'class_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'class_id');
    }
}
