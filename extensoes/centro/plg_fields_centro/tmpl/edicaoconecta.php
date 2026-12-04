<?php

/** Exibe a edição gravada no campo edicaoconecta como "Janeiro de 2027". */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;

\defined('_JEXEC') or die;

/** @var \stdClass $field */

$edicao = CentroComponent::instancia()->edicoes()->edicao((int) $field->value);
if ($edicao === null) {
    return;
}
echo htmlspecialchars(EdicoesDaConecta::rotulo($edicao), ENT_QUOTES, 'UTF-8');
