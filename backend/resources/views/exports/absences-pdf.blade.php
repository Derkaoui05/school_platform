<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport des absences</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 0;
            padding: 16px;
        }
        h1 {
            font-size: 18px;
            margin: 0 0 4px 0;
        }
        .meta {
            color: #475569;
            font-size: 10px;
            margin-bottom: 16px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 10px;
        }
        .badge-yes {
            color: #15803d;
            font-weight: bold;
        }
        .badge-no {
            color: #b91c1c;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h1>Rapport des absences</h1>
    <p class="meta">Généré le {{ now()->format('d/m/Y à H:i') }} — {{ $records->count() }} enregistrement(s)</p>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Code</th>
                <th>Étudiant</th>
                <th>Classe</th>
                <th>Matière</th>
                <th>Professeur</th>
                <th>Statut</th>
                <th>Durée (h)</th>
                <th>Justifié</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                @php
                    $session = $record->courseSession;
                    $assignment = $session?->teachingAssignment;
                @endphp
                <tr>
                    <td>{{ $session?->session_date?->toDateString() }}</td>
                    <td>{{ $record->student?->student_code }}</td>
                    <td>{{ $record->student?->user?->name }}</td>
                    <td>{{ $assignment?->schoolClass?->name }}</td>
                    <td>{{ $assignment?->subject?->name }}</td>
                    <td>{{ $assignment?->professor?->user?->name }}</td>
                    <td>
                        {{ $record->status->label() }}
                        @if ($record->late_minutes)
                            ({{ $record->late_minutes }} min)
                        @endif
                    </td>
                    <td>{{ $session ? round($session->duration_minutes / 60, 2) : 0 }}</td>
                    <td class="{{ $record->is_justified ? 'badge-yes' : 'badge-no' }}">
                        {{ $record->is_justified ? 'Oui' : 'Non' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align:center;color:#64748b;padding:16px;">
                        Aucune absence ou retard sur la période sélectionnée.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
