<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Laporan' }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        h1 { text-align: center; font-size: 18px; margin-bottom: 5px; }
        .date { text-align: center; color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        th { background-color: #f5f5f5; font-weight: bold; }
        .summary { margin: 10px 0; }
        .summary-item { display: inline-block; margin-right: 20px; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p class="date">{{ $date }}</p>

    @if(isset($summary))
    <div class="summary">
        @foreach($summary as $key => $value)
            <div class="summary-item"><strong>{{ ucfirst($key) }}:</strong> {{ $value }}</div>
        @endforeach
    </div>
    @endif

    @if(isset($properties) && count($properties) > 0)
    <table>
        <thead>
            <tr>
                <th>Properti</th>
                <th>Total Kamar</th>
                <th>Terisi</th>
                <th>Tersedia</th>
                <th>Rate</th>
            </tr>
        </thead>
        <tbody>
            @foreach($properties as $p)
            @php $rate = $p->rooms_count > 0 ? round(($p->occupied_count / $p->rooms_count) * 100, 1) : 0; @endphp
            <tr>
                <td>{{ $p->name }}</td>
                <td>{{ $p->rooms_count }}</td>
                <td>{{ $p->occupied_count }}</td>
                <td>{{ $p->rooms_count - $p->occupied_count }}</td>
                <td>{{ $rate }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(isset($financialRows))
    <table>
        <thead>
            <tr>
                <th>Periode</th>
                <th>Pemasukan</th>
                <th>Pengeluaran</th>
                <th>Bersih</th>
            </tr>
        </thead>
        <tbody>
            @foreach($financialRows as $row)
            <tr>
                <td>{{ $row[0] }}</td>
                <td>Rp {{ number_format($row[1], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($row[2], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($row[3], 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</body>
</html>
