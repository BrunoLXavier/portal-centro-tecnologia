<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Infra;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\ArmazemDeImagens;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Capturas numa pasta fora da raiz pública (padrão /var/www/achados-capturas). Só saem pela tarefa
 * captura.exibir, que confere a permissão (RN-ACH-12).
 */
final class ArmazemEmPasta implements ArmazemDeImagens
{
    public function __construct(private readonly string $pasta)
    {
    }

    public function gravar(int $achadoId, string $conteudo, string $extensao): string
    {
        if (!is_dir($this->pasta) && !mkdir($this->pasta, 0750, true) && !is_dir($this->pasta)) {
            throw new RuntimeException('Não foi possível criar a pasta das capturas.');
        }
        $nome = $achadoId . '-' . bin2hex(random_bytes(8)) . '.' . $extensao;
        if (file_put_contents($this->caminho($nome), $conteudo) === false) {
            throw new RuntimeException('Não foi possível gravar a captura.');
        }

        return $nome;
    }

    public function ler(string $nome): ?string
    {
        $caminho = $this->caminho($nome);
        $conteudo = is_file($caminho) ? file_get_contents($caminho) : false;

        return $conteudo === false ? null : $conteudo;
    }

    public function apagar(string $nome): void
    {
        $caminho = $this->caminho($nome);
        if (is_file($caminho)) {
            unlink($caminho);
        }
    }

    /** O nome vem do banco, mas nunca sai da pasta: só o nome do arquivo, sem caminho. */
    private function caminho(string $nome): string
    {
        return rtrim($this->pasta, '/') . '/' . basename($nome);
    }
}
