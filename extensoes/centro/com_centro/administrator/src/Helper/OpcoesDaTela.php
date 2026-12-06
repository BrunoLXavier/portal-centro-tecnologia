<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * RN-170 (ADR 0012): cada tela tem o botão Opções, que abre um painel lateral com os ajustes do assunto dela. Os
 * campos ficam em forms/opcoes_<assunto>.xml, com os nomes de sempre, e os valores nas opções do com_centro.
 */
final class OpcoesDaTela
{
    public const ASSUNTOS = [
        'visitas', 'manutencao', 'acesso', 'visitantes', 'administrativo', 'noticias', 'formularios',
    ];

    public const ARQUIVOS = JPATH_ADMINISTRATOR . '/components/com_centro/forms/opcoes_';

    /** Só quem tem a permissão de opções (core.options) vê o botão e grava. */
    public static function pode(): bool
    {
        return (bool) Factory::getApplication()->getIdentity()?->authorise('core.options', 'com_centro');
    }

    public static function botao(): void
    {
        if (self::pode()) {
            ToolbarHelper::link('#centro-opcoes', 'COM_CENTRO_OPCOES_DA_TELA', 'options');
        }
    }

    /** O painel lateral (layouts/centro/opcoes-da-tela.php), depois do formulário da tela. */
    public static function painel(string $assunto): string
    {
        if (!self::pode()) {
            return '';
        }
        $aplicacao = Factory::getApplication();
        if ($aplicacao instanceof CMSApplication) {
            $aplicacao->getDocument()->getWebAssetManager()->useScript('form.validate')
                ->registerAndUseScript('com_centro.opcoes', 'com_centro/opcoes-da-tela.js', [], ['defer' => true]);
        }
        $formulario = self::formulario($assunto);
        $formulario->bind(ComponentHelper::getParams('com_centro')->toArray());

        return LayoutHelper::render(
            'centro.opcoes-da-tela',
            ['assunto' => $assunto, 'formulario' => $formulario, 'volta' => Uri::getInstance()->toString()],
            JPATH_ADMINISTRATOR . '/components/com_centro/layouts'
        );
    }

    public static function formulario(string $assunto): Form
    {
        $formulario = new Form('com_centro.opcoes_' . $assunto, ['control' => 'jform']);
        $formulario->loadFile(self::ARQUIVOS . $assunto . '.xml');

        return $formulario;
    }

    /**
     * Grava só as chaves do assunto e mantém as outras. Caixa múltipla sem nada marcado não vem no envio: grava a
     * lista vazia, como a tela de opções do Joomla fazia.
     *
     * @param array<string, mixed> $dados já filtrados e validados pelo formulário
     */
    public static function valores(Form $formulario, array $dados, Registry $opcoes): Registry
    {
        foreach ($formulario->getXml()->xpath('//field') ?: [] as $campo) {
            $nome = (string) $campo['name'];
            $lista = (string) $campo['multiple'] === 'true' || (string) $campo['type'] === 'checkboxes';
            $opcoes->set($nome, $dados[$nome] ?? ($lista ? [] : ''));
        }

        return $opcoes;
    }
}
