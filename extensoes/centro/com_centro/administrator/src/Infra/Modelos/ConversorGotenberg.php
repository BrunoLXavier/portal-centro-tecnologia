<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ConversaoFalhou;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ConversorDePdf;
use Joomla\CMS\Cache\CacheController;
use Joomla\Http\Http;
use Throwable;

/** Chama o Gotenberg pela rede do Docker (RF-75, ADR 0011); sem endereço, fica fora do ar (RN-159). */
final class ConversorGotenberg implements ConversorDePdf
{
    public const VARIAVEL = 'CENTRO_CONVERSOR_URL';
    private const PRAZO_CONVERSAO = 30;
    private const PRAZO_SAUDE = 2;
    private const CHAVE_DO_CACHE = 'saude';

    private readonly string $url;

    public function __construct(
        string $url,
        private readonly Http $http,
        private readonly CacheController $cache,
    ) {
        $this->url = rtrim(trim($url), '/');
    }

    public function disponivel(): bool
    {
        if ($this->url === '') {
            return false;
        }
        $guardado = $this->cache->get(self::CHAVE_DO_CACHE);
        if ($guardado === '1' || $guardado === '0') {
            return $guardado === '1';
        }
        $responde = $this->responde();
        $this->cache->store($responde ? '1' : '0', self::CHAVE_DO_CACHE);

        return $responde;
    }

    public function converter(string $caminhoDocx): string
    {
        if ($this->url === '') {
            throw new ConversaoFalhou('Conversor sem endereço.');
        }
        $limite = '----centro' . bin2hex(random_bytes(12));
        $corpo = '--' . $limite . "\r\n"
            . 'Content-Disposition: form-data; name="files"; filename="documento.docx"' . "\r\n"
            . 'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document' . "\r\n\r\n"
            . (string) file_get_contents($caminhoDocx) . "\r\n"
            . '--' . $limite . "--\r\n";
        try {
            $resposta = $this->http->post(
                $this->url . '/forms/libreoffice/convert',
                $corpo,
                ['Content-Type' => 'multipart/form-data; boundary=' . $limite],
                self::PRAZO_CONVERSAO
            );
        } catch (Throwable $erro) {
            throw new ConversaoFalhou('O conversor não respondeu.', 0, $erro);
        }
        $pdf = (string) $resposta->getBody();
        if ($resposta->getStatusCode() !== 200 || !str_starts_with($pdf, '%PDF')) {
            throw new ConversaoFalhou('O conversor recusou o documento (' . $resposta->getStatusCode() . ').');
        }

        return $pdf;
    }

    private function responde(): bool
    {
        try {
            return $this->http->get($this->url . '/health', [], self::PRAZO_SAUDE)->getStatusCode() === 200;
        } catch (Throwable) {
            return false;
        }
    }
}
