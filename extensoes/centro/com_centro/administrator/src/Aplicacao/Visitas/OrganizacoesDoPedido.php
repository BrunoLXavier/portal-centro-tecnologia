<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;

/**
 * As organizações visitantes em linhas (RN-201, altera RN-05 e RN-181): cada linha é uma opção da lista ou um nome
 * digitado ("Outra"), com a procedência própria. A visita conta como internacional se alguma organização for.
 */
final readonly class OrganizacoesDoPedido
{
    public const NACIONAL = 'nacional';
    public const INTERNACIONAL = 'internacional';
    private const PROCEDENCIAS = [self::NACIONAL, self::INTERNACIONAL];

    /**
     * @param list<array{id: ?int, texto: ?string, procedencia: string}> $linhas
     * @param bool $emLinhas veio do formulário em linhas, com a procedência de cada uma
     */
    private function __construct(public array $linhas, public bool $emLinhas)
    {
    }

    /**
     * As linhas como vêm do formulário (organizacao: ID, "outro" ou vazio; texto; procedencia) ou já lidas (id,
     * texto, procedencia). Linha sem organização nem texto é descartada.
     */
    public static function doFormulario(mixed $linhas): self
    {
        $lidas = array_map(
            static fn (mixed $linha): ?array => self::lerLinha(is_array($linha) ? $linha : []),
            is_array($linhas) ? array_values($linhas) : []
        );

        return new self(array_values(array_filter($lidas)), true);
    }

    /**
     * @param array<mixed> $linha
     * @return ?array{id: ?int, texto: ?string, procedencia: string}
     */
    private static function lerLinha(array $linha): ?array
    {
        $escolha = array_key_exists('id', $linha)
            ? ($linha['id'] === null ? RespostaOutro::VALOR : (string) $linha['id'])
            : trim((string) ($linha['organizacao'] ?? ''));
        $id = ctype_digit($escolha) && (int) $escolha > 0 ? (int) $escolha : null;
        $texto = $id === null ? trim((string) ($linha['texto'] ?? '')) : null;
        if ($id === null && $texto === '' && $escolha !== RespostaOutro::VALOR) {
            return null;
        }

        return ['id' => $id, 'texto' => $texto, 'procedencia' => trim((string) ($linha['procedencia'] ?? ''))];
    }

    /**
     * Para quem ainda manda as listas de antes (exemplos do console): todas com a procedência da visita.
     *
     * @param list<int> $ids
     * @param list<string> $textos
     */
    public static function dasListas(array $ids, array $textos, string $procedencia): self
    {
        return new self(array_merge(
            array_map(
                static fn (int $id): array => ['id' => $id, 'texto' => null, 'procedencia' => $procedencia],
                $ids
            ),
            array_map(
                static fn (string $texto): array => ['id' => null, 'texto' => $texto, 'procedencia' => $procedencia],
                $textos
            )
        ), false);
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_unique(array_filter(array_column($this->linhas, 'id'))));
    }

    /** @return list<string> os nomes digitados, que viram sugestões (RN-04) */
    public function textos(): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (array $linha): string => (string) $linha['texto'], $this->linhas),
            static fn (string $texto): bool => $texto !== ''
        )));
    }

    public function temOutraSemNome(): bool
    {
        return in_array('', array_map(
            static fn (array $linha): string => $linha['id'] === null ? (string) $linha['texto'] : '-',
            $this->linhas
        ), true);
    }

    public function procedenciaFaltando(): bool
    {
        return array_filter(
            $this->linhas,
            static fn (array $linha): bool => !in_array($linha['procedencia'], self::PROCEDENCIAS, true)
        ) !== [];
    }

    /** Internacional se alguma for; nacional se todas forem; vazio sem linhas. */
    public function procedencia(): string
    {
        $todas = array_column($this->linhas, 'procedencia');
        if (in_array(self::INTERNACIONAL, $todas, true)) {
            return self::INTERNACIONAL;
        }

        return $todas !== [] && array_unique($todas) === [self::NACIONAL] ? self::NACIONAL : '';
    }
}
