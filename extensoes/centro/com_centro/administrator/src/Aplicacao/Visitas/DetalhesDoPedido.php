<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/** Os campos que vieram do Microsoft Forms (RN-26 a RN-28, RN-48), com os nomes das colunas; vazio vira nulo. */
final readonly class DetalhesDoPedido
{
    /** As listas de escolha múltipla do pedido e o campo de cada uma. */
    public const LISTAS_MULTIPLAS = [
        'laboratorios' => Lista::Laboratorios,
        'publicos' => Lista::PublicosEvento,
        'necessidades' => Lista::NecessidadesEvento,
    ];

    public ?string $procedencia;
    public ?int $areaInteresseId;
    public ?string $projeto;
    public ?string $iniciativa;
    public ?int $pessoas;
    public ?string $placas;
    public ?int $alimentacaoId;
    /** Texto livre dos pedidos de antes da 1.23.0 (RN-137): fica só para mostrar. */
    public ?string $dadosContabeis;
    public ?int $centroCustoId;
    /** Com a lista Centros de custo vazia, o que a pessoa digitou (RN-137). */
    public ?string $centroCustoTexto;
    public ?string $itemContabil;
    public ?string $classeValor;
    public ?string $eventoNome;
    public ?string $eventoDescricao;
    public ?string $eventoCronograma;
    /** Instante da ciência dos prazos (RN-48), em UTC. */
    public ?string $cienteEm;
    /** @var array<string, list<int>> IDs escolhidos por campo de LISTAS_MULTIPLAS */
    public array $escolhas;

    /** @param array<string, mixed> $campos */
    public function __construct(array $campos)
    {
        $this->procedencia = self::textoOuNulo($campos, 'procedencia');
        $this->areaInteresseId = CamposDoFormulario::id($campos, 'area_interesse_id');
        $this->projeto = self::textoOuNulo($campos, 'projeto');
        $this->iniciativa = self::textoOuNulo($campos, 'iniciativa');
        $this->pessoas = CamposDoFormulario::id($campos, 'pessoas');
        $this->placas = self::textoOuNulo($campos, 'placas');
        $this->alimentacaoId = CamposDoFormulario::id($campos, 'alimentacao_id');
        $this->dadosContabeis = self::textoOuNulo($campos, 'dados_contabeis');
        $this->centroCustoId = CamposDoFormulario::id($campos, 'centro_custo_id');
        $this->centroCustoTexto = self::textoOuNulo($campos, 'centro_custo_texto');
        $this->itemContabil = self::textoOuNulo($campos, 'item_contabil');
        $this->classeValor = self::textoOuNulo($campos, 'classe_valor');
        $this->eventoNome = self::textoOuNulo($campos, 'evento_nome');
        $this->eventoDescricao = self::textoOuNulo($campos, 'evento_descricao');
        $this->eventoCronograma = self::textoOuNulo($campos, 'evento_cronograma');
        $this->cienteEm = self::textoOuNulo($campos, 'ciente_em');
        $escolhas = [];
        foreach (array_keys(self::LISTAS_MULTIPLAS) as $campo) {
            $escolhas[$campo] = DadosDaVisita::ids($campos[$campo] ?? []);
        }
        $this->escolhas = $escolhas;
    }

    /** @param array<string, mixed> $campos */
    private static function textoOuNulo(array $campos, string $nome): ?string
    {
        $texto = CamposDoFormulario::texto($campos, $nome);

        return $texto === '' ? null : $texto;
    }
}
