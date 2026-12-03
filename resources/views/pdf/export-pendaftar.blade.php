<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Awal Pendaftar</title>
    <style>
        @page { margin: 28pt; }
        body { font: 9pt DejaVu Sans, sans-serif; color: #152d25; }
        h1 { font-size: 20pt; margin: 0 0 14pt; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1pt solid #c1d1c8; padding: 6pt 4pt; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        th { background: #124632; color: white; }
        tbody tr:nth-child(even) { background: #f0f6f2; }
    </style>
</head>
<body>
<h1>Data Awal Pendaftar · STIT Mambaul Hikmah</h1>
<table>
    <thead>
        <tr>@foreach ($columns as $column)<th>{{ $column }}</th>@endforeach</tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>@foreach ($row as $value)<td>{{ $value ?? '—' }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($columns) }}">Tidak ada data yang cocok.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
