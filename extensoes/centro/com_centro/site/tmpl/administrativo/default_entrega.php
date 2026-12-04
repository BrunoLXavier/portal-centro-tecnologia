<?php

/** RN-107: o bloco "Entrega e dados contábeis", o mesmo nos tipos que o usam (minha decisão no mockup da fase 5). */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\Helper\CamposDoCaminho $campos */

echo $campos->contabil(true);
