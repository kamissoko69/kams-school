<?php

namespace App\Services;

use App\Models\School;
use App\Models\TimetableEntry;

class TimetableConflictChecker
{
    /**
     * Vérifie les chevauchements horaires pour la classe, l'enseignant et la salle.
     *
     * @return array<int, string>
     */
    public function findConflicts(
        School $school,
        int $classId,
        ?int $employeeId,
        int $dayOfWeek,
        string $startsAt,
        string $endsAt,
        ?string $room,
        ?int $ignoreEntryId = null
    ): array {
        $start = $this->normaliseTime($startsAt);
        $end = $this->normaliseTime($endsAt);
        $conflicts = [];

        $baseOverlapQuery = fn () => $school->timetableEntries()
            ->with(['schoolClass', 'classSubject.subject', 'teacher'])
            ->where('day_of_week', $dayOfWeek)
            ->where('status', 'active')
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->when($ignoreEntryId, fn ($q) => $q->where('id', '!=', $ignoreEntryId));

        $classConflict = $baseOverlapQuery()
            ->where('class_id', $classId)
            ->first();

        if ($classConflict) {
            $subjectName = $classConflict->classSubject?->subject?->name ?? 'une autre matière';
            $conflicts[] = sprintf(
                'Conflit de classe : cette classe a déjà %s (%s) le %s.',
                $subjectName,
                $classConflict->formatted_time_range,
                mb_strtolower($classConflict->day_label)
            );
        }

        if ($employeeId !== null) {
            $teacherConflict = $baseOverlapQuery()
                ->where('employee_id', $employeeId)
                ->first();

            if ($teacherConflict) {
                $teacherName = $teacherConflict->teacher?->full_name ?? 'Cet enseignant';
                $className = $teacherConflict->schoolClass?->name ?? 'une autre classe';
                $conflicts[] = sprintf(
                    'Conflit d’enseignant : %s enseigne déjà en %s (%s) le %s.',
                    $teacherName,
                    $className,
                    $teacherConflict->formatted_time_range,
                    mb_strtolower($teacherConflict->day_label)
                );
            }
        }

        $cleanRoom = trim((string) $room);
        if ($cleanRoom !== '') {
            $roomConflict = $baseOverlapQuery()
                ->whereNotNull('room')
                ->whereRaw('LOWER(TRIM(room)) = ?', [mb_strtolower($cleanRoom)])
                ->first();

            if ($roomConflict) {
                $className = $roomConflict->schoolClass?->name ?? 'une autre classe';
                $conflicts[] = sprintf(
                    'Conflit de salle : la salle « %s » est déjà occupée par %s (%s).',
                    $cleanRoom,
                    $className,
                    $roomConflict->formatted_time_range
                );
            }
        }

        return $conflicts;
    }

    public function normaliseTime(string $time): string
    {
        $trimmed = trim($time);

        return strlen($trimmed) === 5 ? $trimmed . ':00' : $trimmed;
    }
}
