<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Conferência Expedição</title>
    <style>
        body { font: 12px "DejaVu Sans", sans-serif; color: #252525; }
        h1 { border-bottom: 3px solid #ed1c24; padding-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px; border: 1px solid #bbb; text-align: left; }
        thead { background: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Intralog · Conferência Expedição</h1>
    <p>DT {{ $row->dt }} · Crachá {{ $row->cracha }}</p>
    <p>{{ $row->skus_conferidos }} de {{ $row->skus_esperados }} SKUs conferidos · {{ $row->finalizada_em->format('d/m/Y H:i') }}</p>
    @if ($row->comparacao['skus_faltantes'] || $row->comparacao['eans_nao_previstos'])
        @php($decision = last($row->decisoes))
        <p>Divergência autorizada por {{ $decision['nome'] }} (usuário {{ $decision['usuario_id'] }}).</p>
        @if ($row->comparacao['skus_faltantes'])
            <p>SKUs faltantes: {{ implode(', ', $row->comparacao['skus_faltantes']) }}</p>
        @endif
        @if ($row->comparacao['eans_nao_previstos'])
            <p>EANs fora da DT: {{ implode(', ', $row->comparacao['eans_nao_previstos']) }}</p>
        @endif
    @endif
    <table>
        <thead><tr><th>Palete</th><th>EAN</th><th>Quantidade</th><th>Fabricação (DDMMAA)</th></tr></thead>
        <tbody>
            @foreach (collect($row->itens)->sortBy('palete') as $item)
                <tr><td>{{ $item['palete'] }}</td><td>{{ $item['ean'] }}</td><td>{{ $item['quantidade'] }}</td><td>{{ $item['fabricacao'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p>Total de caixas {{ collect($row->itens)->sum('quantidade') }}</p>
</body>
</html>
