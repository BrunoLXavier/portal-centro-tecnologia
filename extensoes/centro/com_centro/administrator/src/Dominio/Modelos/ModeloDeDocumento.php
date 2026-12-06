<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Modelos;

/** O modelo de um campo de arquivo (RN-152, RN-153): o Word, se pede assinatura, se está publicado e os marcadores. */
final readonly class ModeloDeDocumento
{
    /**
     * @param list<Marcador> $marcadores na ordem em que aparecem no Word
     */
    public function __construct(
        public int $id,
        public string $nome,
        public string $formulario,
        public string $campo,
        public string $arquivo,
        public bool $pedeAssinatura,
        public bool $publicado,
        public array $marcadores,
    ) {
    }

    /** RN-153: só com todos os marcadores configurados. */
    public function podePublicar(): bool
    {
        return $this->aConfigurar() === [];
    }

    /** @return list<string> as chaves que ainda não têm nome ou ajuda */
    public function aConfigurar(): array
    {
        return array_values(array_map(
            static fn (Marcador $marcador): string => $marcador->chave,
            array_filter($this->marcadores, static fn (Marcador $marcador): bool => !$marcador->configurado())
        ));
    }

    /**
     * RN-153: o Word novo refaz a lista. Os que continuam mantêm a configuração, os que saíram somem, os novos
     * entram a configurar e despublicam o modelo.
     *
     * @param list<string> $achados as chaves do Word novo, na ordem
     */
    public function comWordNovo(string $arquivo, array $achados): self
    {
        $porChave = [];
        foreach ($this->marcadores as $marcador) {
            $porChave[$marcador->chave] = $marcador;
        }
        $marcadores = [];
        $temNovo = false;
        foreach (array_values(array_unique($achados)) as $ordem => $chave) {
            $temNovo = $temNovo || !isset($porChave[$chave]);
            $marcadores[] = ($porChave[$chave] ?? new Marcador($chave))->naOrdem($ordem);
        }

        return new self(
            $this->id,
            $this->nome,
            $this->formulario,
            $this->campo,
            $arquivo,
            $this->pedeAssinatura,
            $this->publicado && !$temNovo,
            $marcadores
        );
    }

    public function marcador(string $chave): ?Marcador
    {
        foreach ($this->marcadores as $marcador) {
            if ($marcador->chave === $chave) {
                return $marcador;
            }
        }

        return null;
    }
}
