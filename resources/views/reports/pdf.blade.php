<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Sekolah {{ $month->format('Y-m') }}</title>
    <style>
        @page { margin: 18mm 14mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        .sub { color: #555; margin: 0; font-size: 10px; }
        .head { border-bottom: 2px solid #1d4ed8; padding-bottom: 6px; margin-bottom: 10px; }
        .kop-logo { height: 42px; width: auto; margin-bottom: 6px; }
        .meta { margin-bottom: 8px; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 3px 4px; text-align: left; }
        th { background: #e5e7eb; font-size: 8.5px; }
        td.num, th.num { text-align: right; }
        tfoot th { background: #f3f4f6; }
        .footer { margin-top: 12px; font-size: 8px; color: #666; }
        .status { margin-top: 14px; }
    </style>
</head>
<body>
    <div class="head">
        @if (! empty($schoolProfile->logo_path) && file_exists(public_path('storage/'.$schoolProfile->logo_path)))
            <img class="kop-logo" src="{{ public_path('storage/'.$schoolProfile->logo_path) }}" alt="">
        @endif
        <h1>Rekap Kehadiran Sekolah</h1>
        <p class="sub">{{ $schoolProfile->school_name ?? 'SMA Negeri 6 Cimahi' }} &middot; {{ $month->translatedFormat('F Y') }}</p>
        @if (! empty($schoolProfile->principal_name))
            <p class="sub">Kepala Sekolah: {{ $schoolProfile->principal_name }}@if (! empty($schoolProfile->principal_nip)) (NIP {{ $schoolProfile->principal_nip }}) @endif</p>
        @endif
    </div>

    <p class="meta">
        Filter:
        rombel {{ $rombelId ? ($visibleRombels->firstWhere('id', $rombelId)?->name ?? '—') : 'semua' }},
        status {{ $status ? $statuses[$status] : 'semua' }},
        siswa aktif {{ $totals['students'] }},
        baris tercatat {{ $totals['total'] }},
        kehadiran {{ $totals['percentage'] }}%.
    </p>

    <table>
        <thead>
            <tr>
                <th>Rombel</th>
                <th>Tahun Ajaran</th>
                <th class="num">Siswa</th>
                @foreach ($statuses as $label)
                    <th class="num">{{ $label }}</th>
                @endforeach
                <th class="num">Tercatat</th>
                <th class="num">Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['rombel']->name }}</td>
                    <td>{{ $row['rombel']->academicYear?->name ?? '—' }}</td>
                    <td class="num">{{ $row['students'] }}</td>
                    @foreach (array_keys($statuses) as $value)
                        <td class="num">{{ $row['counts'][$value] }}</td>
                    @endforeach
                    <td class="num">{{ $row['total'] }}</td>
                    <td class="num">{{ $row['percentage'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 5 + count($statuses) }}">Tidak ada data untuk filter ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2">Total</th>
                <th class="num">{{ $totals['students'] }}</th>
                @foreach (array_keys($statuses) as $value)
                    <th class="num">{{ $totals['counts'][$value] }}</th>
                @endforeach
                <th class="num">{{ $totals['total'] }}</th>
                <th class="num">{{ $totals['percentage'] }}%</th>
            </tr>
        </tfoot>
    </table>

    <p class="footer">
        Dicetak {{ now()->translatedFormat('d F Y H:i') }} &middot; {{ $schoolProfile->app_name ?? 'SIAS6' }} &middot;
        Persentase kehadiran = (Hadir + Terlambat) / baris tercatat.
    </p>
</body>
</html>
