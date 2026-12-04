<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

final class RepositorioDeVisitasJoomla implements RepositorioDeVisitas
{
    public const TABELA = '#__centro_visitas';

    private const OPCOES = '#__centro_opcoes';
    private const SUGESTOES = '#__centro_sugestoes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function visita(int $id): ?Visita
    {
        $consulta = $this->selecionar()->where('id = :id')->bind(':id', $id, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return $linha === null ? null : self::paraVisita($linha);
    }

    public function doDia(DateTimeImmutable $data): array
    {
        $dia = $data->format('Y-m-d');
        $consulta = $this->selecionar()->where('data = :data')->bind(':data', $dia);

        return array_map(self::paraVisita(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function registrar(DadosDaVisita $dados, OrigemVisita $origem): int
    {
        $linha = $this->paraLinha($dados);
        $organizacoes = new OrganizacoesDaVisita($this->banco);
        if ($dados->id !== null) {
            $linha->id = $dados->id;
            $this->banco->updateObject(self::TABELA, $linha, 'id', true);
            $organizacoes->gravar($dados->id, $dados->organizacoes, $dados->organizacoesTexto);

            return $dados->id;
        }
        $agora = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $linha->origem = $origem->value;
        $linha->registrado_por = $dados->registradoPor;
        $linha->criada_em = $agora;
        // Só o pedido vindo do site fica em destaque até alguém abri-lo (6.1, Administração).
        $linha->aberta_em = $origem === OrigemVisita::Administracao ? $agora : null;
        $this->banco->transactionStart();
        try {
            $this->banco->insertObject(self::TABELA, $linha, 'id');
            $organizacoes->gravar((int) $linha->id, $dados->organizacoes, $dados->organizacoesTexto);
            $this->registrarSugestoes($dados, (int) $linha->id, $agora);
            $this->banco->transactionCommit();
        } catch (\Throwable $erro) {
            $this->banco->transactionRollback();
            throw $erro;
        }

        return (int) $linha->id;
    }

    public function publicas(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $consulta = $this->banco->getQuery(true)
            ->select(['v.id', 'v.data', 'v.inicio', 'v.fim', 's.nome AS sala', 's.complemento AS andar'])
            ->select(['t.nome AS tipo', 'COALESCE(o.nome, v.objetivo_texto) AS objetivo'])
            ->select('COALESCE(u.nome, v.unidade_nome) AS unidade')
            ->select(OrganizacoesDaVisita::nomesEmSql($this->banco, 'v') . ' AS organizacoes')
            ->from($this->banco->quoteName(self::TABELA, 'v'))
            ->join('LEFT', $this->banco->quoteName(self::OPCOES, 's'), 's.id = v.sala_id')
            ->join('LEFT', $this->banco->quoteName(self::OPCOES, 't'), 't.id = v.tipo_solicitacao_id')
            ->join('LEFT', $this->banco->quoteName(self::OPCOES, 'o'), 'o.id = v.objetivo_id')
            ->join('LEFT', $this->banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = v.unidade_id')
            ->whereIn('v.id', array_map('intval', $ids))
            ->order(['v.data', 'v.inicio']);

        $publicas = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $publicas[(int) $linha->id] = self::paraPublica($linha);
        }

        return $publicas;
    }

    private static function paraPublica(object $linha): VisitaPublica
    {
        return new VisitaPublica(
            new Intervalo(
                new DateTimeImmutable("{$linha->data} {$linha->inicio}"),
                new DateTimeImmutable("{$linha->data} {$linha->fim}")
            ),
            OrganizacoesDaVisita::juntar($linha->organizacoes),
            $linha->sala === null ? null : implode(', ', array_filter([$linha->sala, $linha->andar])),
            false,
            OrganizacoesDaVisita::separar($linha->organizacoes),
            (string) $linha->tipo,
            (string) $linha->objetivo,
            (string) $linha->unidade,
        );
    }

    public function publicasEntre(DateTimeImmutable $primeiroDia, DateTimeImmutable $ultimoDia): array
    {
        $de = $primeiroDia->format('Y-m-d');
        $ate = $ultimoDia->format('Y-m-d');
        $estados = [EstadoVisita::Aprovada->value, EstadoVisita::Realizada->value];
        $consulta = $this->selecionar()
            ->whereIn('estado', $estados, ParameterType::STRING)
            ->where('data BETWEEN :de AND :ate')
            ->bind(':de', $de)
            ->bind(':ate', $ate)
            ->order(['data', 'inicio', 'id']);

        return array_map(self::paraVisita(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function proximaAprovadaDepois(DateTimeImmutable $instante): ?Visita
    {
        [$dia, $hora] = [$instante->format('Y-m-d'), $instante->format('H:i:s')];
        $consulta = $this->aprovadas()
            ->where('(data > :dia OR (data = :hoje AND inicio > :hora))')
            ->bind(':dia', $dia)
            ->bind(':hoje', $dia)
            ->bind(':hora', $hora)
            ->order(['data', 'inicio', 'id'])
            ->setLimit(1);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return $linha === null ? null : self::paraVisita($linha);
    }

    public function aprovadasTerminadasAte(DateTimeImmutable $instante): array
    {
        [$dia, $hora] = [$instante->format('Y-m-d'), $instante->format('H:i:s')];
        $consulta = $this->aprovadas()
            ->where('(data < :dia OR (data = :hoje AND fim <= :hora))')
            ->bind(':dia', $dia)
            ->bind(':hoje', $dia)
            ->bind(':hora', $hora);

        return array_map(self::paraVisita(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    /** RN-04: o texto de "Não está na lista" fica no registro e vira sugestão pendente; um por organização. */
    private function registrarSugestoes(DadosDaVisita $dados, int $visitaId, string $agora): void
    {
        $textos = array_map(
            static fn (string $texto): array => [Lista::OrganizacoesVisitantes->value, $texto],
            $dados->organizacoesTexto
        );
        if ($dados->objetivoTexto !== null) {
            $textos[] = [Lista::ObjetivosVisita->value, $dados->objetivoTexto];
        }
        foreach ($textos as [$lista, $texto]) {
            $sugestao = (object) [
                'lista' => $lista,
                'texto' => $texto,
                'visita_id' => $visitaId,
                'recebida_em' => $agora,
            ];
            $this->banco->insertObject(self::SUGESTOES, $sugestao);
        }
    }

    public function gravarEstado(Visita $visita): void
    {
        $linha = (object) [
            'id' => $visita->id,
            'estado' => $visita->estado()->value,
            'motivo_id' => $visita->motivoId(),
        ];
        $this->banco->updateObject(self::TABELA, $linha, 'id', true);
    }

    /** Converte uma linha da tabela, que guarda data e horários locais. */
    public static function paraVisita(object $linha): Visita
    {
        return new Visita(
            (int) $linha->id,
            new Intervalo(
                new DateTimeImmutable("{$linha->data} {$linha->inicio}"),
                new DateTimeImmutable("{$linha->data} {$linha->fim}")
            ),
            $linha->sala_id === null ? null : (int) $linha->sala_id,
            EstadoVisita::from((string) $linha->estado),
        );
    }

    private function paraLinha(DadosDaVisita $dados): object
    {
        return (object) [
            'data' => $dados->data,
            'inicio' => $dados->inicio,
            'fim' => $dados->fim,
            'estado' => $dados->estado->value,
            'sala_id' => $dados->salaId,
            'objetivo_id' => $dados->objetivoId,
            'objetivo_texto' => $dados->objetivoTexto,
            'tipo_solicitacao_id' => $dados->tipoSolicitacaoId,
            'unidade_id' => $dados->unidadeId,
            'motivo_id' => $dados->estado->exigeMotivo() ? $dados->motivoId : null,
            'demandante' => $dados->demandante,
            'cargo_id' => $dados->cargoId,
            'email' => $dados->email,
            'observacoes' => $dados->observacoes === '' ? null : $dados->observacoes,
        ];
    }

    private function aprovadas(): QueryInterface
    {
        $aprovada = EstadoVisita::Aprovada->value;

        return $this->selecionar()->where('estado = :estado')->bind(':estado', $aprovada);
    }

    private function selecionar(): QueryInterface
    {
        return $this->banco->getQuery(true)
            ->select(['id', 'data', 'inicio', 'fim', 'sala_id', 'estado'])
            ->from($this->banco->quoteName(self::TABELA));
    }
}
