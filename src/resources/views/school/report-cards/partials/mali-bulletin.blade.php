@php
    $academy = $schoolSettings['academy_name'] ?? null;
    $poBox = $schoolSettings['school_po_box'] ?? null;
    $directorName = $schoolSettings['school_director_name'] ?? null;
    $footerNote = $schoolSettings['report_footer_note'] ?? null;
    $slogan = $schoolSettings['school_slogan'] ?? null;
    $showRank = ($schoolSettings['report_show_rank'] ?? '1') === '1';
    $showClassAvg = ($schoolSettings['report_show_class_average'] ?? '1') === '1';
    $usesCoef = (bool) ($classReport['uses_coefficients'] ?? true);
    $fmt = static fn ($val): string => $val !== null ? number_format((float) $val, 2, ',', ' ') : '—';
    $fmtCoef = static fn ($val): string => rtrim(rtrim(number_format((float) $val, 2, ',', ' '), '0'), ',');
    $highestAvg = $classReport['class_summary']['highest_average'] ?? null;
    $rankedCount = $classReport['class_summary']['ranked_count'] ?? 0;
    $studentCount = $classReport['class_summary']['student_count'] ?? 0;
    $classAvg = $classReport['class_summary']['class_average'] ?? null;
@endphp

<div class="mali-bulletin">
    <div class="mb-top-header">
        <div class="mb-top-left">
            <div><strong>MINISTÈRE DE L'ÉDUCATION NATIONALE</strong></div>
            <div class="mb-stars">***********</div>
            @if($academy)
                <div><strong>ACADÉMIE D'ENSEIGNEMENT DE {{ mb_strtoupper($academy) }}</strong></div>
            @else
                <div class="mb-muted"><strong>ACADÉMIE D'ENSEIGNEMENT</strong></div>
            @endif
        </div>
        <div class="mb-top-right">
            <div><strong>RÉPUBLIQUE DU MALI</strong></div>
            <div>UN PEUPLE - UN BUT - UNE FOI</div>
            @if($slogan)
                <div style="font-style:italic;margin-top:4px;font-size:10px;">« {{ $slogan }} »</div>
            @endif
        </div>
    </div>

    <div class="mb-school-row">
        <div class="mb-school-left">
            <div class="mb-school-name">{{ mb_strtoupper($school->name) }}</div>
            @if($school->address || $school->city)
                <div class="mb-small">{{ trim(($school->address ?? '') . ($school->address && $school->city ? ', ' : '') . ($school->city ?? '')) }}</div>
            @endif
        </div>
        <div class="mb-school-right">
            @if($school->phone)
                <div>Tél : {{ $school->phone }}</div>
            @endif
            @if($poBox)
                <div>{{ str_starts_with(strtoupper(trim($poBox)), 'BP') ? $poBox : 'BP : ' . $poBox }}</div>
            @endif
        </div>
    </div>

    <div class="mb-student-title">
        <span class="mb-underline">Bulletin de l'élève</span>
        <span class="mb-student-name">{{ $report['student']->first_name }} {{ $report['student']->last_name }}</span>
        @if($report['student']->student_number)
            <span class="mb-matricule">(Matricule : {{ $report['student']->student_number }})</span>
        @endif
    </div>

    <div class="mb-meta-row">
        <div>
            <strong>Classe :</strong> {{ $classReport['class']->name }}
            <span class="mb-cycle-tag">{{ $classReport['cycle_label'] }}</span>
        </div>
        <div>
            <strong>{{ $term->name }}</strong>
            @if($term->academicYear?->name)
                &nbsp;{{ $term->academicYear->name }}
            @endif
        </div>
    </div>

    <table class="mb-table">
        @if($usesCoef)
            <thead>
                <tr>
                    <th style="width:28%;text-align:left;">MATIÈRES</th>
                    <th style="width:11%;">MOY.CL</th>
                    <th style="width:12%;">N.COMPO</th>
                    <th style="width:12%;">M.G.</th>
                    <th style="width:9%;">COEF.</th>
                    <th style="width:13%;">MOY COEF</th>
                    <th style="width:15%;">APPR.</th>
                </tr>
                <tr class="mb-formula-row">
                    <th></th>
                    <th>m</th>
                    <th>n</th>
                    <th>(m+2n)/3</th>
                    <th>K</th>
                    <th>M.G. × K</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['subjects'] as $subject)
                    <tr>
                        <td style="text-align:left;"><strong>{{ $subject['subject_name'] }}</strong></td>
                        <td>{{ $fmt($subject['class_average_m'] ?? null) }}</td>
                        <td>{{ $fmt($subject['exam_score_n'] ?? null) }}</td>
                        <td><strong>{{ $fmt($subject['average']) }}</strong></td>
                        <td>{{ $fmtCoef($subject['coefficient']) }}</td>
                        <td>{{ $fmt($subject['points']) }}</td>
                        <td class="mb-appr">{{ $subject['appreciation'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:18px;color:#666;">Aucune matière ou note enregistrée pour cette période.</td>
                    </tr>
                @endforelse
                @if($report['remark']?->conduct)
                    <tr>
                        <td style="text-align:left;"><strong>Conduite</strong></td>
                        <td colspan="5" style="text-align:left;">{{ $report['remark']->conduct }}</td>
                        <td class="mb-appr">Conduite</td>
                    </tr>
                @endif
                <tr class="mb-total-row">
                    <td style="text-align:left;"><strong>Total</strong></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td><strong>{{ $fmtCoef($report['total_coefficients']) }}</strong></td>
                    <td><strong>{{ $fmt($report['total_points']) }}</strong></td>
                    <td></td>
                </tr>
            </tbody>
        @else
            <thead>
                <tr>
                    <th style="width:36%;text-align:left;">MATIÈRES</th>
                    <th style="width:15%;">MOY.CL</th>
                    <th style="width:15%;">N.COMPO</th>
                    <th style="width:15%;">MOYENNE</th>
                    <th style="width:19%;">APPR.</th>
                </tr>
                <tr class="mb-formula-row">
                    <th></th>
                    <th>m</th>
                    <th>n</th>
                    <th>sur 20</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['subjects'] as $subject)
                    <tr>
                        <td style="text-align:left;"><strong>{{ $subject['subject_name'] }}</strong></td>
                        <td>{{ $fmt($subject['class_average_m'] ?? null) }}</td>
                        <td>{{ $fmt($subject['exam_score_n'] ?? null) }}</td>
                        <td><strong>{{ $fmt($subject['average']) }}</strong></td>
                        <td class="mb-appr">{{ $subject['appreciation'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;padding:18px;color:#666;">Aucune matière ou note enregistrée pour cette période.</td>
                    </tr>
                @endforelse
                <tr class="mb-total-row">
                    <td style="text-align:left;"><strong>Total ({{ $report['graded_subjects_count'] ?? 0 }} matières)</strong></td>
                    <td></td>
                    <td></td>
                    <td><strong>{{ $fmt($report['total_points']) }}</strong></td>
                    <td></td>
                </tr>
            </tbody>
        @endif
    </table>

    <div class="mb-summary-row">
        <div>
            <span class="mb-underline"><strong>Moyenne :</strong></span>
            <strong class="mb-avg-val">{{ $fmt($report['general_average']) }} / 20</strong>
            @if($showRank)
                <span class="mb-sep">|</span>
                <strong>Rang :</strong> {{ $report['rank_label'] ?? '—' }}@if($rankedCount) / {{ $rankedCount }}@endif
            @endif
            <span class="mb-sep">|</span>
            <strong>Mention :</strong> {{ $report['mention'] ?? 'Non évalué' }}
        </div>
        <div class="mb-first-avg">
            <strong>Moyenne du 1er :</strong> {{ $fmt($highestAvg) }}
            @if($showClassAvg && $classAvg !== null)
                <br><span class="mb-small">Moy. classe : {{ $fmt($classAvg) }} · Effectif : {{ $studentCount }}</span>
            @endif
        </div>
    </div>

    <div class="mb-notes-row">
        <div>
            <strong>Absences :</strong> {{ $report['attendance']['absent'] }}
            · <strong>Justifiées :</strong> {{ $report['attendance']['excused'] }}
            · <strong>Retards :</strong> {{ $report['attendance']['late'] }}
        </div>
        @if($report['remark']?->general_appreciation || $report['remark']?->decision)
            <div style="margin-top:6px;">
                @if($report['remark']?->general_appreciation)
                    <strong>Appréciation générale :</strong> {{ $report['remark']->general_appreciation }}
                @endif
                @if($report['remark']?->decision)
                    <br><strong>Décision du conseil :</strong> {{ $report['remark']->decision }}
                @endif
            </div>
        @endif
    </div>

    <div class="mb-signatures">
        <div class="mb-sign-box">
            <strong>Le Directeur</strong>
            @if($directorName)
                <div class="mb-sign-name">{{ $directorName }}</div>
            @endif
            <div class="mb-sign-line">Signature et cachet</div>
        </div>
        <div class="mb-sign-box">
            <strong>Le Parent / Tuteur légal</strong>
            <div class="mb-sign-line">Signature</div>
        </div>
    </div>

    @if($footerNote)
        <div class="mb-footer-note">{{ $footerNote }}</div>
    @endif
</div>
