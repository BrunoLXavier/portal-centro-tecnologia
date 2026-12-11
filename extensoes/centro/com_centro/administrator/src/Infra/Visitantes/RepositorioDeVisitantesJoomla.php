<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitantes;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\CpfGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\CodigoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\RepositorioDeVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteAvulso;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteDoDia;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteGravado;
use Firjan\Component\Centro\Administrator\Infra\Visitas\DiasDaVisita;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** Visitantes em #__centro_visitantes e o código de correção nas colunas da visita; instantes em UTC. */
final class RepositorioDeVisitantesJoomla implements RepositorioDeVisitantes
{
    public const TABELA = '#__centro_visitantes';
    private const VISITAS = '#__centro_visitas';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function substituir(int $visitaId, array $visitantes, DateTimeImmutable $quando): void
    {
        $antigos = $this->cpfsGuardados($visitaId);
        $apagar = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER);
        $this->banco->setQuery($apagar)->execute();
        foreach ($visitantes as $ordem => [$visitante, $cpf]) {
            // RN-100: na correção, CPF vazio num visitante que já existia mantém o CPF gravado.
            $manter = $cpf->cifrado === null && $visitante->id !== null ? ($antigos[$visitante->id] ?? null) : null;
            $linha = (object) [
                'visita_id' => $visitaId,
                'nome' => $visitante->nome,
                'email' => $visitante->email,
                'empresa' => $visitante->empresa === '' ? null : $visitante->empresa,
                'cargo' => $visitante->cargo === '' ? null : $visitante->cargo,
                'telefone' => $visitante->telefone === '' ? null : $visitante->telefone,
                'cpf_cifrado' => $manter['cifrado'] ?? $cpf->cifrado,
                'cpf_finais' => $manter['finais'] ?? $cpf->finais,
                'primeira_vez' => $visitante->primeiraVez === null ? null : (int) $visitante->primeiraVez,
                'ordem' => $ordem,
                'criado_em' => self::utc($quando),
            ];
            $this->banco->insertObject(self::TABELA, $linha);
        }
    }

    public function daVisita(int $visitaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER)
            ->order('ordem');

        return array_map(
            static fn (object $linha): VisitanteGravado => new VisitanteGravado(
                (int) $linha->id,
                (string) $linha->nome,
                (string) $linha->email,
                (string) $linha->empresa,
                (string) $linha->cargo,
                (string) $linha->telefone,
                $linha->cpf_finais === null ? null : (string) $linha->cpf_finais,
                $linha->primeira_vez === null ? null : (int) $linha->primeira_vez === 1,
            ),
            $this->banco->setQuery($consulta)->loadObjectList()
        );
    }

    public function gravarCodigo(int $visitaId, string $resumo): void
    {
        $linha = (object) ['id' => $visitaId, 'codigo_resumo' => $resumo, 'codigo_tentativas' => 0];
        $this->banco->updateObject(self::VISITAS, $linha, 'id');
    }

    public function codigo(int $visitaId): ?CodigoGuardado
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['codigo_resumo', 'codigo_tentativas', 'codigo_bloqueado_ate', 'fim_em'])
            ->from($this->banco->quoteName(self::VISITAS))
            ->where('id = :id')
            ->bind(':id', $visitaId, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();
        if (!is_object($linha) || $linha->codigo_resumo === null) {
            return null;
        }
        $utc = new DateTimeZone('UTC');

        return new CodigoGuardado(
            (string) $linha->codigo_resumo,
            (int) $linha->codigo_tentativas,
            $linha->codigo_bloqueado_ate === null ? null : new DateTimeImmutable($linha->codigo_bloqueado_ate, $utc),
            // O fim do pedido é relógio de parede do prédio (seção 15 do AGENTS.md).
            new DateTimeImmutable((string) $linha->fim_em),
        );
    }

    public function registrarTentativa(int $visitaId, int $tentativas, ?DateTimeImmutable $bloqueadoAte): void
    {
        $linha = (object) [
            'id' => $visitaId,
            'codigo_tentativas' => $tentativas,
            'codigo_bloqueado_ate' => $bloqueadoAte === null ? null : self::utc($bloqueadoAte),
        ];
        $this->banco->updateObject(self::VISITAS, $linha, 'id', true);
    }

    public function fimDoPedidoDaConta(int $visitaId, int $contaId): ?DateTimeImmutable
    {
        $consulta = $this->banco->getQuery(true)
            ->select('fim_em')
            ->from($this->banco->quoteName(self::VISITAS))
            ->where('id = :id AND registrado_por = :conta AND origem = ' . $this->banco->quote('site'))
            ->bind(':id', $visitaId, ParameterType::INTEGER)
            ->bind(':conta', $contaId, ParameterType::INTEGER);
        $fim = $this->banco->setQuery($consulta)->loadResult();

        return $fim === null ? null : new DateTimeImmutable((string) $fim);
    }

    public function doDia(DateTimeImmutable $dia, string $busca): array
    {
        // Relógio de parede do prédio, como inicio_em e fim_em (seção 15 do AGENTS.md).
        $inicio = $dia->format('Y-m-d 00:00:00');
        $fim = $dia->modify('+1 day')->format('Y-m-d 00:00:00');
        $linhas = [...$this->dosPedidos($inicio, $fim, $busca), ...$this->avulsos($inicio, $fim, $busca)];
        $visitantes = array_map(fn (object $linha): VisitanteDoDia => $this->doDiaDaLinha($linha, $dia), $linhas);
        usort(
            $visitantes,
            static fn (VisitanteDoDia $a, VisitanteDoDia $b): int => [$a->inicio, $a->pedido ?? PHP_INT_MAX]
                <=> [$b->inicio, $b->pedido ?? PHP_INT_MAX]
        );

        return $visitantes;
    }

    public function gravarAvulso(VisitanteAvulso $visitante, CpfGuardado $cpf, DateTimeImmutable $quando): void
    {
        $linha = (object) [
            'nome' => $visitante->nome,
            'email' => $visitante->email === '' ? null : $visitante->email,
            'empresa' => $visitante->empresa === '' ? null : $visitante->empresa,
            'cpf_cifrado' => $cpf->cifrado,
            'cpf_finais' => $cpf->finais,
            'primeira_vez' => $visitante->primeiraVez === null ? null : (int) $visitante->primeiraVez,
            'avulso_em' => $visitante->quando?->format('Y-m-d H:i:s'),
            'avulso_ponto_focal' => $visitante->pontoFocal,
            'criado_em' => self::utc($quando),
        ];
        $this->banco->insertObject(self::TABELA, $linha);
    }

    public function apagarDadosVencidos(DateTimeImmutable $limite, DateTimeImmutable $quando): int
    {
        $antesDe = $limite->format('Y-m-d H:i:s');
        $apagadoEm = self::utc($quando);
        $terminados = $this->banco->getQuery(true)
            ->select('v.id')
            ->from($this->banco->quoteName(self::VISITAS, 'v'))
            ->where('v.fim_em < :limite');
        $consulta = $this->banco->getQuery(true)
            ->update($this->banco->quoteName(self::TABELA))
            ->set(['cpf_cifrado = NULL', 'cpf_finais = NULL', 'telefone = NULL', 'dados_apagados_em = :quando'])
            ->where('dados_apagados_em IS NULL')
            ->where('(cpf_cifrado IS NOT NULL OR telefone IS NOT NULL)')
            ->where('(visita_id IN (' . $terminados . ') OR avulso_em < :limite2)')
            ->bind(':limite', $antesDe)
            ->bind(':limite2', $antesDe)
            ->bind(':quando', $apagadoEm);
        $this->banco->setQuery($consulta)->execute();

        return $this->banco->getAffectedRows();
    }

    /** @return list<object> visitantes dos pedidos aprovados com um dia que ocupa ao menos parte do dia (RN-102, RN-200) */
    private function dosPedidos(string $inicio, string $fim, string $busca): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['t.nome', 't.email', 't.empresa', 't.cpf_cifrado', 't.cpf_finais', 't.primeira_vez'])
            ->select(['v.id AS pedido', 'v.natureza', 'v.demandante AS ponto_focal'])
            ->select(DiasDaVisita::inicioNoPeriodoEmSql($this->banco, 'v', ':inicio2', ':fim2') . ' AS quando')
            ->select('s.nome AS sala')
            ->from($this->banco->quoteName(self::TABELA, 't'))
            ->join('INNER', $this->banco->quoteName(self::VISITAS, 'v'), 'v.id = t.visita_id')
            ->join('LEFT', $this->banco->quoteName('#__centro_opcoes', 's'), 's.id = v.sala_id')
            ->where('v.estado = ' . $this->banco->quote('aprovada'))
            ->where(DiasDaVisita::tocaEmSql($this->banco, 'v', ':inicio', ':fim'))
            ->bind(':fim', $fim)
            ->bind(':inicio', $inicio)
            ->bind(':fim2', $fim)
            ->bind(':inicio2', $inicio)
            ->order(['quando', 'v.id', 't.ordem']);

        return $this->comBusca($consulta, $busca);
    }

    /** @return list<object> os avulsos do dia (RN-103) */
    private function avulsos(string $inicio, string $fim, string $busca): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['t.nome', 't.email', 't.empresa', 't.cpf_cifrado', 't.cpf_finais', 't.primeira_vez'])
            ->select(['NULL AS pedido', "'' AS natureza", 't.avulso_em AS quando'])
            ->select(['t.avulso_ponto_focal AS ponto_focal', "'' AS sala"])
            ->from($this->banco->quoteName(self::TABELA, 't'))
            ->where('t.visita_id IS NULL AND t.avulso_em >= :inicio AND t.avulso_em < :fim')
            ->bind(':inicio', $inicio)
            ->bind(':fim', $fim)
            ->order(['t.avulso_em', 't.id']);

        return $this->comBusca($consulta, $busca);
    }

    /** @return list<object> */
    private function comBusca(QueryInterface $consulta, string $busca): array
    {
        if ($busca !== '') {
            $termo = '%' . $busca . '%';
            $consulta->where('(t.nome LIKE :busca OR t.empresa LIKE :busca2)')
                ->bind(':busca', $termo)
                ->bind(':busca2', $termo);
        }

        return array_values($this->banco->setQuery($consulta)->loadObjectList());
    }

    /** No segundo dia de um evento, o horário é o de início do pedido, nesse dia. */
    private function doDiaDaLinha(object $linha, DateTimeImmutable $dia): VisitanteDoDia
    {
        $quando = new DateTimeImmutable((string) $linha->quando);

        return new VisitanteDoDia(
            $dia->setTime((int) $quando->format('H'), (int) $quando->format('i')),
            (string) $linha->nome,
            (string) $linha->email,
            (string) $linha->empresa,
            $linha->pedido === null ? null : (int) $linha->pedido,
            (string) $linha->natureza,
            (string) $linha->sala,
            (string) $linha->ponto_focal,
            $linha->primeira_vez === null ? null : (int) $linha->primeira_vez === 1,
            $linha->cpf_cifrado === null ? null : (string) $linha->cpf_cifrado,
            $linha->cpf_finais === null ? null : (string) $linha->cpf_finais,
        );
    }

    /** @return array<int, array{cifrado: ?string, finais: ?string}> */
    private function cpfsGuardados(int $visitaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'cpf_cifrado', 'cpf_finais'])
            ->from($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER);
        $cpfs = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $cpfs[(int) $linha->id] = ['cifrado' => $linha->cpf_cifrado, 'finais' => $linha->cpf_finais];
        }

        return $cpfs;
    }

    private static function utc(DateTimeImmutable $quando): string
    {
        return $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
