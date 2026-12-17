<?php

namespace App\Services\Expedicao;

use App\Models\Demanda;
use Illuminate\Support\Facades\DB;

class ReferenciaConferenciaExpedicao
{
    public function buscar(string $dt, int $unidade): array
    {
        $variantes = array_map(fn (int $size) => str_pad($dt, $size, '0', STR_PAD_LEFT), range(strlen($dt), 6));
        $demandas = Demanda::query()->whereIn('fo', $variantes)->where('tipo', 'EXPEDICAO')->limit(2)->get();
        abort_if($demandas->isEmpty(), 404, 'DT sem demanda de expedição importada.');
        abort_unless($demandas->count() === 1, 409, 'Há mais de uma demanda para esta DT.');
        $demanda = $demandas->first();
        $skus = $demanda->itens()->where('bloqueado', false)->pluck('sku_normalizado')->filter()->uniqueStrict()->values();
        abort_if($skus->isEmpty(), 422, 'A DT importada não possui SKUs para conferência.');

        $wanted = array_fill_keys($skus->all(), true);
        $eanBySku = [];
        $catalog = DB::table('_tb_materiais')->where('unidade_id', $unidade)
            ->select(['id', 'sku', 'ean'])->orderBy('id')->lazyById();
        foreach ($catalog as $material) {
            $sku = ltrim(preg_replace('/\D+/', '', $material->sku), '0') ?: '0';
            if (preg_match('/^(?:\d{8}|\d{12,14})$/D', $material->ean)) {
                $eanBySku[$material->ean][$sku] = true;
            }
        }

        $mapping = [];
        $mappedSkus = [];
        $ambiguousSkus = [];
        foreach ($eanBySku as $ean => $candidates) {
            $expected = array_intersect_key($candidates, $wanted);
            if (count($candidates) === 1 && $expected) {
                $sku = (string) array_key_first($candidates);
                $mapping[$ean] = $sku;
                $mappedSkus[$sku] = true;
            } elseif ($expected) {
                $ambiguousSkus += $expected;
            }
        }

        return [
            'demanda_id' => $demanda->getKey(),
            'skus' => $skus->map(fn ($sku) => (string) $sku)->all(),
            'ean_para_sku' => $mapping,
            'skus_sem_ean' => array_map('strval', array_keys(array_diff_key($wanted, $mappedSkus))),
            'skus_com_ean_ambiguo' => array_map('strval', array_keys($ambiguousSkus)),
        ];
    }

    public function comparar(array $referencia, iterable $itens): array
    {
        $encontrados = [];
        $extras = [];
        foreach ($itens as $item) {
            $ean = $item['ean'];
            $sku = $referencia['ean_para_sku'][$ean] ?? null;
            if ($sku === null) {
                $extras[$ean] = true;
            } else {
                $encontrados[$sku] = true;
            }
        }

        return [
            'skus_corretos' => count($encontrados),
            'skus_faltantes' => array_values(array_diff($referencia['skus'], array_keys($encontrados))),
            'eans_nao_previstos' => array_map('strval', array_keys($extras)),
            'skus_sem_ean' => $referencia['skus_sem_ean'],
            'skus_com_ean_ambiguo' => $referencia['skus_com_ean_ambiguo'],
        ];
    }
}
