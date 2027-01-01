<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulletins - {{ $class->name }} - {{ $term->name }}</title>
    <style>
        body { font-family: 'Times New Roman', Georgia, serif; font-size: 13px; color: #111; margin: 0; padding: 18px; background: #fff; }
        .print-actions { text-align: center; margin-bottom: 16px; font-family: 'DM Sans', Arial, sans-serif; }
        .print-actions button { padding: 9px 18px; background: #111827; color: #fff; border: 0; border-radius: 6px; cursor: pointer; font-weight: 700; }
        .bulletin-page { page-break-after: always; margin-bottom: 24px; }
        .bulletin-page:last-child { page-break-after: auto; }
        .mali-bulletin { max-width: 780px; margin: 0 auto; border: 1px solid #222; padding: 28px 30px; background: #fff; }
        .mb-top-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; font-size: 12px; line-height: 1.5; margin-bottom: 18px; }
        .mb-top-left { text-align: left; }
        .mb-top-right { text-align: right; }
        .mb-stars { letter-spacing: 2px; margin: 2px 0; }
        .mb-muted { color: #555; }
        .mb-school-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 20px; font-size: 13px; }
        .mb-school-name { font-weight: 700; font-size: 14px; }
        .mb-school-right { text-align: right; line-height: 1.6; }
        .mb-small { font-size: 11px; color: #444; }
        .mb-student-title { font-size: 15px; margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 12px; align-items: baseline; }
        .mb-student-name { font-weight: 700; font-size: 16px; }
        .mb-matricule { font-size: 11px; color: #555; }
        .mb-underline { text-decoration: underline; }
        .mb-meta-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 10px; font-size: 13px; }
        .mb-cycle-tag { display: inline-block; margin-left: 8px; font-size: 10px; color: #444; border: 1px solid #888; padding: 1px 6px; border-radius: 3px; font-family: Arial, sans-serif; }
        .mb-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 12.5px; }
        .mb-table th, .mb-table td { border: 1px solid #222; padding: 6px 8px; text-align: center; }
        .mb-table thead th { font-weight: 700; background: #fff; }
        .mb-formula-row th { font-weight: 600; font-size: 11.5px; padding: 4px 6px; }
        .mb-appr { font-size: 12px; }
        .mb-total-row td { font-weight: 700; padding: 7px 8px; }
        .mb-summary-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 18px; margin-top: 12px; font-size: 13.5px; }
        .mb-avg-val { font-size: 15px; }
        .mb-sep { margin: 0 8px; color: #777; }
        .mb-first-avg { text-align: right; line-height: 1.5; }
        .mb-notes-row { margin-top: 16px; padding-top: 10px; border-top: 1px dashed #aaa; font-size: 12px; line-height: 1.6; }
        .mb-signatures { display: flex; justify-content: space-between; gap: 40px; margin-top: 36px; font-size: 12.5px; text-align: center; }
        .mb-sign-box { flex: 1; }
        .mb-sign-name { font-size: 11.5px; margin-top: 4px; color: #333; }
        .mb-sign-line { border-top: 1px solid #333; margin-top: 44px; padding-top: 6px; font-size: 11px; color: #444; }
        .mb-footer-note { margin-top: 18px; text-align: center; font-size: 10.5px; color: #555; font-style: italic; }
        @media print {
            body { padding: 0; }
            .print-actions { display: none; }
            .mali-bulletin { border: none; padding: 14px 18px; max-width: none; }
            .bulletin-page { margin-bottom: 0; }
        }
    </style>
</head>
<body>
    <div class="print-actions">
        <button type="button" onclick="window.print()">Imprimer tous les bulletins ({{ $class->name }})</button>
    </div>

    @forelse($classReport['reports']->sortBy(fn ($item) => $item['rank'] ?? 999999) as $report)
        <div class="bulletin-page">
            @include('school.report-cards.partials.mali-bulletin', [
                'school' => $school,
                'term' => $term,
                'classReport' => $classReport,
                'report' => $report,
                'schoolSettings' => $schoolSettings ?? [],
            ])
        </div>
    @empty
        <div style="text-align:center;padding:40px;color:#666;">
            Aucun bulletin disponible pour cette classe et cette période.
        </div>
    @endforelse
</body>
</html>
