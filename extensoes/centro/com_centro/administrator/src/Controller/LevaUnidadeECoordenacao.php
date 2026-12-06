<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

\defined('_JEXEC') or die;

/**
 * RN-165: "Nova coordenação nesta unidade", "Novo gestor da unidade" e "Novo gestor aqui" levam a unidade e a
 * coordenação até a ficha, que nasce preenchida com elas.
 */
trait LevaUnidadeECoordenacao
{
    /**
     * @param int|null $recordId
     * @param string $urlVar
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id'): string
    {
        $complemento = parent::getRedirectToItemAppend($recordId, $urlVar);
        foreach (['unidade_id', 'coordenacao_id'] as $campo) {
            $valor = $this->input->getInt($campo);
            if ($valor > 0) {
                $complemento .= '&' . $campo . '=' . $valor;
            }
        }

        return $complemento;
    }
}
