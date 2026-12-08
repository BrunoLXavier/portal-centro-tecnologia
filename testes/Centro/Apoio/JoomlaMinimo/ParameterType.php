<?php

// Só o que o ConfigurarBarraDoPainel usa do Joomla, para testá-lo sem o Joomla (os testes rodam em PHP puro).
// Fica fora do phpstan, que lê as classes de verdade em /joomla.

declare(strict_types=1);

namespace Joomla\Database;

if (!class_exists(ParameterType::class)) {
    final class ParameterType
    {
        public const STRING = 'string';
    }
}
