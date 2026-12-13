<?php

// Só o que o PermissoesDasTelas usa do usuário do Joomla, para testá-lo sem o Joomla (os testes rodam em PHP puro).
// Fica fora do phpstan, que lê as classes de verdade em /joomla.

declare(strict_types=1);

namespace Joomla\CMS\User;

if (!class_exists(User::class)) {
    class User
    {
        /** @return bool */
        public function authorise($action, $assetname = null)
        {
            return false;
        }
    }
}
