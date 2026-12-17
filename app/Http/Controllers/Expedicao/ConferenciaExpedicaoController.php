<?php

namespace App\Http\Controllers\Expedicao;

use App\Http\Controllers\Controller;
use App\Models\ConferenciaExpedicao;
use App\Services\Expedicao\EtapaConferenciaExpedicao;
use App\Services\Expedicao\ReferenciaConferenciaExpedicao;
use App\Services\SystemLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConferenciaExpedicaoController extends Controller
{
    public function index(Request $request)
    {
        $statuses = [
            ConferenciaExpedicao::EM_CONFERENCIA => 'Em conferência',
            ConferenciaExpedicao::AGUARDANDO_LIDER => 'Aguardando decisão',
            ConferenciaExpedicao::DEVOLVIDA => 'Devolvida',
            ConferenciaExpedicao::FINALIZADA => 'Finalizada',
        ];
        $filters = $request->validate([
            'dt' => ['nullable', 'string', 'regex:/^\d{1,9}$/D'],
            'situacao' => ['nullable', 'string', 'in:'.implode(',', array_keys($statuses))],
        ]);

        $dt = $filters['dt'] ?? '';
        $status = $filters['situacao'] ?? '';
        $scope = ConferenciaExpedicao::query()->where('unidade_id', $this->unidade($request));
        $totals = (clone $scope)->select('status')->selectRaw('COUNT(*) AS total')
            ->groupBy('status')->pluck('total', 'status');

        $rows = $scope
            ->when($dt !== '', fn ($query) => $query->where('dt', (string) (int) $dt))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'aguardando_lider' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('expedicao.conferencias.index', compact('rows', 'statuses', 'totals', 'dt', 'status'));
    }

    public function referencia(Request $request, string $dt, ReferenciaConferenciaExpedicao $referencia): JsonResponse
    {
        $data = $referencia->buscar((string) (int) $dt, $this->unidade($request));

        return response()->json(['data' => [
            'dt' => $dt,
            'skus_esperados' => count($data['skus']),
            'skus_sem_ean' => $data['skus_sem_ean'],
        ]]);
    }

    public function sync(Request $request, ReferenciaConferenciaExpedicao $referencia, EtapaConferenciaExpedicao $etapa): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'revisao' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'dt' => ['required', 'string', 'regex:/^\d{1,9}$/D'],
            'cracha' => ['required', 'string', 'regex:/^\d{1,6}$/D'],
            'enviar' => ['required', 'boolean'],
            'itens' => ['present', 'array', 'max:5000'],
            'itens.*' => ['required', 'array:palete,ean,quantidade,fabricacao'],
            'itens.*.palete' => ['required', 'integer', 'between:1,999999'],
            'itens.*.ean' => ['required', 'string', 'regex:/^(?:\d{8}|\d{12,14})$/D'],
            'itens.*.quantidade' => ['required', 'integer', 'between:1,999999999'],
            'itens.*.fabricacao' => ['bail', 'required', 'string', 'regex:/^\d{6}$/D', function (string $attribute, string $value, Closure $fail): void {
                if (! checkdate((int) substr($value, 2, 2), (int) substr($value, 0, 2), 2000 + (int) substr($value, 4, 2))) {
                    $fail('Informe uma data de fabricação válida.');
                }
            }],
        ]);

        $items = collect($data['itens']);
        foreach ($items->groupBy('palete') as $pallet) {
            abort_if($pallet->pluck('ean')->uniqueStrict()->count() > 15, 422, 'O palete excede 15 SKUs distintos.');
        }
        abort_if($data['enviar'] && $items->isEmpty(), 422, 'Registre ao menos um item antes de concluir.');
        $unit = $this->unidade($request);
        $user = $request->user()->getKey();
        $dt = (string) (int) $data['dt'];

        try {
            $row = DB::transaction(function () use ($request, $data, $items, $unit, $user, $dt, $referencia, $etapa) {
                $row = ConferenciaExpedicao::query()->where('unidade_id', $unit)->where('dt', $dt)->lockForUpdate()->first();
                $before = $row ? $row->only(['status', 'revisao', 'skus_conferidos']) : null;
                if ($row) {
                    abort_unless((string) $row->usuario_id === (string) $user &&
                        $row->client_uuid === $data['client_uuid'], 409, 'A DT já está vinculada a outra conferência.');
                    if ((int) $data['revisao'] <= (int) $row->revisao) {
                        return $row;
                    }
                    abort_unless(in_array($row->status, [ConferenciaExpedicao::EM_CONFERENCIA, ConferenciaExpedicao::DEVOLVIDA], true), 409, 'A DT já foi enviada ou finalizada.');
                    abort_unless($row->cracha === $data['cracha'], 409, 'Os dados de abertura da DT são diferentes.');
                } else {
                    $expected = $referencia->buscar($dt, $unit);
                    $row = new ConferenciaExpedicao([
                        'unidade_id' => $unit, 'usuario_id' => $user, 'dt' => $dt,
                        'client_uuid' => $data['client_uuid'], 'cracha' => $data['cracha'],
                        'skus_esperados' => count($expected['skus']), 'referencia' => $expected, 'decisoes' => [],
                    ]);
                }

                $comparison = $referencia->comparar($row->referencia, $items);
                $count = $comparison['skus_corretos'] + count($comparison['eans_nao_previstos']);
                $correct = ! $comparison['skus_faltantes'] && ! $comparison['eans_nao_previstos'];
                $status = ConferenciaExpedicao::EM_CONFERENCIA;
                if ($data['enviar']) {
                    $status = $correct
                        ? ConferenciaExpedicao::FINALIZADA : ConferenciaExpedicao::AGUARDANDO_LIDER;
                }

                $row->fill([
                    'itens' => $items->values()->all(), 'revisao' => $data['revisao'],
                    'skus_conferidos' => $count, 'status' => $status, 'comparacao' => $comparison,
                    'finalizada_em' => $status === ConferenciaExpedicao::FINALIZADA ? now() : null,
                ])->save();
                $etapa->registrar($row);

                [$action, $description] = match ($status) {
                    ConferenciaExpedicao::FINALIZADA => ['conferencia_finalizada', 'Conferência finalizada sem divergência'],
                    ConferenciaExpedicao::AGUARDANDO_LIDER => ['divergencia_enviada', 'Divergência enviada para decisão do líder'],
                    default => $before
                        ? ['conferencia_sincronizada', 'Conferência sincronizada pelo app']
                        : ['conferencia_iniciada', 'Conferência iniciada pelo app'],
                };
                $this->auditar($request, $row, $action, $description, $before);

                return $row;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $row = ConferenciaExpedicao::query()->where('unidade_id', $unit)->where('dt', $dt)->first();
            abort_unless($row && (string) $row->usuario_id === (string) $user &&
                $row->client_uuid === $data['client_uuid'] && (int) $row->revisao >= (int) $data['revisao'],
                409, 'A DT ou o identificador já foi reservado. Sincronize novamente se for a mesma coleta.');
        }

        $pdfRoute = $request->is('api/*') ? 'api.v1.conferencias-expedicao.pdf' : 'expedicao.conferencias.pdf';

        return response()->json(['data' => [
            'status' => $row->status,
            'comparacao' => $row->comparacao,
            'skus_esperados' => $row->skus_esperados,
            'revisao' => $row->revisao,
            'finalizada_em' => $row->finalizada_em?->toIso8601String(),
            'decisao' => last($row->decisoes ?: []) ?: null,
            'pdf_url' => $row->finalizada_em ? route($pdfRoute, $row) : null,
        ]]);
    }

    public function decidir(Request $request, int $conferencia, EtapaConferenciaExpedicao $etapa)
    {
        $data = $request->validate([
            'decisao' => ['required', 'in:autorizar,devolver'],
            'revisao' => ['required', 'integer', 'min:1'],
        ]);
        $unit = $this->unidade($request);

        DB::transaction(function () use ($request, $conferencia, $data, $unit, $etapa): void {
            $row = ConferenciaExpedicao::query()->where('unidade_id', $unit)->lockForUpdate()->findOrFail($conferencia);
            abort_unless($row->status === ConferenciaExpedicao::AGUARDANDO_LIDER &&
                (int) $row->revisao === (int) $data['revisao'], 409, 'A solicitação já foi decidida ou atualizada.');
            $before = $row->only(['status', 'revisao', 'skus_conferidos']);
            $approved = $data['decisao'] === 'autorizar';
            $now = now();
            $row->update([
                'status' => $approved ? ConferenciaExpedicao::FINALIZADA : ConferenciaExpedicao::DEVOLVIDA,
                'finalizada_em' => $approved ? $now : null,
                'decisoes' => [...$row->decisoes, [
                    'decisao' => $data['decisao'],
                    'usuario_id' => $request->user()->getKey(),
                    'nome' => $request->user()->nome,
                    'horario' => $now->toIso8601String(),
                    'esperados' => $row->skus_esperados,
                    'conferidos' => $row->skus_conferidos,
                    'comparacao' => $row->comparacao,
                    'revisao' => $row->revisao,
                ]],
            ]);
            $etapa->registrar($row);

            [$action, $description] = $approved
                ? ['divergencia_autorizada', 'Divergência autorizada e conferência finalizada']
                : ['conferencia_devolvida', 'Conferência devolvida para correção'];
            $this->auditar($request, $row, $action, $description, $before);
        }, 3);

        return back()->with('success', 'Decisão registrada.');
    }

    public function pdf(Request $request, int $conferencia)
    {
        $row = ConferenciaExpedicao::query()->where('unidade_id', $this->unidade($request))->findOrFail($conferencia);
        $user = $request->user();
        abort_unless((string) $row->usuario_id === (string) $user->getKey() ||
            $user->hasPermission('expedicao.conferencias.aprovar'), 403);
        abort_unless($row->status === ConferenciaExpedicao::FINALIZADA, 404);

        $pdf = Pdf::loadView('expedicao.conferencias.pdf', compact('row'))->download('Conferencia_DT_'.$row->dt.'.pdf');
        $this->auditar($request, $row, 'pdf_emitido', 'PDF da conferência emitido');

        return $pdf;
    }

    private function auditar(
        Request $request,
        ConferenciaExpedicao $row,
        string $action,
        string $description,
        ?array $before = null,
    ): void {
        $actor = $request->user();
        $log = SystemLogService::record([
            'user_id' => $actor->getAuthIdentifier(),
            'user_name' => $actor->nome,
            'user_email' => $actor->email,
            'module' => 'conferencia_expedicao',
            'action' => $action,
            'description' => "{$description} na DT {$row->dt}.",
            'entity_type' => 'conferencia_expedicao',
            'entity_id' => $row->getKey(),
            'old_values' => $before,
            'new_values' => $row->only(['dt', 'unidade_id', 'cracha', 'revisao', 'status', 'skus_esperados', 'skus_conferidos']) + [
                'demanda_id' => $row->referencia['demanda_id'] ?? null,
                'skus_faltantes' => $row->comparacao['skus_faltantes'] ?? [],
                'eans_fora_da_dt' => $row->comparacao['eans_nao_previstos'] ?? [],
            ],
        ]);

        abort_if($log === null, 503, 'Não foi possível registrar a ação na Auditoria do WMS.');
    }

    private function unidade(Request $request): int
    {
        $unit = (int) $request->user()->unidade_id;
        abort_unless($unit > 0, 403, 'Usuário sem unidade vinculada.');
        return $unit;
    }
}
