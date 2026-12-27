<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Fiche de présence — {{ $schoolClass->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 0;
            padding: 18px;
        }
        .header {
            border-bottom: 2px solid #1e293b;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header table {
            width: 100%;
            border-collapse: collapse;
        }
        .header h1 {
            font-size: 18px;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .subtitle {
            font-size: 10px;
            color: #475569;
            margin-top: 3px;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .meta-grid td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 10px;
        }
        .meta-label {
            font-weight: bold;
            color: #334155;
            background: #f8fafc;
            width: 18%;
        }
        .roster {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .roster th, .roster td {
            border: 1px solid #94a3b8;
            padding: 6px 7px;
            text-align: left;
            font-size: 10px;
        }
        .roster th {
            background: #e2e8f0;
            font-weight: bold;
            text-align: center;
        }
        .center {
            text-align: center !important;
        }
        .box {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1.2px solid #334155;
        }
        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .summary td {
            border: 1px solid #94a3b8;
            padding: 7px 10px;
            font-size: 10px;
            text-align: center;
            width: 25%;
        }
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        .signatures td {
            width: 50%;
            vertical-align: top;
            padding: 8px 12px;
            height: 80px;
            border: 1px solid #cbd5e1;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <h1>Fiche de Présence</h1>
                    <div class="subtitle">
                        À remplir par le professeur puis à saisir dans le système par l’administration
                    </div>
                </td>
                <td style="text-align:right; font-size:10px; color:#475569;">
                    Année : <strong>{{ $schoolClass->academicYear?->name ?? '—' }}</strong><br>
                    Imprimée le : {{ now()->format('d/m/Y') }}
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-grid">
        <tr>
            <td class="meta-label">Filière / Programme</td>
            <td>{{ $schoolClass->program?->name ?? '—' }}</td>
            <td class="meta-label">Groupe / Classe</td>
            <td><strong>{{ $schoolClass->name }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Module</td>
            <td>{{ $moduleName ?: '............................................' }}</td>
            <td class="meta-label">Professeur</td>
            <td>{{ $professorName ?: '............................................' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Date de séance</td>
            <td>{{ $sessionDate ?: '____ / ____ / ________' }}</td>
            <td class="meta-label">Horaire &amp; Salle</td>
            <td>
                {{ $timeSlot ?: '____:____ – ____:____' }}
                @if ($room)
                    — Salle {{ $room }}
                @else
                    — Salle : ________
                @endif
            </td>
        </tr>
    </table>

    <table class="roster">
        <thead>
            <tr>
                <th style="width:5%;">#</th>
                <th style="width:14%;">Code</th>
                <th style="width:14%;">CIN</th>
                <th style="width:31%;">Nom et Prénom</th>
                <th style="width:8%;">Présent</th>
                <th style="width:8%;">Absent</th>
                <th style="width:8%;">Retard</th>
                <th style="width:12%;">Observations</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($enrollments as $index => $enrollment)
                @php $student = $enrollment->student; @endphp
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $student?->student_code }}</td>
                    <td>{{ $student?->user?->cin ?? '—' }}</td>
                    <td><strong>{{ $student?->user?->name }}</strong></td>
                    <td class="center"><span class="box"></span></td>
                    <td class="center"><span class="box"></span></td>
                    <td class="center"><span class="box"></span></td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center" style="padding:18px; color:#64748b;">
                        Aucun étudiant actif inscrit dans cette classe.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td><strong>Total inscrits :</strong> {{ $enrollments->count() }}</td>
            <td><strong>Présents :</strong> ______</td>
            <td><strong>Absents :</strong> ______</td>
            <td><strong>Retards :</strong> ______</td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <strong>Signature du Professeur :</strong>
            </td>
            <td>
                <strong>Cachet &amp; Visa de l’Administration :</strong>
            </td>
        </tr>
    </table>
</body>
</html>
