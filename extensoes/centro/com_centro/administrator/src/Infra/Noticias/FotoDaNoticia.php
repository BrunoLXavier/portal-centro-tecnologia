<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Noticias;

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\FotoDoEnvio;
use Joomla\CMS\Image\Image;
use Joomla\Filesystem\Folder;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Foto enviada com a notícia (tela 7). Aceita JPEG, PNG e WebP até 5 MB; o resto, como a HEIC do iPhone, volta
 * com mensagem clara (ponto de atenção 5, RN-38). Reduzida a até 1600 px de largura antes de gravar (RN-36).
 */
final class FotoDaNoticia implements FotoDoEnvio
{
    private const TAMANHO_MAXIMO = 5 * 1024 * 1024;
    private const TIPOS = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    private const LARGURA_MAXIMA = 1600;
    private const PASTA = 'images/noticias-enviadas';

    /** @param array<string, mixed> $arquivo entrada de $_FILES do campo */
    public function __construct(private readonly array $arquivo)
    {
    }

    public function enviada(): bool
    {
        return ($this->arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    public function bytes(): int
    {
        return (int) ($this->arquivo['size'] ?? 0);
    }

    public function erro(): ?string
    {
        $erro = $this->arquivo['error'] ?? UPLOAD_ERR_NO_FILE;
        $grande = $this->bytes() > self::TAMANHO_MAXIMO;
        if ($grande || in_array($erro, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return self::GRANDE;
        }
        if ($erro !== UPLOAD_ERR_OK) {
            return self::FALHOU;
        }

        return $this->tipo() === null ? self::FORMATO : null;
    }

    public function gravar(): string
    {
        $tipo = $this->tipo() ?? throw new RuntimeException('Formato de foto não aceito.');
        $imagem = new Image((string) $this->arquivo['tmp_name']);
        if ($imagem->getWidth() > self::LARGURA_MAXIMA) {
            $altura = (int) round($imagem->getHeight() * self::LARGURA_MAXIMA / $imagem->getWidth());
            $imagem = $imagem->resize(self::LARGURA_MAXIMA, $altura, true);
        }
        $pasta = self::PASTA . '/' . date('Y-m');
        Folder::create(JPATH_ROOT . '/' . $pasta);
        $caminho = $pasta . '/' . bin2hex(random_bytes(8)) . '.' . self::TIPOS[$tipo];
        if (!$imagem->toFile(JPATH_ROOT . '/' . $caminho, $tipo, ['quality' => 82])) {
            throw new RuntimeException('Falha ao gravar a foto.');
        }

        return $caminho;
    }

    /** Pelo conteúdo do arquivo, não pelo nome nem pelo tipo que o navegador informa. */
    private function tipo(): ?int
    {
        $dados = @getimagesize((string) ($this->arquivo['tmp_name'] ?? ''));
        $tipo = $dados === false ? null : $dados[2];

        return isset(self::TIPOS[$tipo]) ? $tipo : null;
    }
}
