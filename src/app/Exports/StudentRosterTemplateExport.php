<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentRosterTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'matricule',
            'prenom',
            'nom',
            'sexe',
            'date_naissance',
            'lieu_naissance',
            'nationalite',
            'email',
            'telephone',
            'adresse',
            'nom_parent',
            'lien_parente',
            'telephone_parent',
            'email_parent',
            'adresse_parent',
        ];
    }

    public function array(): array
    {
        return [];
    }
}
