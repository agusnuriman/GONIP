<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Hasil Tryout GONIP</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #1e293b;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 4px;
        }

        .muted {
            color: #64748b;
            font-size: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }

        th {
            background: #f1f5f9;
        }

        td.num {
            text-align: right;
        }

        .pass {
            color: #047857;
            font-weight: bold;
        }

        .fail {
            color: #b91c1c;
            font-weight: bold;
        }

        .footer {
            margin-top: 24px;
            text-align: center;
            color: #94a3b8;
            font-size: 10px;
        }
    </style>
</head>

<body>
    <h1>Hasil Tryout SKD — {{ $grade->examGroup?->name ?? 'GONIP' }}</h1>
    <p class="muted">
        Nomor: {{ $grade->id }} ·
        Tanggal: {{ optional($grade->submitted_at)->format('d/m/Y H:i') ?? '—' }} ·
        {{ $grade->user?->name ?? 'Peserta' }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Komponen</th>
                <th>Skor</th>
                <th>Ambang</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ([['TWK', $grade->twk_raw, $pg?->twk_min], ['TIU', $grade->tiu_raw, $pg?->tiu_min], ['TKP', $grade->tkp_raw, $pg?->tkp_min], ['Kumulatif', $grade->total_raw, $pg?->total_min]] as [$name, $score, $min])
                <tr>
                    <td>{{ $name }}</td>
                    <td class="num">{{ $score ?? 0 }}</td>
                    <td class="num">{{ $min ?? '—' }}</td>
                    <td>
                        @if ($pg === null)
                            <span class="muted">—</span>
                        @elseif ($min === null || $score >= $min)
                            <span class="pass">Lolos</span>
                        @else
                            <span class="fail">Gugur</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top: 16px;">
        Verdict:
        <strong>
            {{ ['pass' => 'LOLOS', 'fail' => 'TIDAK LOLOS'][$grade->verdict] ?? 'BELUM ADA AMBANG RESMI' }}
        </strong>
    </p>

    <div class="footer">Dokumen dihasilkan otomatis oleh GONIP — bukan dokumen resmi BKN.</div>
</body>

</html>
