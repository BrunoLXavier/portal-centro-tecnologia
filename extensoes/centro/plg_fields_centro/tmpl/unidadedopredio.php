<?php

/** Exibe o nome da unidade gravada no campo unidadedopredio do perfil (RN-95); "Outra" não aparece sozinha. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;

\defined('_JEXEC') or die;

/** @var \stdClass $field */

foreach (CentroComponent::instancia()->unidadesDoPredio() as $unidade) {
    if ($unidade->id === (int) $field->value) {
        echo htmlspecialchars($unidade->nome, ENT_QUOTES, 'UTF-8');
    }
}
