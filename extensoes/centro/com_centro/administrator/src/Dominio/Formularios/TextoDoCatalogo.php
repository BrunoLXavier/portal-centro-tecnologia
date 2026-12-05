<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/**
 * Um texto que a administração muda (RN-121). O padrão é a chave de idioma de hoje (nula: a página não tinha o texto);
 * os marcadores substituem, na ordem, os %d e %s dela (RN-122). Com $email, é o assunto ou o texto desse e-mail.
 */
final readonly class TextoDoCatalogo
{
    /** @param list<string> $marcadores sem as chaves, como "prazo_dias" */
    public function __construct(
        public string $chave,
        public string $nome,
        public ?string $chaveDeIdioma,
        public array $marcadores = [],
        public bool $linkObrigatorio = false,
        public bool $longo = false,
        public ?string $email = null,
    ) {
    }
}
