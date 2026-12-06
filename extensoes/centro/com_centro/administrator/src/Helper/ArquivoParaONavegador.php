<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\Application\CMSApplication;

\defined('_JEXEC') or die;

/** Manda um Word ou PDF dos modelos ao navegador e encerra a resposta (RF-74, RN-156): baixado ou aberto na aba. */
final class ArquivoParaONavegador
{
    public const WORD = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    public const PDF = 'application/pdf';

    /** @param string $conteudo os bytes, ou o caminho do arquivo com $ehCaminho */
    public static function enviar(
        CMSApplication $app,
        string $conteudo,
        string $tipo,
        string $nome,
        bool $ehCaminho = false,
    ): void {
        $extensao = $tipo === self::PDF ? '.pdf' : '.docx';
        $arquivo = rawurlencode(self::nomeDoArquivo($nome) . $extensao);
        $modo = $tipo === self::PDF ? 'inline' : 'attachment';
        $app->setHeader('Content-Type', $tipo, true);
        $app->setHeader('Content-Length', (string) ($ehCaminho ? filesize($conteudo) : strlen($conteudo)), true);
        $app->setHeader('Content-Disposition', "{$modo}; filename*=UTF-8''{$arquivo}", true);
        $app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $app->setHeader('Cache-Control', 'private, no-store', true);
        $app->sendHeaders();
        $ehCaminho ? readfile($conteudo) : print $conteudo;
        $app->close();
    }

    /** O nome do modelo vira nome de arquivo: sem barras nem sinais que o sistema recusa. */
    public static function nomeDoArquivo(string $nome): string
    {
        $limpo = trim((string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', ' ', $nome));

        return $limpo === '' ? 'documento' : mb_substr($limpo, 0, 120);
    }
}
