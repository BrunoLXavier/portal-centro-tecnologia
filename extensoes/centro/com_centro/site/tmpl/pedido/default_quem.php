<?php

/** Bloco "Solicitante" de visita e evento (RN-22, RN-24, RN-55, RN-56). */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\BlocoSolicitante;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$campos = ['demandante', 'unidade_id', 'unidade_nome', 'cargo_id', 'cargo_id_outro', 'email', 'telefone'];
$cargos = array_map(
    static fn ($cargo): array
        => ['valor' => (string) $cargo->id, 'texto' => $cargo->nome, 'definicao' => $cargo->complemento],
    $this->cargos
);
echo (new BlocoSolicitante(
    array_combine($campos, array_map([$tela, 'valor'], $campos)),
    $this->erros,
    'demandante'
))->html($this->unidades, $cargos, $this->getDocument()->getWebAssetManager(), $this->desenho->comum('solicitante'));
