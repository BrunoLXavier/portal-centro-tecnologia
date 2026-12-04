<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Manutencao;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\PedidoDeManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\RepositorioDeManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\Solicitacao;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\EstadoManutencao;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\MudancaDeEstado;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\Prioridade;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Pedidos de manutenção em #__centro_manutencoes; os instantes ficam em UTC, como os do Joomla. */
final class RepositorioDeManutencaoJoomla implements RepositorioDeManutencao
{
    public const TABELA = '#__centro_manutencoes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function gravar(PedidoDeManutencao $pedido, ?int $contaId, DateTimeImmutable $quando): int
    {
        $linha = (object) ($pedido->solicitante->paraColunas() + [
            'tipo' => $pedido->tipo?->value,
            'descricao' => $pedido->descricao,
            'equipamento' => $pedido->equipamento === '' ? null : $pedido->equipamento,
            'prioridade' => $pedido->prioridade?->value,
            'justificativa' => $pedido->justificativa === '' ? null : $pedido->justificativa,
            'estado' => EstadoManutencao::Recebido->value,
            'conta_id' => $contaId,
            'criado_em' => self::utc($quando),
        ]);
        $this->banco->insertObject(self::TABELA, $linha, 'id');

        return (int) $linha->id;
    }

    public function mudarEstado(int $numero, MudancaDeEstado $mudanca, DateTimeImmutable $quando): void
    {
        $linha = (object) [
            'id' => $numero,
            'estado' => $mudanca->estado->value,
            'motivo' => $mudanca->motivo,
            'estado_em' => self::utc($quando),
        ];
        $this->banco->updateObject(self::TABELA, $linha, 'id', true);
    }

    public function daConta(int $contaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'tipo', 'prioridade', 'estado', 'descricao', 'motivo', 'criado_em'])
            ->from($this->banco->quoteName(self::TABELA))
            ->where('conta_id = :conta')
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->order(['criado_em DESC', 'id DESC']);

        return array_map(
            static fn (object $linha): Solicitacao => new Solicitacao(
                (int) $linha->id,
                TipoDeServico::from((string) $linha->tipo),
                Prioridade::from((string) $linha->prioridade),
                EstadoManutencao::from((string) $linha->estado),
                (string) $linha->descricao,
                $linha->motivo === null ? null : (string) $linha->motivo,
                (string) $linha->criado_em,
            ),
            $this->banco->setQuery($consulta)->loadObjectList()
        );
    }

    private static function utc(DateTimeImmutable $quando): string
    {
        return $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
