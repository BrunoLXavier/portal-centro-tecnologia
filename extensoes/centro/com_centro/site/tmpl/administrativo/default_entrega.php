<?php

/** RN-107: o bloco "Entrega e dados contábeis", o mesmo nos tipos que o usam (minha decisão no mockup da fase 5). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\Helper\CamposDoCaminho $campos */
?>
<h3><?php echo Text::_('COM_CENTRO_ADM_ENTREGA_E_CONTABIL'); ?></h3>
<?php echo $campos->opcao('local_entrega', 'COM_CENTRO_ADM_LOCAL_ENTREGA', Lista::LocaisEntrega, true)
    . $campos->opcao('centro_custo', 'COM_CENTRO_ADM_CENTRO_CUSTO', Lista::CentrosCusto)
    . $campos->texto('item_contabil', 'COM_CENTRO_ADM_ITEM_CONTABIL', true, 'maxlength="100"')
    . $campos->texto('classe_valor', 'COM_CENTRO_ADM_CLASSE_VALOR', true, 'maxlength="100"')
    . $campos->area('observacoes', 'COM_CENTRO_ADM_OBSERVACOES', false); ?>
