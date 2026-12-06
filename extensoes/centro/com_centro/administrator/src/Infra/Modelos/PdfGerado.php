<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * O PDF gerado no site como um arquivo do envio (RN-155): passa pelos mesmos limites e pela mesma guarda dos anexos.
 * O pedido guarda uma cópia; o original fica com o documento gerado, para "Ver" e "Corrigir".
 */
final class PdfGerado implements DocumentoDoEnvio
{
    public function __construct(private readonly string $caminho, private readonly string $nome)
    {
    }

    public function enviada(): bool
    {
        return true;
    }

    public function falhou(): bool
    {
        return !is_file($this->caminho);
    }

    public function grandeDemais(): bool
    {
        return false;
    }

    public function nomeOriginal(): string
    {
        return mb_substr(trim((string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', ' ', $this->nome)), 0, 255);
    }

    public function bytes(): int
    {
        return (int) filesize($this->caminho);
    }

    public function tipoReal(): ?string
    {
        $tipo = (new \finfo(FILEINFO_MIME_TYPE))->file($this->caminho);

        return $tipo === false ? null : $tipo;
    }

    public function gravarEm(string $caminho): void
    {
        if (!copy($this->caminho, $caminho)) {
            throw new RuntimeException('Falha ao guardar o documento gerado.');
        }
    }
}
