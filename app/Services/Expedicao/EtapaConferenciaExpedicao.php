<?php

namespace App\Services\Expedicao;

use App\Models\ConferenciaExpedicao;
use App\Models\Demanda;
use Illuminate\Support\Collection;

class EtapaConferenciaExpedicao
{
    public function registrar(ConferenciaExpedicao $conferencia): void
    {
        $demanda = Demanda::query()->where('tipo', 'EXPEDICAO')
            ->lockForUpdate()->find($conferencia->referencia['demanda_id'] ?? null);
        abort_unless($demanda && self::normalizarFo($demanda->fo) === $conferencia->dt,
            409, 'A demanda de origem desta conferência não está mais disponível.');

        abort_if($conferencia->wasRecentlyCreated &&
            $demanda->conferencia_finalizada_em?->gte(Demanda::DATA_OPERACIONAL_MINIMA),
            409, 'A conferência desta demanda já foi encerrada no WMS.');

        if (! $demanda->conferencia_iniciada_em?->gte(Demanda::DATA_OPERACIONAL_MINIMA)) {
            $demanda->conferencia_iniciada_em = $conferencia->created_at;
        }

        if ($conferencia->status === ConferenciaExpedicao::FINALIZADA &&
            ! $demanda->conferencia_finalizada_em?->gte(Demanda::DATA_OPERACIONAL_MINIMA)) {
            $demanda->conferencia_finalizada_em = $conferencia->finalizada_em;
        }

        if ($demanda->isDirty()) {
            $demanda->save();
        }
    }

    public static function statusPorFo(iterable $fos, int $unidade): Collection
    {
        $dts = collect($fos)->map(self::normalizarFo(...))->filter(fn ($dt) => $dt !== null)->unique()->values();
        if ($unidade <= 0 || $dts->isEmpty()) {
            return collect();
        }

        $rows = ConferenciaExpedicao::query()->where('unidade_id', $unidade)
            ->whereIn('dt', $dts)->pluck('status', 'dt');

        return collect($fos)->mapWithKeys(fn ($fo) => [(string) $fo => $rows->get(self::normalizarFo($fo))]);
    }

    private static function normalizarFo(?string $fo): ?string
    {
        return preg_match('/^\d{1,9}$/D', $fo ?? '') ? (string) (int) $fo : null;
    }
}
