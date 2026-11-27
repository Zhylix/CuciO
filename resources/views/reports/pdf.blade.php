<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $dataset['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .meta { font-size: 10px; color: #475569; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{{ __('app.app_name') }} — {{ $dataset['title'] }}</h1>
    <div class="meta">{{ __('reports.period') }}: {{ $startDate }} {{ __('reports.to') }} {{ $endDate }} | {{ __('reports.generated_at') }}: {{ $generatedAt }}</div>

    <table>
        <thead>
            <tr>
                @foreach($dataset['headers'] as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($dataset['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($dataset['headers']) }}">{{ __('reports.no_data') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
