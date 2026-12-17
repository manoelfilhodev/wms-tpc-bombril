@extends('layouts.app')

@section('title', 'Conferência Expedição')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-3">Conferência Expedição</h1>
    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr><th>DT</th><th>Crachá</th><th>SKUs conferidos</th><th>Situação</th><th>Ações</th></tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row->dt }}</td>
                        <td>{{ $row->cracha }}</td>
                        <td>
                            {{ $row->comparacao['skus_corretos'] }} de {{ $row->skus_esperados }} corretos
                            @if ($row->status !== 'em_conferencia')
                                @if ($row->comparacao['skus_faltantes'])
                                    <div>SKUs faltantes: {{ implode(', ', $row->comparacao['skus_faltantes']) }}</div>
                                @endif
                                @if ($row->comparacao['eans_nao_previstos'])
                                    <div>EANs fora da DT: {{ implode(', ', $row->comparacao['eans_nao_previstos']) }}</div>
                                @endif
                                @if ($row->comparacao['skus_sem_ean'])
                                    <div>SKUs sem vínculo EAN: {{ implode(', ', $row->comparacao['skus_sem_ean']) }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            {{ match($row->status) {
                                'aguardando_lider' => 'Aguardando decisão',
                                'devolvida' => 'Devolvida',
                                'finalizada' => 'Finalizada',
                                default => 'Em conferência',
                            } }}
                            @if ($row->decisoes)
                                <details>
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
                                    <button class="btn btn-primary" name="decisao" value="autorizar">Autorizar e finalizar</button>
                                    <button class="btn btn-outline-secondary" name="decisao" value="devolver">Devolver</button>
                                </form>
                            @elseif ($row->status === 'finalizada')
                                <a class="btn btn-outline-secondary" href="{{ route('expedicao.conferencias.pdf', $row) }}">Baixar PDF</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Nenhuma conferência sincronizada para esta unidade.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
