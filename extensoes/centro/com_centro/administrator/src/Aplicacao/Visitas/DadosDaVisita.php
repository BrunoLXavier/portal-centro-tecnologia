<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;

/**
 * Os campos de um pedido de visita ou de evento (6.1, RN-25 a RN-28) com os nomes das colunas: início e fim como
 * AAAA-MM-DD HH:MM no relógio de parede (RN-13). IDs de opção vazios ou zero e textos vazios viram nulo.
 */
final readonly class DadosDaVisita
{
    public ?int $id;
    public NaturezaPedido $natureza;
    public string $inicioEm;
    public string $fimEm;
    /** @var list<array{0: string, 1: string}> início e fim de cada dia (RN-199), em ordem; um dia sem dias próprios */
    public array $dias;
    public EstadoVisita $estado;
    public ?int $salaId;
    /** @var list<int> organizações escolhidas na lista (RN-05, chamado 58) */
    public array $organizacoes;
    /** @var list<string> organizações digitadas, uma por linha, que viram sugestões (RN-04) */
    public array $organizacoesTexto;
    /** As mesmas organizações em linhas, cada uma com a procedência (RN-201). */
    public OrganizacoesDoPedido $organizacoesDoPedido;
    public ?int $objetivoId;
    public ?string $objetivoTexto;
    public ?int $tipoSolicitacaoId;
    public ?int $unidadeId;
    /** "Outra" com o nome digitado (RN-56); nulo quando a unidade é da lista. */
    public ?string $unidadeNome;
    public ?int $motivoId;
    public string $demandante;
    public ?int $cargoId;
    public string $email;
    public ?string $telefone;
    public string $observacoes;
    public ?int $registradoPor;
    public DetalhesDoPedido $detalhes;

    /** @param array<string, mixed> $campos com os nomes das colunas da visita */
    public function __construct(array $campos)
    {
        $this->id = self::id($campos, 'id');
        $this->natureza = NaturezaPedido::tryFrom(self::texto($campos, 'natureza')) ?? NaturezaPedido::Visita;
        $this->dias = self::dias($campos);
        // Com dias próprios, início e fim da visita são o começo do primeiro e o fim do último (RN-200).
        $this->inicioEm = $this->dias === [] ? self::texto($campos, 'inicio_em') : $this->dias[0][0];
        $this->fimEm = $this->dias === [] ? self::texto($campos, 'fim_em') : $this->dias[count($this->dias) - 1][1];
        $this->estado = EstadoVisita::tryFrom(self::texto($campos, 'estado')) ?? EstadoVisita::Solicitada;
        $this->salaId = self::id($campos, 'sala_id');
        $this->organizacoesDoPedido = isset($campos['linhas_organizacoes'])
            ? OrganizacoesDoPedido::doFormulario($campos['linhas_organizacoes'])
            : OrganizacoesDoPedido::dasListas(
                self::ids($campos['organizacoes'] ?? []),
                self::linhas($campos['organizacoes_texto'] ?? ''),
                self::texto($campos, 'procedencia')
            );
        $this->organizacoes = $this->organizacoesDoPedido->ids();
        $this->organizacoesTexto = $this->organizacoesDoPedido->textos();
        // RN-201: a procedência da visita sai das organizações (internacional se alguma for).
        if (isset($campos['linhas_organizacoes'])) {
            $campos['procedencia'] = $this->organizacoesDoPedido->procedencia();
        }
        $this->objetivoId = self::id($campos, 'objetivo_id');
        $this->objetivoTexto = self::textoOuNulo($campos, 'objetivo_texto');
        $this->tipoSolicitacaoId = self::id($campos, 'tipo_solicitacao_id');
        $this->unidadeId = self::id($campos, 'unidade_id');
        $this->unidadeNome = self::textoOuNulo($campos, 'unidade_nome');
        $this->motivoId = self::id($campos, 'motivo_id');
        $this->demandante = self::texto($campos, 'demandante');
        $this->cargoId = self::id($campos, 'cargo_id');
        $this->email = self::texto($campos, 'email');
        $this->telefone = self::textoOuNulo($campos, 'telefone');
        $this->observacoes = self::texto($campos, 'observacoes');
        $this->registradoPor = self::id($campos, 'registrado_por');
        $this->detalhes = new DetalhesDoPedido($campos);
    }

    /**
     * Os dias de campos['dias'] (pares início e fim), em ordem de início; sem eles, o início e o fim da visita.
     *
     * @param array<string, mixed> $campos
     * @return list<array{0: string, 1: string}>
     */
    private static function dias(array $campos): array
    {
        $dias = [];
        foreach ((array) ($campos['dias'] ?? []) as $dia) {
            $par = array_values((array) $dia);
            if (count($par) === 2 && trim((string) $par[0]) !== '' && trim((string) $par[1]) !== '') {
                $dias[] = [trim((string) $par[0]), trim((string) $par[1])];
            }
        }
        usort($dias, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        if ($dias === [] && self::texto($campos, 'inicio_em') !== '' && self::texto($campos, 'fim_em') !== '') {
            return [[self::texto($campos, 'inicio_em'), self::texto($campos, 'fim_em')]];
        }

        return $dias;
    }

    /** @return list<Intervalo> os dias que se leem, com o fim depois do começo (RN-200) */
    public function intervalos(): array
    {
        $intervalos = [];
        foreach ($this->dias as [$inicio, $fim]) {
            [$de, $ate] = [self::instante($inicio), self::instante($fim)];
            if ($de !== null && $ate !== null && $ate > $de) {
                $intervalos[] = new Intervalo($de, $ate);
            }
        }

        return $intervalos;
    }

    /** @return ?array{DateTimeImmutable, DateTimeImmutable} início e fim; nulo quando um dos dois não se lê */
    public function instantes(): ?array
    {
        $inicio = self::instante($this->inicioEm);
        $fim = self::instante($this->fimEm);

        return $inicio === null || $fim === null ? null : [$inicio, $fim];
    }

    private static function instante(string $texto): ?DateTimeImmutable
    {
        $instante = DateTimeImmutable::createFromFormat('!Y-m-d H:i', substr($texto, 0, 16));

        return $instante === false || $instante->format('Y-m-d H:i') !== substr($texto, 0, 16) ? null : $instante;
    }
    /** @return list<int> IDs positivos, sem repetir, na ordem em que vieram */
    public static function ids(mixed $valores): array
    {
        $ids = array_filter(
            array_map('intval', is_array($valores) ? array_values($valores) : [$valores]),
            static fn (int $id): bool => $id > 0
        );

        return array_values(array_unique($ids));
    }

    /** @return list<string> uma por linha (ou por item), sem vazias nem repetidas */
    public static function linhas(mixed $texto): array
    {
        $linhas = is_array($texto) ? $texto : preg_split('/\R/', is_scalar($texto) ? (string) $texto : '');
        $limpas = array_filter(array_map(
            static fn ($linha): string => is_scalar($linha) ? trim((string) $linha) : '',
            $linhas ?: []
        ), static fn (string $linha): bool => $linha !== '');

        return array_values(array_unique($limpas));
    }

    /** @param array<string, mixed> $campos */
    private static function id(array $campos, string $nome): ?int
    {
        $valor = $campos[$nome] ?? null;
        $id = is_numeric($valor) ? (int) $valor : 0;

        return $id > 0 ? $id : null;
    }

    /** @param array<string, mixed> $campos */
    private static function texto(array $campos, string $nome): string
    {
        $valor = $campos[$nome] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    /** @param array<string, mixed> $campos */
    private static function textoOuNulo(array $campos, string $nome): ?string
    {
        $texto = self::texto($campos, $nome);

        return $texto === '' ? null : $texto;
    }
}
