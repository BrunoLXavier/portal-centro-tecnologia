<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\OutrosDoEnvio;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/**
 * RN-53: atividade fora do prédio, contada pelo Enviar notícia. Na visita a outra instituição, "nome" é a
 * instituição visitada e não há formato nem participação; na participação em evento, é o nome do evento.
 */
final readonly class AtividadeExterna
{
    public const VISITA = 'visita';
    public const EVENTO = 'evento';

    /** RN-179: as listas do evento que terminam com "Outro". */
    public const OUTROS = [
        'atividade_formato_id' => Lista::FormatosEventoExterno,
        'atividade_participacao_id' => Lista::Participacoes,
    ];

    public string $tipo;
    /** AAAA-MM-DD, como o campo de data do navegador envia. */
    public string $data;
    public string $nome;
    public ?int $formatoId;
    public ?int $participacaoId;
    public string $contatos;
    public string $empresas;
    public OutrosDoEnvio $outros;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->tipo = self::texto($campos, 'atividade_tipo');
        $this->data = self::texto($campos, 'atividade_data');
        $this->nome = self::texto($campos, 'atividade_nome');
        $evento = $this->tipo === self::EVENTO;
        $this->formatoId = $evento ? self::id($campos, 'atividade_formato_id') : null;
        $this->participacaoId = $evento ? self::id($campos, 'atividade_participacao_id') : null;
        $this->contatos = self::texto($campos, 'atividade_contatos');
        $this->empresas = self::texto($campos, 'atividade_empresas');
        $this->outros = OutrosDoEnvio::ler($campos, $evento ? self::OUTROS : []);
    }

    /** @param array<string, mixed> $campos */
    private static function texto(array $campos, string $nome): string
    {
        $valor = $campos[$nome] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    /** @param array<string, mixed> $campos */
    private static function id(array $campos, string $nome): ?int
    {
        $id = (int) self::texto($campos, $nome);

        return $id > 0 ? $id : null;
    }
}
