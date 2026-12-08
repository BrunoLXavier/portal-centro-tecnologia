<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

\defined('_JEXEC') or die;

/** O texto do "Outro" como voltou do envio e o erro dele, já em HTML (RN-179). */
final readonly class TextoDoOutro
{
    public function __construct(public string $valor = '', public string $erro = '', public bool $escolhido = false)
    {
    }

    /** Aberto já no servidor quando o envio voltou com "Outro" escolhido: sem JavaScript, o texto aparece. */
    public function aberto(): bool
    {
        return $this->escolhido || $this->valor !== '' || $this->erro !== '';
    }
}
