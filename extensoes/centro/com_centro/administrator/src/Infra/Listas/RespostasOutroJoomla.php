<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Listas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

final class RespostasOutroJoomla implements RespostasOutro
{
    private const RESPOSTAS = '#__centro_respostas_outro';
    private const SUGESTOES = '#__centro_sugestoes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function guardar(OrigemDaSugestao $origem, array $respostas, DateTimeImmutable $quando): void
    {
        $agora = $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->banco->transactionStart();
        try {
            foreach ($respostas as $resposta) {
                foreach ($resposta->itens as $ordem => $texto) {
                    $this->gravarItem($origem, $resposta, $texto, $ordem, $agora);
                }
            }
            $this->banco->transactionCommit();
        } catch (\Throwable $erro) {
            $this->banco->transactionRollback();
            throw $erro;
        }
    }

    public function doPedido(OrigemDaSugestao $origem): array
    {
        $formulario = $origem->formulario;
        $pedido = $origem->pedidoId;
        $consulta = $this->banco->getQuery(true)
            ->select(['campo', 'lista', 'texto'])
            ->from($this->banco->quoteName(self::RESPOSTAS))
            ->where('formulario = :formulario')
            ->where('pedido_id = :pedido')
            ->order(['id'])
            ->bind(':formulario', $formulario)
            ->bind(':pedido', $pedido, ParameterType::INTEGER);
        $itens = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $itens[(string) $linha->campo]['lista'] = (string) $linha->lista;
            $itens[(string) $linha->campo]['textos'][] = (string) $linha->texto;
        }
        $respostas = [];
        foreach ($itens as $campo => $item) {
            $respostas[$campo] = RespostaOutro::deItens(Lista::from($item['lista']), $campo, $item['textos']);
        }

        return $respostas;
    }

    private function gravarItem(
        OrigemDaSugestao $origem,
        RespostaOutro $resposta,
        string $texto,
        int $ordem,
        string $agora
    ): void {
        $linha = (object) [
            'formulario' => $origem->formulario,
            'pedido_id' => $origem->pedidoId,
            'campo' => $resposta->campo,
            'lista' => $resposta->lista->value,
            'texto' => $texto,
            'ordem' => $ordem,
        ];
        $this->banco->insertObject(self::RESPOSTAS, $linha);
        $sugestao = (object) [
            'lista' => $resposta->lista->value,
            'texto' => $texto,
            'formulario' => $origem->formulario,
            'pedido_id' => $origem->pedidoId,
            'recebida_em' => $agora,
        ];
        $this->banco->insertObject(self::SUGESTOES, $sugestao);
    }
}
