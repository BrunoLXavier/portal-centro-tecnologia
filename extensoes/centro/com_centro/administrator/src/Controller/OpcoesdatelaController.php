<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Table\Extension;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-170: o painel Opções de uma tela grava só as chaves do assunto dela nas opções do com_centro, com a mesma
 * conferência da tela de opções do Joomla (filtro e validação do formulário), e volta à tela.
 */
final class OpcoesdatelaController extends BaseController
{
    public function salvar(): void
    {
        $this->checkToken();
        $assunto = $this->input->getCmd('assunto', '');
        if (!in_array($assunto, OpcoesDaTela::ASSUNTOS, true)) {
            throw new RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }
        if (!OpcoesDaTela::pode()) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $volta = (string) base64_decode($this->input->getBase64('volta', ''), true);
        $this->setRedirect($volta !== '' && Uri::isInternal($volta) ? $volta : 'index.php?option=com_centro');
        $formulario = OpcoesDaTela::formulario($assunto);
        $dados = $formulario->filter($this->input->post->get('jform', [], 'array'));
        $erros = OpcoesDaTela::errosPorCampo($formulario, $dados);
        if ($erros !== []) {
            // O painel volta aberto, com o que foi digitado e a mensagem em cada campo recusado.
            $recusado = ['assunto' => $assunto, 'dados' => $dados, 'erros' => $erros];
            if ($this->app instanceof CMSApplication) {
                $this->app->setUserState(OpcoesDaTela::RECUSADO, $recusado);
            }
            $this->app->enqueueMessage(Text::_('COM_CENTRO_OPCOES_DA_TELA_RECUSADAS'), 'error');

            return;
        }
        $extensao = new Extension(Factory::getContainer()->get(DatabaseInterface::class));
        if (!$extensao->load(['type' => 'component', 'element' => 'com_centro'])) {
            throw new RuntimeException('com_centro não encontrado.');
        }
        $extensao->params = OpcoesDaTela::valores($formulario, $dados, new Registry($extensao->params))->toString();
        if (!$extensao->store()) {
            throw new RuntimeException('Não foi possível gravar as opções.');
        }
        Factory::getContainer()->get(CacheControllerFactoryInterface::class)
            ->createCacheController('callback', ['defaultgroup' => '_system'])->clean();
        $this->setMessage(Text::_('COM_CENTRO_OPCOES_DA_TELA_SALVAS'));
    }
}
