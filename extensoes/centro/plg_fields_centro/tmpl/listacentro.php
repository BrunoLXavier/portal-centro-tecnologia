<?php

/** Exibe o nome da opção gravada no campo listacentro. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;

\defined('_JEXEC') or die;

/** @var \stdClass $field */

$opcao = CentroComponent::instancia()->repositorioDeOpcoes()->opcao((int) $field->value);
if ($opcao === null) {
    return;
}
echo htmlspecialchars($opcao->nome, ENT_QUOTES, 'UTF-8');
