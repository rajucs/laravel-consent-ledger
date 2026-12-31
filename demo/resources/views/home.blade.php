<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consent Ledger demo</title>
    <x-consent::scripts />
    <style>
        :root { color-scheme: light dark; }
        body { font: 16px/1.5 system-ui, sans-serif; max-width: 52rem; margin: 0 auto; padding: 2rem 1rem 14rem; }
        code { font-family: ui-monospace, monospace; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .4rem .75rem .4rem 0; border-bottom: 1px solid #8884; }
        .scroll { overflow-x: auto; }
        .status { padding: .75rem 1rem; border-left: .35rem solid #15803d; background: #15803d1a; }
        .status.broken { border-color: #dc2626; background: #dc26261a; }
        form { display: inline; }
        button.demo { font: inherit; padding: .5rem 1rem; margin-right: .5rem; cursor: pointer; }
    </style>
</head>
<body>
    <x-consent::banner />
    <x-consent::preferences />

    <h1>Consent Ledger demo</h1>

    <h2>Blocked scripts</h2>
    <p>Each line changes only after you allow its category.</p>
    <ul>
        <li>Analytics: <strong id="analytics">blocked</strong></li>
        <li>Marketing: <strong id="marketing">blocked</strong></li>
    </ul>
    <script type="text/plain" data-consent="analytics">document.getElementById('analytics').textContent = 'running';</script>
    <script type="text/plain" data-consent="marketing">document.getElementById('marketing').textContent = 'running';</script>

    <h2>Ledger</h2>
    <p @class(['status', 'broken' => ! $result->passed()]) role="status">
        @if ($result->passed())
            Chain intact. Rows checked: {{ $result->rows }}.
        @else
            {{ $result->brokenId ? "Broken at row {$result->brokenId}" : 'Broken' }}: {{ $result->reason }}.
        @endif
    </p>

    <div class="scroll">
        <table>
            <thead>
                <tr><th>Row</th><th>Action</th><th>Allowed</th><th>Previous hash</th><th>Hash</th></tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    <tr>
                        <td>{{ $record->id }}</td>
                        <td>{{ $record->action }}</td>
                        <td>{{ implode(', ', array_keys(array_filter($record->categories))) }}</td>
                        <td><code>{{ substr($record->previous_hash, 0, 8) }}</code></td>
                        <td><code>{{ substr($record->hash, 0, 8) }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No records yet. Make a choice in the banner.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p>
        <form method="post" action="/demo/tamper">@csrf<button class="demo">Edit the newest row behind its back</button></form>
        <form method="post" action="/demo/reset">@csrf<button class="demo">Start again</button></form>
    </p>

    <script>
        // Show the new row as soon as a choice is saved.
        document.addEventListener('consent:updated', () => location.reload());
    </script>
</body>
</html>
