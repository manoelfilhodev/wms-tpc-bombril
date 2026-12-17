<?php

namespace Tests\Unit\Expedicao;

use App\Services\Expedicao\ReferenciaConferenciaExpedicao;
use PHPUnit\Framework\TestCase;

class ReferenciaConferenciaExpedicaoTest extends TestCase
{
    private const REFERENCIA = [
        'skus' => ['101', '102'],
        'ean_para_sku' => ['0000000000101' => '101', '0000000000102' => '102'],
        'skus_sem_ean' => [],
        'skus_com_ean_ambiguo' => [],
    ];

    public function test_total_igual_com_item_trocado_registra_falta_e_excesso(): void
    {
        $resultado = (new ReferenciaConferenciaExpedicao)->comparar(self::REFERENCIA, [
            ['ean' => '0000000000101'],
            ['ean' => '0000000000199'],
        ]);

        self::assertSame(1, $resultado['skus_corretos']);
        self::assertSame(['102'], $resultado['skus_faltantes']);
        self::assertSame(['0000000000199'], $resultado['eans_nao_previstos']);
    }

    public function test_ean_em_dois_paletes_conta_um_sku(): void
    {
        $resultado = (new ReferenciaConferenciaExpedicao)->comparar(self::REFERENCIA, [
            ['ean' => '0000000000101', 'palete' => 1],
            ['ean' => '0000000000101', 'palete' => 2],
            ['ean' => '0000000000102', 'palete' => 2],
        ]);

        self::assertSame(2, $resultado['skus_corretos']);
        self::assertSame([], $resultado['skus_faltantes']);
        self::assertSame([], $resultado['eans_nao_previstos']);
    }
}
