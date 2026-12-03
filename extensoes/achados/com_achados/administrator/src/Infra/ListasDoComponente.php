<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Infra;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\Listas;
use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Dominio\TipoMarcacao;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Nomes das listas protegidas: o que a administração escreveu nas opções (abas Estados e Tipos de marcação) ou,
 * em branco, o texto do idioma da pessoa (pt-BR, en-GB, es-ES).
 */
final class ListasDoComponente implements Listas
{
    private static bool $idiomaCarregado = false;

    public function nomeDoEstado(EstadoAchado $estado): string
    {
        return $this->nome('estado_' . $estado->value, 'COM_ACHADOS_ESTADO_' . strtoupper($estado->value));
    }

    public function nomeDoTipo(TipoMarcacao $tipo): string
    {
        return $this->nome('tipo_' . $tipo->value, 'COM_ACHADOS_TIPO_' . strtoupper($tipo->value));
    }

    private function nome(string $opcao, string $chave): string
    {
        $escrito = trim((string) ComponentHelper::getParams('com_achados')->get($opcao, ''));
        if ($escrito === '' && !self::$idiomaCarregado) {
            // Fora do componente (o botão em qualquer tela), o idioma do com_achados não vem carregado.
            $idioma = Factory::getApplication()->getLanguage();
            $idioma->load('com_achados', JPATH_ADMINISTRATOR . '/components/com_achados');
            self::$idiomaCarregado = true;
        }

        return $escrito !== '' ? $escrito : Text::_($chave);
    }
}
