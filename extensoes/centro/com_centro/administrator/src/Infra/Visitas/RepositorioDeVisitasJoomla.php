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
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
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

    public function sobrepostas(Intervalo $intervalo): array
    {
        [$de, $ate] = [$intervalo->inicio->format('Y-m-d H:i:s'), $intervalo->fim->format('Y-m-d H:i:s')];
        $consulta = $this->selecionar()
            ->where('inicio_em < :ate AND fim_em > :de')
            ->bind(':ate', $ate)
            ->bind(':de', $de);

        return array_map(self::paraVisita(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function registrar(DadosDaVisita $dados, OrigemVisita $origem): int
    {
        $linha = LinhaDaVisita::de($dados);
        $organizacoes = new OrganizacoesDaVisita($this->banco);
        $escolhas = new EscolhasDaVisita($this->banco);
        $dias = new DiasDaVisita($this->banco);
        if ($dados->id !== null) {
            $linha->id = $dados->id;
            $this->banco->updateObject(self::TABELA, $linha, 'id', true);
            $organizacoes->gravar($dados->id, $dados->organizacoesDoPedido);
            $dias->gravar($dados->id, $dados->dias);
            $escolhas->gravar($dados->id, $dados->detalhes->escolhas);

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
            $organizacoes->gravar((int) $linha->id, $dados->organizacoesDoPedido);
            $dias->gravar((int) $linha->id, $dados->dias);
            $escolhas->gravar((int) $linha->id, $dados->detalhes->escolhas);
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
            ->select(['v.id', 'v.inicio_em', 'v.fim_em', 's.nome AS sala', 's.complemento AS andar'])
            ->select(['t.nome AS tipo', 'COALESCE(o.nome, v.objetivo_texto) AS objetivo'])
            ->select('COALESCE(u.nome, v.unidade_nome) AS unidade')
            ->select(OrganizacoesDaVisita::nomesEmSql($this->banco, 'v') . ' AS organizacoes')
            ->select(['v.natureza', 'v.evento_nome', 'a.nome AS area_interesse'])
            ->select(EscolhasDaVisita::nomesEmSql($this->banco, 'v', Lista::Laboratorios) . ' AS laboratorios')
            ->select(EscolhasDaVisita::nomesEmSql($this->banco, 'v', Lista::PublicosEvento) . ' AS publicos')
            ->select(DiasDaVisita::emSql($this->banco, 'v') . ' AS dias')
            ->from($this->banco->quoteName(self::TABELA, 'v'))
            ->join('LEFT', $this->banco->quoteName(self::OPCOES, 'a'), 'a.id = v.area_interesse_id')
            ->join('LEFT', $this->banco->quoteName(self::OPCOES, 's'), 's.id = v.sala_id')
            ->join('LEFT', $this->banco->quoteName(self::OPCOES, 't'), 't.id = v.tipo_solicitacao_id')
            ->join('LEFT', $this->banco->quoteName(self::OPCOES, 'o'), 'o.id = v.objetivo_id')
            ->join('LEFT', $this->banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = v.unidade_id')
            ->whereIn('v.id', array_map('intval', $ids))
            ->order(['v.inicio_em', 'v.id']);

        $publicas = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $publicas[(int) $linha->id] = self::paraPublica($linha);
        }

        return $publicas;
    }

    private static function paraPublica(object $linha): VisitaPublica
    {
        return new VisitaPublica(
            self::intervalo($linha),
            OrganizacoesDaVisita::juntar($linha->organizacoes),
            $linha->sala === null ? null : implode(', ', array_filter([$linha->sala, $linha->andar])),
            false,
            OrganizacoesDaVisita::separar($linha->organizacoes),
            (string) $linha->tipo,
            (string) $linha->objetivo,
            (string) $linha->unidade,
            NaturezaPedido::from((string) $linha->natureza),
            (string) $linha->evento_nome,
            (string) $linha->area_interesse,
            EscolhasDaVisita::separar($linha->laboratorios),
            EscolhasDaVisita::separar($linha->publicos),
            DiasDaVisita::ler($linha->dias),
        );
    }

    public function publicasEntre(DateTimeImmutable $primeiroDia, DateTimeImmutable $ultimoDia): array
    {
        $de = $primeiroDia->format('Y-m-d 00:00:00');
        $ate = $ultimoDia->modify('+1 day')->format('Y-m-d 00:00:00');
        $estados = [EstadoVisita::Aprovada->value, EstadoVisita::Realizada->value];
        $consulta = $this->selecionar()
            ->whereIn('estado', $estados, ParameterType::STRING)
            ->where('inicio_em < :ate AND fim_em > :de')
            ->bind(':de', $de)
            ->bind(':ate', $ate)
            ->order(['inicio_em', 'id']);

        return array_map(self::paraVisita(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function proximaAprovadaDepois(DateTimeImmutable $instante): ?Visita
    {
        $agora = $instante->format('Y-m-d H:i:s');
        $consulta = $this->aprovadas()
            ->where('inicio_em > :agora')
            ->bind(':agora', $agora)
            ->order(['inicio_em', 'id'])
            ->setLimit(1);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return $linha === null ? null : self::paraVisita($linha);
    }

    public function aprovadasTerminadasAte(DateTimeImmutable $instante): array
    {
        $agora = $instante->format('Y-m-d H:i:s');
        $consulta = $this->aprovadas()->where('fim_em <= :agora')->bind(':agora', $agora);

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
        foreach ($dados->detalhes->contabeisSugeridos as $lista => $texto) {
            $textos[] = [$lista, $texto];
        }
        foreach ($textos as [$lista, $texto]) {
            $sugestao = (object) [
                'lista' => $lista,
                'texto' => $texto,
                'visita_id' => $visitaId,
                'formulario' => $dados->natureza->value,
                'pedido_id' => $visitaId,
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

    /** Converte uma linha da tabela, que guarda início e fim no relógio de parede. */
    public static function paraVisita(object $linha): Visita
    {
        return new Visita(
            (int) $linha->id,
            self::intervalo($linha),
            $linha->sala_id === null ? null : (int) $linha->sala_id,
            EstadoVisita::from((string) $linha->estado),
            DiasDaVisita::ler(isset($linha->dias) ? (string) $linha->dias : null),
        );
    }

    private static function intervalo(object $linha): Intervalo
    {
        return new Intervalo(
            new DateTimeImmutable((string) $linha->inicio_em),
            new DateTimeImmutable((string) $linha->fim_em)
        );
    }

    private function aprovadas(): QueryInterface
    {
        $aprovada = EstadoVisita::Aprovada->value;

        return $this->selecionar()->where('estado = :estado')->bind(':estado', $aprovada);
    }

    private function selecionar(): QueryInterface
    {
        return $this->banco->getQuery(true)
            ->select(['v.id', 'v.inicio_em', 'v.fim_em', 'v.sala_id', 'v.estado'])
            ->select(DiasDaVisita::emSql($this->banco, 'v') . ' AS dias')
            ->from($this->banco->quoteName(self::TABELA, 'v'));
    }
}
