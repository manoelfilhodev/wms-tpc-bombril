@extends('layouts.app')

@section('title', 'Divergências de conferência')

@section('content')
<style>
    .conferencia-page { color: #f8fafc; }
    .conferencia-icon {
        width: 60px;
        height: 60px;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        color: #fff;
        background: linear-gradient(135deg, #0ea5e9, #2563eb);
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(14, 165, 233, .26);
    }
    .conferencia-page .form-control, .conferencia-page .form-select {
        color: #fff;
        background-color: rgba(255, 255, 255, .06);
        border-color: rgba(255, 255, 255, .16);
    }
    .conferencia-page .form-select option { background: #111827; color: #f8fafc; }
    .conferencia-kpi {
        min-height: 78px;
        padding: .75rem;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, .18);
        background: rgba(15, 23, 42, .72);
    }
    .conferencia-kpi-label { color: #bac8dc; font-size: .85rem; font-weight: 600; }
    .conferencia-kpi-value { color: #fff; font-size: 1.5rem; font-weight: 800; }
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

<div class="conferencia-page container-fluid px-4 py-3">
    <div class="page-title-box">
        <div class="page-title-left">
            <nav aria-label="Navegação estrutural">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Início</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('expedicao.apontamentos-operacionais.index') }}">Expedição</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Divergências de conferência</li>
                </ol>
            </nav>
        </div>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center">
            <div class="conferencia-icon me-3">
                <i class="mdi mdi-clipboard-check-outline display-6" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="mb-1 fw-bold text-dark">Divergências de conferência</h3>
                <p class="text-muted mb-0 small">Análise das diferenças entre os SKUs da DT e os itens conferidos no app.</p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('expedicao.apontamentos-operacionais.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="mdi mdi-truck-fast-outline me-1" aria-hidden="true"></i> Apontar Expedição
            </a>
            <a href="{{ route('expedicao.timeline-dts.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="mdi mdi-timeline-clock-outline me-1" aria-hidden="true"></i> Timeline DTs
            </a>
            @if (session('tipo') === 'admin')
                <a href="{{ route('admin.logs.index', ['module' => 'conferencia_expedicao']) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="mdi mdi-shield-search me-1" aria-hidden="true"></i> Auditoria
                </a>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>
    @endif
    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif
    <div class="conferencia-panel p-3 mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-xl-5">
                <form method="GET" action="{{ route('expedicao.conferencias.index') }}" class="row g-2 align-items-end">
                    <div class="col-md">
                        <label for="filtro-dt" class="form-label conferencia-muted">DT / FO</label>
                        <input id="filtro-dt" name="dt" class="form-control" inputmode="numeric" maxlength="9"
                            value="{{ $dt }}" placeholder="Número da DT">
                    </div>
                    <div class="col-md">
                        <label for="filtro-situacao" class="form-label conferencia-muted">Situação</label>
                        <select id="filtro-situacao" name="situacao" class="form-select">
                            <option value="">Todas</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-auto d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        @if ($dt !== '' || $status !== '')
                            <a href="{{ route('expedicao.conferencias.index') }}" class="btn btn-outline-light">Limpar</a>
                        @endif
                    </div>
                </form>
            </div>
            <div class="col-xl-7">
                <div class="row g-2">
                    @foreach ($statuses as $value => $label)
                        <div class="col-6 col-md-3">
                            <div class="conferencia-kpi">
                                <div class="conferencia-kpi-label">{{ $label }}</div>
                                <div class="conferencia-kpi-value">{{ $totals->get($value, 0) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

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
                    <tr><td colspan="5" class="text-center conferencia-muted py-4">Nenhuma conferência encontrada.</td></tr>
                @endforelse
            </tbody>
        </table>
      </div>
    </div>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
@endsection
