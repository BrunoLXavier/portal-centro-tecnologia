<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;

/**
 * Os campos de uma visita (6.1) como vêm do formulário: data AAAA-MM-DD e horários HH:MM, no horário local.
 * IDs de opção vazios ou zero viram nulo.
 */
final readonly class DadosDaVisita
{
    public ?int $id;
    public string $data;
    public string $inicio;
    public string $fim;
    public EstadoVisita $estado;
    public ?int $salaId;
    public ?int $organizacaoId;
    public ?string $organizacaoTexto;
    public ?int $objetivoId;
    public ?string $objetivoTexto;
    public ?int $tipoSolicitacaoId;
    public ?int $unidadeId;
    public ?int $motivoId;
    public string $demandante;
    public ?int $cargoId;
    public string $email;
    public string $observacoes;
    public ?int $registradoPor;

    /** @param array<string, mixed> $campos com os nomes das colunas da visita */
    public function __construct(array $campos)
    {
        $this->id = self::id($campos, 'id');
        $this->data = self::texto($campos, 'data');
        $this->inicio = self::texto($campos, 'inicio');
        $this->fim = self::texto($campos, 'fim');
        $this->estado = EstadoVisita::tryFrom(self::texto($campos, 'estado')) ?? EstadoVisita::Solicitada;
        $this->salaId = self::id($campos, 'sala_id');
        $this->organizacaoId = self::id($campos, 'organizacao_id');
        $this->organizacaoTexto = self::textoOuNulo($campos, 'organizacao_texto');
        $this->objetivoId = self::id($campos, 'objetivo_id');
        $this->objetivoTexto = self::textoOuNulo($campos, 'objetivo_texto');
        $this->tipoSolicitacaoId = self::id($campos, 'tipo_solicitacao_id');
        $this->unidadeId = self::id($campos, 'unidade_id');
        $this->motivoId = self::id($campos, 'motivo_id');
        $this->demandante = self::texto($campos, 'demandante');
        $this->cargoId = self::id($campos, 'cargo_id');
        $this->email = self::texto($campos, 'email');
        $this->observacoes = self::texto($campos, 'observacoes');
        $this->registradoPor = self::id($campos, 'registrado_por');
    }

    /** @return ?array{DateTimeImmutable, DateTimeImmutable} início e fim; nulo quando a data ou um horário não se lê */
    public function instantes(): ?array
    {
        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "{$this->data} {$this->inicio}");
        $fim = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "{$this->data} {$this->fim}");
        if ($inicio === false || $fim === false || $inicio->format('Y-m-d') !== $this->data) {
            return null;
        }

        return [$inicio, $fim];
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
