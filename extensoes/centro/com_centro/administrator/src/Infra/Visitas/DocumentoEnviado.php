<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use RuntimeException;

\defined('_JEXEC') or die;

/** Um arquivo de $_FILES no pedido de evento (RN-49). O tipo vem do conteúdo, pelo finfo. */
final class DocumentoEnviado implements DocumentoDoEnvio
{
    /** @param array<string, mixed> $arquivo uma entrada de $_FILES, já separada por arquivo */
    public function __construct(private readonly array $arquivo)
    {
    }

    public function enviada(): bool
    {
        return ($this->arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    public function falhou(): bool
    {
        return ($this->arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK;
    }

    public function grandeDemais(): bool
    {
        return in_array($this->arquivo['error'] ?? UPLOAD_ERR_OK, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
    }

    public function nomeOriginal(): string
    {
        $nome = basename(strtr((string) ($this->arquivo['name'] ?? ''), ['\\' => '/']));

        return mb_substr($nome === '' ? 'documento' : $nome, 0, 255);
    }

    public function bytes(): int
    {
        return (int) ($this->arquivo['size'] ?? 0);
    }

    public function tipoReal(): ?string
    {
        $caminho = (string) ($this->arquivo['tmp_name'] ?? '');
        if ($caminho === '' || !is_file($caminho)) {
            return null;
        }
        $tipo = (new \finfo(FILEINFO_MIME_TYPE))->file($caminho);

        return $tipo === false ? null : $tipo;
    }

    public function gravarEm(string $caminho): void
    {
        $origem = (string) ($this->arquivo['tmp_name'] ?? '');
        $gravou = is_uploaded_file($origem) ? move_uploaded_file($origem, $caminho) : copy($origem, $caminho);
        if (!$gravou) {
            throw new RuntimeException('Falha ao guardar o documento.');
        }
    }

    /**
     * Um por arquivo, venha o campo múltiplo já separado (como o Joomla entrega) ou por propriedade (name[], size[]…,
     * como o $_FILES do PHP).
     *
     * @param array<mixed> $campo
     * @return list<self>
     */
    public static function doCampo(array $campo): array
    {
        if (array_is_list($campo)) {
            return array_map(static fn (mixed $arquivo): self => new self((array) $arquivo), $campo);
        }
        $nomes = $campo['name'] ?? [];
        if (!is_array($nomes)) {
            return [new self($campo)];
        }
        $documentos = [];
        foreach (array_keys($nomes) as $indice) {
            $documentos[] = new self(array_map(
                static fn (mixed $valores): mixed => is_array($valores) ? ($valores[$indice] ?? null) : null,
                $campo
            ));
        }

        return $documentos;
    }
}
