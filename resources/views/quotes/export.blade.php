{{-- Vista Blade per l'export HTML/stampa del preventivo StackPC con righe e totali. --}}
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preventivo #{{ $quote->id }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; color: #1a1a1a; max-width: 900px; }
        h1 { font-size: 1.5rem; margin-bottom: 0.25rem; }
        .meta { color: #555; margin-bottom: 1.5rem; font-size: 0.95rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { border: 1px solid #ddd; padding: 0.6rem 0.75rem; text-align: left; }
        th { background: #f5f5f5; }
        .totals { margin-top: 1.5rem; font-size: 1.1rem; }
        .totals strong { display: inline-block; min-width: 140px; }
        @media print { body { margin: 1rem; } }
    </style>
</head>
<body>
    <h1>Preventivo PC Builder</h1>
    <p class="meta">
        Preventivo #{{ $quote->id }} · Build #{{ $build->id }} · {{ $snapshot['build']['name'] ?? $build->name }}<br>
        Generato il {{ $quote->created_at?->format('d/m/Y H:i') }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Categoria</th>
                <th>Componente</th>
                <th>SKU</th>
                <th>Qtà</th>
                <th>Prezzo unit.</th>
                <th>Totale riga</th>
                <th>Brand</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($snapshot['items'] ?? [] as $row)
                <tr>
                    <td>{{ $row['category_slug'] ?? '—' }}</td>
                    <td>{{ $row['name'] ?? '—' }}</td>
                    <td>{{ $row['sku'] ?? '—' }}</td>
                    <td>{{ $row['quantity'] ?? '—' }}</td>
                    <td>€ {{ $row['unit_price'] ?? '0' }}</td>
                    <td>€ {{ $row['line_price'] ?? '0' }}</td>
                    <td>{{ $row['brand'] ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <p><strong>Prezzo totale:</strong> € {{ $snapshot['build']['total_price'] ?? $quote->price }}</p>
        <p><strong>Consumo stimato:</strong> {{ $snapshot['build']['total_watt'] ?? '—' }} W</p>
    </div>
</body>
</html>
