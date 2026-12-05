<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

\defined('_JEXEC') or die;

/** As opções de correio do Joomla que o centro:configurar grava, lidas do ambiente do contêiner. */
final class CorreioDoAmbiente
{
    /**
     * O correio dos avisos vem do ambiente, fora do repositório (ADR 0006): sem servidor, o envio fica desligado. Com
     * CENTRO_SMTP_USUARIO, liga a autenticação (RF-64); a senha vai à parte, em senha().
     *
     * @return list<string>
     */
    public static function opcoes(): array
    {
        $servidor = trim((string) getenv('CENTRO_SMTP_HOST'));
        if ($servidor === '') {
            return ['mailonline=false'];
        }
        $usuario = trim((string) getenv('CENTRO_SMTP_USUARIO'));
        $seguranca = trim((string) getenv('CENTRO_SMTP_SEGURANCA'));

        return [
            'mailonline=true',
            'mailer=smtp',
            'smtphost=' . $servidor,
            'smtpport=' . (int) (getenv('CENTRO_SMTP_PORTA') ?: 25),
            'smtpauth=' . ($usuario === '' ? 'false' : 'true'),
            'smtpuser=' . $usuario,
            'smtpsecure=' . (in_array($seguranca, ['tls', 'ssl'], true) ? $seguranca : 'none'),
            'mailfrom=' . trim((string) getenv('CENTRO_EMAIL_REMETENTE')),
            'fromname=Site do Centro de Tecnologia',
        ];
    }

    /** RF-64: a senha só vale com usuário; sem ele, a senha gravada fica vazia. */
    public static function senha(): string
    {
        return trim((string) getenv('CENTRO_SMTP_USUARIO')) === '' ? '' : (string) getenv('CENTRO_SMTP_SENHA');
    }
}
