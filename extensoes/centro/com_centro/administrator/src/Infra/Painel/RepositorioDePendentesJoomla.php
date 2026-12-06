<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Painel;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\Pendencia;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\RepositorioDePendentes;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Conta nas tabelas de cada pedido o estado que espera a administração; as datas de criação ficam em UTC. */
final class RepositorioDePendentesJoomla implements RepositorioDePendentes
{
    /** @var array<string, array{string, string, string, string}> tabela, coluna do estado, estado e data de criação */
    private const CONSULTAS = [
        'visitas' => ['#__centro_visitas', 'estado', 'solicitada', 'criada_em'],
        'manutencoes' => ['#__centro_manutencoes', 'estado', 'recebido', 'criado_em'],
        'acessos' => ['#__centro_acessos', 'estado', 'recebido', 'criado_em'],
        'administrativos' => ['#__centro_administrativos', 'estado', 'recebido', 'criado_em'],
        'noticiasenviadas' => ['#__centro_noticias_enviadas', 'estado', 'recebida', 'criada_em'],
        'sugestoes' => ['#__centro_sugestoes', 'situacao', 'pendente', 'recebida_em'],
    ];

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function pendencia(string $tipo): Pendencia
    {
        [$tabela, $colunaDoEstado, $estado, $criacao] = self::CONSULTAS[$tipo];
        $consulta = $this->banco->getQuery(true)
            ->select(['COUNT(*) AS quantidade', 'MIN(' . $this->banco->quoteName($criacao) . ') AS mais_antigo'])
            ->from($this->banco->quoteName($tabela))
            ->where($this->banco->quoteName($colunaDoEstado) . ' = :estado')
            ->bind(':estado', $estado, ParameterType::STRING);
        $linha = $this->banco->setQuery($consulta)->loadObject();
        $maisAntigo = $linha?->mais_antigo;

        return new Pendencia(
            (int) ($linha->quantidade ?? 0),
            \is_string($maisAntigo) ? new DateTimeImmutable($maisAntigo, new DateTimeZone('UTC')) : null
        );
    }

    public function visitasSolicitadas(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'inicio_em', 'fim_em', 'sala_id', 'estado'])
            ->from($this->banco->quoteName('#__centro_visitas'))
            ->where('estado = ' . $this->banco->quote('solicitada'));

        $linhas = $this->banco->setQuery($consulta)->loadObjectList();

        return array_map(RepositorioDeVisitasJoomla::paraVisita(...), $linhas);
    }

    public function manutencoesUrgentes(): int
    {
        $consulta = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->banco->quoteName('#__centro_manutencoes'))
            ->where(['estado = ' . $this->banco->quote('recebido'), 'prioridade = ' . $this->banco->quote('urgente')]);

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }
}
