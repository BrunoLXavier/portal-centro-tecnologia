<?php

// Só o que o PermissoesDasTelas usa do usuário do Joomla, para testá-lo sem o Joomla (os testes rodam em PHP puro).
// Fica fora do phpstan, que lê as classes de verdade em /joomla.

declare(strict_types=1);

namespace Joomla\CMS\User;

if (!class_exists(User::class)) {
    class User
    {
        /** @param list<string> $acoes as ações que o usuário tem */
        public function __construct(private readonly array $acoes = [])
        {
        }

        public function authorise(string $acao, ?string $ativo = null): bool
        {
            return in_array($acao, $this->acoes, true);
        }
    }
}
