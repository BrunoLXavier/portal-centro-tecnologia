<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\OutrosDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;

/** Os campos do formulário "Pedir evento" (tela 5 do mockup dos formulários, RN-27) como vêm do site. */
final readonly class PedidoDeEvento
{
    /** RN-179: as listas do evento que terminam com "Outro", fora o Cargo (no Solicitante). */
    public const OUTROS = [
        'publicos' => Lista::PublicosEvento,
        'necessidades' => Lista::NecessidadesEvento,
        'sala_id' => Lista::Salas,
        'alimentacao_id' => Lista::Alimentacao,
    ];

    public string $inicioEm;
    public string $fimEm;
    /** @var list<array{0: string, 1: string}> início e fim de cada dia (RN-199), vazios no dia que não se lê */
    public array $dias;
    public ?int $salaId;
    public string $nome;
    public string $descricao;
    public string $cronograma;
    /** @var list<int> */
    public array $publicos;
    /** @var list<int> */
    public array $necessidades;
    public ?bool $deProjeto;
    public string $projeto;
    public string $iniciativa;
    public Solicitante $quem;
    public ApoioDoPredio $apoio;
    public bool $ciente;
    public bool $caiuNaArmadilha;
    public OutrosDoEnvio $outros;

    /** @var array<string, mixed> os campos como vieram, para a conferência pela configuração (RN-120) */
    public array $campos;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->campos = $campos;
        $this->inicioEm = CamposDoFormulario::instante(CamposDoFormulario::texto($campos, 'inicio_em'));
        $this->fimEm = CamposDoFormulario::instante(CamposDoFormulario::texto($campos, 'fim_em'));
        $this->dias = self::diasDoFormulario($campos);
        $this->salaId = CamposDoFormulario::id($campos, 'sala_id');
        $this->nome = CamposDoFormulario::texto($campos, 'evento_nome');
        $this->descricao = CamposDoFormulario::texto($campos, 'evento_descricao');
        $this->cronograma = CamposDoFormulario::texto($campos, 'evento_cronograma');
        $this->publicos = DadosDaVisita::ids($campos['publicos'] ?? []);
        $this->necessidades = DadosDaVisita::ids($campos['necessidades'] ?? []);
        $this->deProjeto = CamposDoFormulario::simOuNao($campos, 'de_projeto');
        $this->projeto = $this->deProjeto === true ? CamposDoFormulario::texto($campos, 'projeto') : '';
        $this->iniciativa = CamposDoFormulario::texto($campos, 'iniciativa');
        $this->quem = new Solicitante($campos, 'demandante');
        $this->apoio = new ApoioDoPredio($campos);
        $this->ciente = CamposDoFormulario::texto($campos, 'ciente') === PedidoDeVisita::SIM;
        $this->caiuNaArmadilha = CamposDoFormulario::texto($campos, PedidoDeVisita::ARMADILHA) !== '';
        $this->outros = OutrosDoEnvio::ler($campos, self::OUTROS);
    }

    /**
     * RN-21, RN-25: entra como solicitado, com a natureza de evento e a conta que pediu, se houver.
     *
     * @param ?array<string, bool> $contabeisPelaLista ConferenciasDoPedido::contabeisPelaLista
     */
    public function paraDados(?Conta $conta, string $cienteEm, ?array $contabeisPelaLista): DadosDaVisita
    {
        return new DadosDaVisita([
            'natureza' => NaturezaPedido::Evento->value,
            'inicio_em' => $this->inicioEm,
            'fim_em' => $this->fimEm,
            'dias' => $this->dias,
            'estado' => EstadoVisita::Solicitada->value,
            'sala_id' => $this->salaId,
            'registrado_por' => $conta?->id,
            'evento_nome' => $this->nome,
            'evento_descricao' => $this->descricao,
            'evento_cronograma' => $this->cronograma,
            'publicos' => $this->publicos,
            'necessidades' => $this->necessidades,
            'projeto' => $this->projeto,
            'iniciativa' => $this->iniciativa,
            'ciente_em' => $cienteEm,
        ] + $this->quem->paraColunas() + $this->apoio->paraColunas($contabeisPelaLista));
    }

    /**
     * @param array<string, mixed> $campos
     * @return list<array{0: string, 1: string}>
     */
    private static function diasDoFormulario(array $campos): array
    {
        // Sem a lista de dias (console, testes), o início e o fim valem como um dia só.
        if (!isset($campos['dias_em'])) {
            $inicio = CamposDoFormulario::instante(CamposDoFormulario::texto($campos, 'inicio_em'));
            $fim = CamposDoFormulario::instante(CamposDoFormulario::texto($campos, 'fim_em'));

            return $inicio === '' && $fim === '' ? [] : [[$inicio, $fim]];
        }

        return array_values(array_map(
            static fn (mixed $dia): array => [
                CamposDoFormulario::instante(trim((string) (((array) $dia)[0] ?? ''))),
                CamposDoFormulario::instante(trim((string) (((array) $dia)[1] ?? ''))),
            ],
            is_array($campos['dias_em']) ? $campos['dias_em'] : []
        ));
    }
}
