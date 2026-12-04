<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;

/**
 * Os campos do formulário "Pedir visita" (tela 4) como vêm do site. Organizações: as escolhidas na lista e as
 * digitadas, uma por linha (RN-05). Objetivo vale NAO_ESTA_NA_LISTA quando a pessoa digita o texto (RN-04).
 */
final readonly class PedidoDeVisita
{
    public const NAO_ESTA_NA_LISTA = -1;

    /** Nome do campo escondido que só robôs preenchem (RN-23). */
    public const ARMADILHA = 'site_web';

    public string $data;
    public string $inicio;
    public string $fim;
    public ?int $salaId;
    public ?int $tipoId;
    /** @var list<int> */
    public array $organizacoes;
    /** @var list<string> */
    public array $organizacoesTexto;
    public int $objetivoId;
    public string $objetivoTexto;
    public ?int $unidadeId;
    public string $demandante;
    public ?int $cargoId;
    public string $email;
    public bool $caiuNaArmadilha;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->data = self::dataIso(self::texto($campos, 'data'));
        $this->inicio = self::texto($campos, 'inicio');
        $this->fim = self::texto($campos, 'fim');
        $this->salaId = self::id($campos, 'sala_id');
        $this->tipoId = self::id($campos, 'tipo_id');
        $this->organizacoes = DadosDaVisita::ids($campos['organizacoes'] ?? []);
        $this->organizacoesTexto = DadosDaVisita::linhas($campos['organizacoes_texto'] ?? '');
        $this->objetivoId = self::inteiro($campos, 'objetivo_id');
        $this->objetivoTexto = self::texto($campos, 'objetivo_texto');
        $this->unidadeId = self::id($campos, 'unidade_id');
        $this->demandante = self::texto($campos, 'demandante');
        $this->cargoId = self::id($campos, 'cargo_id');
        $this->email = self::texto($campos, 'email');
        $this->caiuNaArmadilha = self::texto($campos, self::ARMADILHA) !== '';
    }

    /** RN-21: entra como solicitada, com o tipo escolhido (chamado 20) e a conta que pediu, se houver. */
    public function paraDados(?int $tipoSolicitacao, ?Conta $conta): DadosDaVisita
    {
        return new DadosDaVisita([
            'data' => $this->data,
            'inicio' => $this->inicio,
            'fim' => $this->fim,
            'estado' => EstadoVisita::Solicitada->value,
            'sala_id' => $this->salaId,
            'organizacoes' => $this->organizacoes,
            'organizacoes_texto' => $this->organizacoesTexto,
            'objetivo_id' => $this->objetivoId,
            'objetivo_texto' => $this->objetivoId === self::NAO_ESTA_NA_LISTA ? $this->objetivoTexto : null,
            'tipo_solicitacao_id' => $tipoSolicitacao,
            'unidade_id' => $this->unidadeId,
            'demandante' => $this->demandante,
            'cargo_id' => $this->cargoId,
            'email' => $this->email,
            'registrado_por' => $conta?->id,
        ]);
    }

    /** @param array<string, mixed> $campos */
    private static function inteiro(array $campos, string $nome): int
    {
        $valor = $campos[$nome] ?? null;

        return is_numeric($valor) ? (int) $valor : 0;
    }

    /** @param array<string, mixed> $campos */
    private static function id(array $campos, string $nome): ?int
    {
        $id = self::inteiro($campos, $nome);

        return $id > 0 ? $id : null;
    }

    /** O calendário mostra e envia dd/mm/aaaa (chamado 57); por dentro, a data fica em aaaa-mm-dd. */
    private static function dataIso(string $data): string
    {
        return preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $data, $partes) === 1
            ? "{$partes[3]}-{$partes[2]}-{$partes[1]}"
            : $data;
    }

    /** @param array<string, mixed> $campos */
    private static function texto(array $campos, string $nome): string
    {
        $valor = $campos[$nome] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }
}
