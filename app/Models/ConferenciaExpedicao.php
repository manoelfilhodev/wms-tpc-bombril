<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConferenciaExpedicao extends Model
{
    public const EM_CONFERENCIA = 'em_conferencia';
    public const AGUARDANDO_LIDER = 'aguardando_lider';
    public const DEVOLVIDA = 'devolvida';
    public const FINALIZADA = 'finalizada';

    protected $table = 'conferencias_expedicao';

    protected $fillable = [
        'unidade_id', 'usuario_id', 'dt', 'client_uuid', 'revisao', 'cracha',
        'skus_esperados', 'skus_conferidos', 'status', 'itens', 'referencia', 'comparacao', 'decisoes', 'finalizada_em',
    ];

    protected $casts = [
        'itens' => 'array',
        'referencia' => 'array',
        'comparacao' => 'array',
        'skus_esperados' => 'integer',
        'skus_conferidos' => 'integer',
        'decisoes' => 'array',
        'finalizada_em' => 'datetime',
    ];
}
