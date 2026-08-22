<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border: 1px solid #333; padding: 4px 8px; text-align: left; }
        th { background-color: #eee; }
    </style>
</head>
<body>
    <h3>Laporan {{ ucfirst($type) }}</h3>
    <table>
        @if($type === 'attendance')
            <tr>
                <th>NIP</th><th>Nama</th><th>Hadir</th><th>Telat</th><th>Absen</th>
                <th>Cuti</th><th>Sakit</th><th>WFH</th><th>Menit Telat</th><th>Menit Lembur</th><th>Menit Kerja</th>
            </tr>
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        @else
            @foreach($rows as $summary)
                @foreach($summary as $label => $value)
                    <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
                @endforeach
            @endforeach
        @endif
    </table>
</body>
</html>