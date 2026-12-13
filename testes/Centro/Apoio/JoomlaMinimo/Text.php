<?php

// Só o que os helpers do site usam dos textos do Joomla, para testá-los sem o Joomla: devolve a própria chave.
// Fica fora do phpstan, que lê as classes de verdade em /joomla.

declare(strict_types=1);

namespace Joomla\CMS\Language;

if (!class_exists(Text::class)) {
    class Text
    {
        /** @return string */
        public static function _($chave)
        {
            return (string) $chave;
        }

        /** @return string */
        public static function plural($chave, ...$valores)
        {
            return (string) $chave;
        }

        /** @return void */
        public static function script($chave)
        {
        }
    }
}
