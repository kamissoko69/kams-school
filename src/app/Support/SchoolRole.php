<?php

namespace App\Support;

/**
 * Rôles reconnus au sein d'un établissement (table pivot school_user).
 */
final class SchoolRole
{
    public const ADMIN = 'school_admin';
    public const DIRECTOR = 'director';
    public const TEACHER = 'teacher';
    public const ACCOUNTANT = 'accountant';
    public const SUPERVISOR = 'supervisor';
    public const PARENT = 'parent';
    public const STUDENT = 'student';

    /**
     * Rôles autorisés à gérer la structure administrative de l'école.
     */
    public const MANAGEMENT = [
        self::ADMIN,
        self::DIRECTOR,
    ];

    /**
     * Rôles autorisés à consulter le tableau de bord de l'école.
     */
    public const STAFF = [
        self::ADMIN,
        self::DIRECTOR,
        self::TEACHER,
        self::ACCOUNTANT,
        self::SUPERVISOR,
    ];

    /**
     * Rôles autorisés à consulter et saisir les présences élèves.
     */
    public const ATTENDANCE_TAKERS = [
        self::ADMIN,
        self::DIRECTOR,
        self::TEACHER,
        self::SUPERVISOR,
    ];

    /**
     * Rôles autorisés à gérer les présences du personnel.
     */
    public const EMPLOYEE_ATTENDANCE_MANAGERS = [
        self::ADMIN,
        self::DIRECTOR,
        self::SUPERVISOR,
    ];

    /**
     * Rôles autorisés à créer des évaluations et saisir les notes.
     */
    public const GRADE_MANAGERS = [
        self::ADMIN,
        self::DIRECTOR,
        self::TEACHER,
    ];

    /**
     * Rôles autorisés à gérer les finances, frais, factures et paiements.
     */
    public const FINANCE_MANAGERS = [
        self::ADMIN,
        self::DIRECTOR,
        self::ACCOUNTANT,
    ];

    /**
     * Liste complète des rôles valides.
     */
    public const ALL = [
        self::ADMIN,
        self::DIRECTOR,
        self::TEACHER,
        self::ACCOUNTANT,
        self::SUPERVISOR,
        self::PARENT,
        self::STUDENT,
    ];
}
