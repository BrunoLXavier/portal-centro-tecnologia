<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\RepositorioDeGerados;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/** PDFs gerados em #__centro_documentos_gerados; valores em JSON, instantes em UTC (RN-156 a RN-158). */
final class RepositorioDeGeradosJoomla implements RepositorioDeGerados
{
    public const TABELA = '#__centro_documentos_gerados';

    /** A tabela de cada formulário, para saber o estado do pedido (RN-157). */
    private const PEDIDOS = [
        FimDoPedido::ADMINISTRATIVO => '#__centro_administrativos',
        FimDoPedido::ACESSO => '#__centro_acessos',
        FimDoPedido::EVENTO => '#__centro_visitas',
    ];

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function gravar(DocumentoGuardado $documento): int
    {
        $linha = (object) [
            'modelo_id' => $documento->modeloId,
            'formulario' => $documento->formulario,
            'campo' => $documento->campo,
            'pedido_id' => $documento->pedidoId,
            'versao' => $documento->versao,
            'sessao' => $documento->sessao,
            'dono_id' => $documento->donoId,
            'valores' => json_encode($documento->valores, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'cifrados' => json_encode($documento->cifrados, JSON_THROW_ON_ERROR),
            'arquivo' => $documento->arquivo,
            'bytes' => $documento->bytes,
            'criado_em' => $this->utc($documento->criadoEm),
        ];
        $this->banco->insertObject(self::TABELA, $linha, 'id');

        return (int) $linha->id;
    }

    public function documento(int $id): ?DocumentoGuardado
    {
        $consulta = $this->banco->getQuery(true)->select('*')->from(self::TABELA)->where('id = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return $linha === null ? null : $this->montar($linha);
    }

    public function doPedido(string $formulario, int $pedidoId): array
    {
        $consulta = $this->banco->getQuery(true)->select('*')->from(self::TABELA)
            ->where(['formulario = :formulario', 'pedido_id = :pedido'])
            ->bind(':formulario', $formulario)
            ->bind(':pedido', $pedidoId, ParameterType::INTEGER)
            ->order(['campo', 'versao', 'id']);

        return array_map(
            fn (object $linha) => $this->montar($linha),
            $this->banco->setQuery($consulta)->loadObjectList()
        );
    }

    public function geradosDesde(DateTimeImmutable $desde, ?string $sessao = null): int
    {
        $quando = $this->utc($desde);
        $consulta = $this->banco->getQuery(true)->select('COUNT(*)')->from(self::TABELA)
            ->where('criado_em >= :desde')
            ->bind(':desde', $quando);
        if ($sessao !== null) {
            $consulta->where('sessao = :sessao')->bind(':sessao', $sessao);
        }

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }

    public function anexar(int $id, int $pedidoId, ?int $donoId, int $versao = 1): void
    {
        $linha = (object) ['id' => $id, 'pedido_id' => $pedidoId, 'dono_id' => $donoId, 'versao' => $versao];
        $this->banco->updateObject(self::TABELA, $linha, 'id', true);
    }

    public function estadoDoPedido(string $formulario, int $pedidoId): ?string
    {
        $tabela = self::PEDIDOS[$formulario] ?? null;
        if ($tabela === null) {
            return null;
        }
        $estado = $this->banco->setQuery(
            $this->banco->getQuery(true)->select('estado')->from($this->banco->quoteName($tabela))
                ->where('id = :id')->bind(':id', $pedidoId, ParameterType::INTEGER)
        )->loadResult();

        return $estado === null ? null : (string) $estado;
    }

    public function apagarValoresDoPedido(string $formulario, int $pedidoId): void
    {
        $consulta = $this->banco->getQuery(true)->update(self::TABELA)
            ->set(['valores = NULL', 'cifrados = NULL'])
            ->where(['formulario = :formulario', 'pedido_id = :pedido'])
            ->bind(':formulario', $formulario)
            ->bind(':pedido', $pedidoId, ParameterType::INTEGER);
        $this->banco->setQuery($consulta)->execute();
    }

    public function apagarValoresDosPedidosNoFim(): int
    {
        $total = 0;
        foreach (self::PEDIDOS as $formulario => $tabela) {
            $estados = array_map([$this->banco, 'quote'], FimDoPedido::estados($formulario));
            $consulta = 'UPDATE ' . $this->banco->quoteName(self::TABELA) . ' AS g'
                . ' INNER JOIN ' . $this->banco->quoteName($tabela) . ' AS p ON p.id = g.pedido_id'
                . ' SET g.valores = NULL, g.cifrados = NULL'
                . ' WHERE g.formulario = ' . $this->banco->quote($formulario)
                . ' AND (g.valores IS NOT NULL OR g.cifrados IS NOT NULL)'
                . ' AND p.estado IN (' . implode(',', $estados) . ')';
            $this->banco->setQuery($consulta)->execute();
            $total += $this->banco->getAffectedRows();
        }

        return $total;
    }

    public function rascunhosAntesDe(DateTimeImmutable $instante): array
    {
        $quando = $this->utc($instante);
        $consulta = $this->banco->getQuery(true)->select('*')->from(self::TABELA)
            ->where(['pedido_id IS NULL', 'criado_em < :quando'])
            ->bind(':quando', $quando);

        return array_map(
            fn (object $linha) => $this->montar($linha),
            $this->banco->setQuery($consulta)->loadObjectList()
        );
    }

    public function apagar(int $id): void
    {
        $consulta = $this->banco->getQuery(true)->delete(self::TABELA)->where('id = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->banco->setQuery($consulta)->execute();
    }

    private function montar(object $linha): DocumentoGuardado
    {
        return new DocumentoGuardado(
            (int) $linha->id,
            (int) $linha->modelo_id,
            (string) $linha->formulario,
            (string) $linha->campo,
            $linha->pedido_id === null ? null : (int) $linha->pedido_id,
            (int) $linha->versao,
            (string) $linha->sessao,
            $linha->dono_id === null ? null : (int) $linha->dono_id,
            $this->mapa($linha->valores),
            $this->mapa($linha->cifrados),
            (string) $linha->arquivo,
            (int) $linha->bytes,
            new DateTimeImmutable((string) $linha->criado_em, new DateTimeZone('UTC'))
        );
    }

    /** @return array<string,string> */
    private function mapa(mixed $json): array
    {
        $dados = is_string($json) ? json_decode($json, true) : null;

        return is_array($dados) ? array_map('strval', $dados) : [];
    }

    private function utc(DateTimeImmutable $instante): string
    {
        return $instante->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
