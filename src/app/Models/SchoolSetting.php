<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolSetting extends Model
{
    public const GROUPS = [
        'general' => 'Identité de l’établissement',
        'branding' => 'Apparence & couleurs',
        'reports' => 'Bulletins scolaires',
        'regional' => 'Paramètres régionaux',
    ];

    protected $fillable = [
        'school_id',
        'key',
        'label',
        'group',
        'type',
        'value',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Retourne la liste des paramètres par défaut créés pour chaque école.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultsForSchool(School $school): array
    {
        return [
            [
                'key' => 'school_short_name',
                'label' => 'Nom court / sigle',
                'group' => 'general',
                'type' => 'string',
                'value' => mb_substr($school->name, 0, 20),
                'description' => 'Affiché dans les en-têtes compacts et reçus.',
                'sort_order' => 10,
            ],
            [
                'key' => 'school_slogan',
                'label' => 'Devise / slogan',
                'group' => 'general',
                'type' => 'string',
                'value' => null,
                'description' => 'Affiché sur les bulletins scolaires et documents officiels.',
                'sort_order' => 20,
            ],
            [
                'key' => 'school_director_name',
                'label' => 'Nom du directeur',
                'group' => 'general',
                'type' => 'string',
                'value' => null,
                'description' => 'Utilisé dans la zone de signature des bulletins et reçus.',
                'sort_order' => 30,
            ],
            [
                'key' => 'academy_name',
                'label' => 'Académie d’enseignement (AE)',
                'group' => 'general',
                'type' => 'string',
                'value' => null,
                'description' => 'Affiché en en-tête officiel du bulletin (ex. SÉGOU, BAMAKO RIVE GAUCHE).',
                'sort_order' => 32,
            ],
            [
                'key' => 'school_po_box',
                'label' => 'Boîte postale (BP)',
                'group' => 'general',
                'type' => 'string',
                'value' => null,
                'description' => 'Affiché à droite de l’en-tête officiel du bulletin (ex. BP : 140).',
                'sort_order' => 34,
            ],
            [
                'key' => 'secondary_color',
                'label' => 'Couleur secondaire',
                'group' => 'branding',
                'type' => 'color',
                'value' => '#111827',
                'description' => 'Couleur complémentaire des documents et tableaux.',
                'sort_order' => 40,
            ],
            [
                'key' => 'report_show_rank',
                'label' => 'Afficher le rang sur le bulletin',
                'group' => 'reports',
                'type' => 'boolean',
                'value' => '1',
                'description' => 'Masque ou affiche le classement général de l’élève.',
                'sort_order' => 50,
            ],
            [
                'key' => 'report_show_class_average',
                'label' => 'Afficher la moyenne de classe',
                'group' => 'reports',
                'type' => 'boolean',
                'value' => '1',
                'description' => 'Affiche la moyenne de classe en regard de chaque matière.',
                'sort_order' => 60,
            ],
            [
                'key' => 'report_footer_note',
                'label' => 'Mention de bas de bulletin',
                'group' => 'reports',
                'type' => 'text',
                'value' => null,
                'description' => 'Texte affiché en pied de page des bulletins imprimés.',
                'sort_order' => 70,
            ],
            [
                'key' => 'regional_currency',
                'label' => 'Devise par défaut',
                'group' => 'regional',
                'type' => 'string',
                'value' => 'XOF',
                'description' => 'Code ISO de la devise utilisée pour les finances (ex. XOF).',
                'sort_order' => 80,
            ],
            [
                'key' => 'regional_timezone',
                'label' => 'Fuseau horaire',
                'group' => 'regional',
                'type' => 'string',
                'value' => 'Africa/Bamako',
                'description' => 'Fuseau horaire utilisé pour les dates scolaires.',
                'sort_order' => 90,
            ],
        ];
    }

    public function typedValue(): mixed
    {
        return match ($this->type) {
            'boolean' => in_array((string) $this->value, ['1', 'true', 'on'], true),
            'integer' => $this->value !== null ? (int) $this->value : null,
            default => $this->value,
        };
    }
}
