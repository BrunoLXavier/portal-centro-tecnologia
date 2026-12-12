<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\DadosParaViagem;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/**
 * A seção "Dados para viagem" de Minha conta (tela 7 do mockup da fase 5, RN-113): os dados aparecem inteiros só
 * para a dona da conta, que grava ou apaga. Sem a chave da cifra, a seção avisa e não mostra o formulário.
 */
final class SecaoDadosDeViagem
{
    public const ESTADO = 'com_centro.dadosviagem.erros';

    private const TIPOS = ['nascimento' => 'date', 'passaporte_validade' => 'date'];

    public static function html(int $contaId): string
    {
        $aplicacao = Factory::getApplication();
        $aplicacao->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
        $servico = CentroComponent::instancia()->administrativo()->dadosDeViagem();
        $titulo = '<h2 class="mt-4">' . Text::_('COM_CENTRO_VIAGEM_TITULO') . '</h2>';
        if (!$servico->disponivel()) {
            return $titulo . '<p>' . Text::_('COM_CENTRO_VIAGEM_FORA_DO_AR') . '</p>';
        }
        $dados = $servico->ler($contaId) ?? DadosParaViagem::doFormulario([]);
        $erros = $aplicacao instanceof CMSApplication ? (array) $aplicacao->getUserState(self::ESTADO, []) : [];
        if ($aplicacao instanceof CMSApplication) {
            $aplicacao->setUserState(self::ESTADO, null);
        }
        $campos = '';
        foreach (DadosParaViagem::CAMPOS as $campo) {
            $campos .= self::campo($campo, $dados->valor($campo), (string) ($erros[$campo] ?? ''));
        }
        $acao = Route::_('index.php?option=com_centro&task=dadosviagem.salvar');

        return $titulo . '<p class="small">' . Text::_('COM_CENTRO_VIAGEM_PARA_QUE') . '</p>'
            . '<form action="' . $acao . '" method="post" class="card card-body" autocomplete="off">' . $campos
            . '<div class="d-flex flex-wrap gap-2"><button type="submit" class="btn btn-primary">'
            . Text::_('COM_CENTRO_VIAGEM_SALVAR') . '</button><button type="submit" class="btn btn-outline-danger"'
            . ' formaction="' . Route::_('index.php?option=com_centro&task=dadosviagem.apagar') . '">'
            . Text::_('COM_CENTRO_VIAGEM_APAGAR') . '</button></div>' . HTMLHelper::_('form.token') . '</form>';
    }

    private static function campo(string $campo, string $valor, string $erro): string
    {
        $id = 'viagem_' . $campo;

        return '<div class="control-group"><label for="' . $id . '">'
            . Text::_('COM_CENTRO_VIAGEM_' . strtoupper($campo)) . '</label><input class="form-control'
            . ($erro === '' ? '' : ' is-invalid') . '" type="' . (self::TIPOS[$campo] ?? 'text') . '" id="' . $id
            . '" name="viagem[' . $campo . ']" value="' . htmlspecialchars($valor) . '" maxlength="255" '
            . DadoPessoal::ATRIBUTO . '>'
            . ($erro === '' ? '' : '<div class="invalid-feedback d-block">' . htmlspecialchars($erro) . '</div>')
            . '</div>';
    }
}
