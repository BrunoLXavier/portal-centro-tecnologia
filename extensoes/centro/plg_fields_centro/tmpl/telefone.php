<?php

/** Exibe o telefone do perfil (RN-131). */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \stdClass $field */

echo htmlspecialchars((string) $field->value, ENT_QUOTES, 'UTF-8');
