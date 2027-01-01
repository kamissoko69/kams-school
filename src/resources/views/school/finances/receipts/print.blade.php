<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu #{{ $receipt->receipt_number }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; color: #333; padding: 20px; }
        .receipt { max-width: 300px; margin: 0 auto; border: 1px solid #ccc; padding: 20px; border-radius: 8px; }
        .receipt-header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .receipt-title { font-size: 20px; font-weight: bold; margin: 0; }
        .receipt-subtitle { font-size: 14px; color: #666; margin: 5px 0 0 0; }
        .receipt-body { margin-bottom: 20px; }
        .receipt-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; }
        .receipt-total { display: flex; justify-content: space-between; font-weight: bold; font-size: 16px; border-top: 1px solid #333; padding-top: 10px; margin-top: 10px; }
        .receipt-footer { text-align: center; font-size: 11px; color: #666; border-top: 1px solid #ccc; padding-top: 10px; margin-top: 20px; }
        .method-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; background: #e5e7eb; color: #374151; font-size: 11px; }
        @media print {
            body { padding: 0; }
            .receipt { border: none; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="receipt-header">
            <h1 class="receipt-title">{{ $school->name }}</h1>
            <p class="receipt-subtitle">REÇU DE PAIEMENT SCOLAIRE</p>
        </div>

        <div class="receipt-body">
            <div class="receipt-row">
                <span>Reçu n°:</span>
                <span><strong>{{ $receipt->receipt_number }}</strong></span>
            </div>
            <div class="receipt-row">
                <span>Élève:</span>
                <span>{{ $receipt->payment->student->first_name }} {{ $receipt->payment->student->last_name }}</span>
            </div>
            <div class="receipt-row">
                <span>Matricule:</span>
                <span>{{ $receipt->payment->student->student_number }}</span>
            </div>
            <div class="receipt-row">
                <span>Date:</span>
                <span>{{ \Carbon\Carbon::parse($receipt->payment->payment_date)->format('d/m/Y H:i') }}</span>
            </div>
            <div class="receipt-row">
                <span>Moyen de paiement:</span>
                <span><span class="method-badge">{{ ucfirst(str_replace('_', ' ', $receipt->payment->method)) }}</span></span>
            </div>
            @if($receipt->payment->reference)
            <div class="receipt-row">
                <span>Référence:</span>
                <span>{{ $receipt->payment->reference }}</span>
            </div>
            @endif

            <div class="receipt-total">
                <span>Total payé:</span>
                <span>{{ number_format($receipt->payment->amount, 0, ',', ' ') }} XOF</span>
            </div>
        </div>

        <div class="receipt-footer">
            <p>Reçu émis par {{ optional($receipt->payment->recordedBy)->name ?? 'L\'administrateur' }}</p>
            <p>le {{ \Carbon\Carbon::parse($receipt->issued_at)->format('d/m/Y à H:i') }}</p>
            <p>Ce reçu tient lieu de quittance.</p>
        </div>
    </div>

    <script>
        window.print();
    </script>
</body>
</html>