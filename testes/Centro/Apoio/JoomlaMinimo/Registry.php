<?php

// Só o que o ConfigurarBarraDoPainel usa do Joomla, para testá-lo sem o Joomla (os testes rodam em PHP puro).
// Fica fora do phpstan, que lê as classes de verdade em /joomla.

declare(strict_types=1);

namespace Joomla\Registry;

if (!class_exists(Registry::class)) {
    final class Registry
    {
        /** @var array<string, mixed> */
        private array $dados;

        public function __construct(?string $json = null)
        {
            $this->dados = (array) json_decode((string) $json, true);
        }

        public function get(string $chave, mixed $padrao = null): mixed
        {
            return $this->dados[$chave] ?? $padrao;
        }
    }
}
