<?php

// Só o que o Escolha usa da fábrica do Joomla: sem aplicação web, a seleção não pede os scripts da busca.
// Fica fora do phpstan, que lê as classes de verdade em /joomla.

declare(strict_types=1);

namespace Joomla\CMS;

if (!class_exists(Factory::class)) {
    class Factory
    {
        /** @return object */
        public static function getApplication()
        {
            return new \stdClass();
        }
    }
}
