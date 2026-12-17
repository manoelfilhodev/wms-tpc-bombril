@extends('layouts.app')

@section('title', 'Divergências de conferência')

@section('content')
<style>
    .conferencia-page { color: #f8fafc; }
    .conferencia-panel {
        background: rgba(12, 16, 24, .94);
        border: 1px solid rgba(255, 255, 255, .10);
        border-radius: 8px;
        box-shadow: 0 18px 45px rgba(0, 0, 0, .24);
    }
    .conferencia-table {
        --bs-table-bg: transparent;
        --bs-table-color: #f8fafc;
        --bs-table-border-color: rgba(255, 255, 255, .10);
        color: #f8fafc;
    }
    .conferencia-table th {
        color: #cbd5e1;
        text-transform: uppercase;
        font-size: .78rem;
        white-space: nowrap;
    }
    .conferencia-muted { color: #a8b3c7; }
    .conferencia-dt { font-size: 1.125rem; font-weight: 800; white-space: nowrap; }
    .conferencia-status { font-size: .84rem; }
</style>

<div class="container-fluid conferencia-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper me-3">
                <i class="mdi mdi-clipboard-check-outline display-6" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="mb-1 fw-bold text-dark">Divergências de conferência</h3>
                <p class="text-muted mb-0 small">Acompanhe as DTs e decida as divergências de expedição.</p>
            </div>
        </div>
    </div>
    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif
    <div class="conferencia-panel p-2">
      <div class="table-responsive">
        <table class="table conferencia-table align-middle mb-0">
            <thead>
                <tr><th>DT</th><th>Crachá</th><th>SKUs conferidos</th><th>Situação</th><th>Ações</th></tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="conferencia-dt">{{ $row->dt }}</td>
                        <td>{{ $row->cracha }}</td>
                        <td>
                            {{ $row->comparacao['skus_corretos'] }} de {{ $row->skus_esperados }} corretos
                            @if ($row->status !== 'em_conferencia')
                                @if ($row->comparacao['skus_faltantes'])
                                    <div class="conferencia-muted small">SKUs faltantes: {{ implode(', ', $row->comparacao['skus_faltantes']) }}</div>
                                @endif
                                @if ($row->comparacao['eans_nao_previstos'])
                                    <div class="conferencia-muted small">EANs fora da DT: {{ implode(', ', $row->comparacao['eans_nao_previstos']) }}</div>
                                @endif
                                @if ($row->comparacao['skus_sem_ean'])
                                    <div class="conferencia-muted small">SKUs sem vínculo EAN: {{ implode(', ', $row->comparacao['skus_sem_ean']) }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            @php
                                [$label, $color] = match ($row->status) {
                                    'aguardando_lider' => ['Aguardando decisão', 'bg-warning text-dark'],
                                    'devolvida' => ['Devolvida', 'bg-secondary'],
                                    'finalizada' => ['Finalizada', 'bg-success'],
                                    default => ['Em conferência', 'bg-info text-dark'],
                                };
                            @endphp
                            <span class="badge rounded-pill conferencia-status {{ $color }}">{{ $label }}</span>
                            @if ($row->decisoes)
                                <details class="mt-2 small conferencia-muted">
                                    <summary>Histórico de decisões</summary>
                                    <ul class="mb-0">
                                        @foreach ($row->decisoes as $decision)
                                            <li>{{ $decision['nome'] }} · {{ $decision['decisao'] }} · {{ \Illuminate\Support\Carbon::parse($decision['horario'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </td>
                        <td>
                            @if ($row->status === 'aguardando_lider')
                                <form method="POST" action="{{ route('expedicao.conferencias.decidir', $row) }}" class="d-flex gap-2 flex-wrap">
                                    @csrf
                                    <input type="hidden" name="revisao" value="{{ $row->revisao }}">
                                    <button class="btn btn-sm btn-success" name="decisao" value="autorizar">Autorizar e finalizar</button>
                                    <button class="btn btn-sm btn-outline-light" name="decisao" value="devolver">Devolver</button>
                                </form>
                            @elseif ($row->status === 'finalizada')
                                <a class="btn btn-sm btn-outline-light" href="{{ route('expedicao.conferencias.pdf', $row) }}">Baixar PDF</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center conferencia-muted py-4">Nenhuma conferência sincronizada para esta unidade.</td></tr>
                @endforelse
            </tbody>
        </table>
      </div>
    </div>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
@endsection
