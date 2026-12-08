<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Barra do painel no visual do site (RN-189, RF-79, ADR 0015): despublica uma vez os módulos da posição "status" do
 * painel que saem da barra. A marca nas opções do com_centro impede que a próxima configuração desfaça o que a
 * administração republicar no Gerenciador de módulos.
 */
trait ConfigurarBarraDoPainel
{
    private const MARCA_DA_BARRA = 'painel_barra_ajustada';

    /** Tour guiado, versão, mensagens pós-instalação e privadas, idiomas, "Ver o site" em pílula e menu do usuário. */
    private const MODULOS_FORA_DA_BARRA = [
        'mod_guidedtours',
        'mod_version',
        'mod_post_installation_messages',
        'mod_messages',
        'mod_multilangstatus',
        'mod_frontend',
        'mod_user',
    ];

    private function ajustarBarraDoPainel(): void
    {
        $opcoes = new Registry($this->extensao(['type' => 'component', 'element' => 'com_centro'])->params);
        if ((int) $opcoes->get(self::MARCA_DA_BARRA, 0) === 1) {
            return;
        }
        $consulta = $this->banco->getQuery(true)
            ->update($this->banco->quoteName('#__modules'))
            ->set($this->banco->quoteName('published') . ' = 0')
            ->where($this->banco->quoteName('client_id') . ' = 1')
            ->where($this->banco->quoteName('position') . ' = ' . $this->banco->quote('status'))
            ->whereIn($this->banco->quoteName('module'), self::MODULOS_FORA_DA_BARRA, ParameterType::STRING);
        $this->banco->setQuery($consulta)->execute();
        $this->ajustarParametros('com_centro', [self::MARCA_DA_BARRA => 1]);
    }
}
