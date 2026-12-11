<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\OutrosDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;

/**
 * Os campos do formulário "Pedir visita" (tela 4 e telas 1 a 3 e 6 do mockup dos formulários) como vêm do site.
 * Organizações: as escolhidas na lista e as digitadas, uma por linha (RN-05). Objetivo vale NAO_ESTA_NA_LISTA quando
 * a pessoa escolhe "Outro" e digita o texto (RN-04, RN-179). As demais listas terminam com "Outro" (OUTROS). Os
 * campos que só aparecem com Sim ficam vazios com Não.
 */
final readonly class PedidoDeVisita
{
    public const NAO_ESTA_NA_LISTA = -1;

    /** Nome do campo escondido que só robôs preenchem (RN-23). */
    public const ARMADILHA = 'site_web';

    public const SIM = '1';

    /** RN-179: as listas do pedido que terminam com "Outro", fora o Objetivo e o Cargo (no Solicitante). */
    public const OUTROS = [
        'tipo_id' => Lista::TiposSolicitacao,
        'area_interesse_id' => Lista::AreasInteresse,
        'laboratorios' => Lista::Laboratorios,
        'sala_id' => Lista::Salas,
        'alimentacao_id' => Lista::Alimentacao,
    ];

    public string $inicioEm;
    public string $fimEm;
    /** @var list<array{0: string, 1: string}> início e fim de cada dia (RN-199), vazios no dia que não se lê */
    public array $dias;
    public ?int $salaId;
    public ?int $tipoId;
    /** @var list<int> */
    public array $organizacoes;
    /** @var list<string> */
    public array $organizacoesTexto;
    public bool $organizacaoOutra;
    /** As organizações em linhas, cada uma com a procedência (RN-201). */
    public OrganizacoesDoPedido $organizacoesDoPedido;
    public int $objetivoId;
    public string $objetivoTexto;
    public Solicitante $quem;
    public string $procedencia;
    public ?int $areaInteresseId;
    /** @var list<int> */
    public array $laboratorios;
    public ?bool $deProjeto;
    public string $projeto;
    public string $iniciativa;
    public ApoioDoPredio $apoio;
    public bool $ciente;
    public bool $caiuNaArmadilha;
    public OutrosDoEnvio $outros;

    /** @var array<string, mixed> os campos como vieram, para a conferência pela configuração (RN-120) */
    public array $campos;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->organizacoesDoPedido = isset($campos['linhas_organizacoes'])
            ? OrganizacoesDoPedido::doFormulario($campos['linhas_organizacoes'])
            : OrganizacoesDoPedido::dasListas([], [], '');
        $campos = self::comAsListas($campos, $this->organizacoesDoPedido);
        $this->campos = $campos;
        $this->inicioEm = CamposDoFormulario::instante(CamposDoFormulario::texto($campos, 'inicio_em'));
        $this->fimEm = CamposDoFormulario::instante(CamposDoFormulario::texto($campos, 'fim_em'));
        $this->dias = self::diasDoFormulario($campos);
        $this->salaId = CamposDoFormulario::id($campos, 'sala_id');
        $this->tipoId = CamposDoFormulario::id($campos, 'tipo_id');
        $this->organizacoes = DadosDaVisita::ids($campos['organizacoes'] ?? []);
        // RN-181: "Quais organizações?" vale só com "Outra" escolhida na lista.
        $this->organizacaoOutra = in_array(RespostaOutro::VALOR, (array) ($campos['organizacoes'] ?? []), true);
        $this->organizacoesTexto = $this->organizacaoOutra
            ? DadosDaVisita::linhas($campos['organizacoes_texto'] ?? '')
            : [];
        $this->objetivoId = CamposDoFormulario::inteiro($campos, 'objetivo_id');
        $this->objetivoTexto = CamposDoFormulario::texto($campos, 'objetivo_texto');
        $this->quem = new Solicitante($campos, 'demandante');
        $this->procedencia = CamposDoFormulario::texto($campos, 'procedencia');
        $this->areaInteresseId = CamposDoFormulario::id($campos, 'area_interesse_id');
        $this->laboratorios = DadosDaVisita::ids($campos['laboratorios'] ?? []);
        $this->deProjeto = CamposDoFormulario::simOuNao($campos, 'de_projeto');
        $this->projeto = $this->deProjeto === true ? CamposDoFormulario::texto($campos, 'projeto') : '';
        $this->iniciativa = CamposDoFormulario::texto($campos, 'iniciativa');
        $this->apoio = new ApoioDoPredio($campos);
        $this->ciente = CamposDoFormulario::texto($campos, 'ciente') === self::SIM;
        $this->caiuNaArmadilha = CamposDoFormulario::texto($campos, self::ARMADILHA) !== '';
        $this->outros = OutrosDoEnvio::ler($campos, self::OUTROS);
    }

    /**
     * RN-201: as linhas viram as listas de antes (organizacoes com "outro", organizacoes_texto e a procedência da
     * visita), que a conferência pela configuração (RN-120) e o resto do pedido leem.
     *
     * @param array<string, mixed> $campos
     * @return array<string, mixed>
     */
    private static function comAsListas(array $campos, OrganizacoesDoPedido $organizacoes): array
    {
        if (!isset($campos['linhas_organizacoes'])) {
            return $campos;
        }
        $outras = count($organizacoes->linhas) > count($organizacoes->ids());
        $campos['organizacoes'] = array_merge(
            array_map('strval', $organizacoes->ids()),
            $outras ? [RespostaOutro::VALOR] : []
        );
        $campos['organizacoes_texto'] = implode("\n", $organizacoes->textos());
        $campos['procedencia'] = $organizacoes->procedencia();

        return $campos;
    }

    /** @return array<string, mixed> as linhas de organizações, só quando o formulário as mandou (RN-201) */
    private function linhasParaDados(): array
    {
        $organizacoes = $this->organizacoesDoPedido;

        return $organizacoes->emLinhas ? ['linhas_organizacoes' => $organizacoes->linhas] : [];
    }

    /**
     * RN-21: entra como solicitada, com o tipo escolhido (chamado 20) e a conta que pediu, se houver.
     *
     * @param ?array<string, bool> $contabeisPelaLista ConferenciasDoPedido::contabeisPelaLista
     */
    public function paraDados(
        ?int $tipoSolicitacao,
        ?Conta $conta,
        ?string $cienteEm,
        ?array $contabeisPelaLista
    ): DadosDaVisita {
        return new DadosDaVisita([
            'inicio_em' => $this->inicioEm,
            'fim_em' => $this->fimEm,
            'dias' => $this->dias,
            'estado' => EstadoVisita::Solicitada->value,
            'sala_id' => $this->salaId,
            'organizacoes' => $this->organizacoes,
            'organizacoes_texto' => $this->organizacoesTexto,
            'objetivo_id' => $this->objetivoId,
            'objetivo_texto' => $this->objetivoId === self::NAO_ESTA_NA_LISTA ? $this->objetivoTexto : null,
            'tipo_solicitacao_id' => $tipoSolicitacao,
            'registrado_por' => $conta?->id,
            'procedencia' => $this->procedencia,
            'area_interesse_id' => $this->areaInteresseId,
            'laboratorios' => $this->laboratorios,
            'projeto' => $this->projeto,
            'iniciativa' => $this->iniciativa,
            'ciente_em' => $cienteEm,
        ] + $this->linhasParaDados() + $this->quem->paraColunas() + $this->apoio->paraColunas($contabeisPelaLista));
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
