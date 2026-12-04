<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\EnviarOQueFalta;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\PedidoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use Firjan\Component\Centro\Administrator\Infra\Visitas\DocumentoEnviado;
use Firjan\Component\Centro\Site\Model\AdministrativoModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * "Pedido administrativo": recebe o pedido e os anexos de cada campo, com o token CSRF do Joomla, de quem entrou ou
 * não (RN-105). Com erro, as respostas voltam e os anexos precisam ser escolhidos de novo, com aviso (RN-109).
 */
final class AdministrativoController extends BaseController
{
    public function enviar(): void
    {
        $this->checkToken();
        $pedir = CentroComponent::instancia()->administrativo()->pedir();
        $bruto = $this->input->post->get('jform', [], 'array');
        $dados = is_array($bruto) ? $bruto : [];
        $pedido = $pedir->lerPedido($dados);
        $anexos = $this->anexos();
        $conta = $this->conta();
        $resultado = $pedir->executar($pedido, $anexos, $conta, $this->chaveDoEnvio());
        if ($resultado->foiEnviado()) {
            $this->aplicacao()->setUserState(AdministrativoModel::ESTADO_FORMULARIO, null);
            $this->aplicacao()->setUserState(AdministrativoModel::ESTADO_ENVIADO, [
                'numero' => $resultado->id,
                'tipo' => $pedido->tipo?->value,
                'com_conta' => $conta !== null,
            ]);
            $this->setRedirect(Route::_('index.php?option=com_centro&view=administrativo&layout=enviado', false));

            return;
        }
        $this->app->enqueueMessage(
            Text::_($resultado->foiBloqueado() ? 'COM_CENTRO_PEDIDO_BLOQUEADO' : 'COM_CENTRO_PEDIDO_REVISE'),
            $resultado->foiBloqueado() ? 'warning' : 'error'
        );
        unset($dados[PedidoAdministrativo::ARMADILHA]);
        // RN-111: dado sensível não volta pela sessão; a pessoa digita de novo.
        foreach ($pedido->respostas->sensiveis as $campo) {
            unset($dados['caminho'][$campo]);
        }
        $erros = $resultado->erros;
        foreach ($anexos as $campo => $documentos) {
            $escolheu = array_filter($documentos, static fn (DocumentoEnviado $arquivo): bool => $arquivo->enviada());
            if ($escolheu !== [] && !isset($erros['anexos.' . $campo])) {
                $erros['anexos.' . $campo] = Text::_('COM_CENTRO_ADM_ESCOLHA_DE_NOVO');
            }
        }
        $voltar = ['dados' => $dados, 'erros' => $erros];
        $this->aplicacao()->setUserState(AdministrativoModel::ESTADO_FORMULARIO, $voltar);
        $this->setRedirect(Route::_('index.php?option=com_centro&view=administrativo', false));
    }

    /** RN-110: "Enviar o que falta", só para a conta dona do pedido e só em "aguardando correção". */
    public function corrigir(): void
    {
        $this->checkToken();
        $conta = $this->conta();
        if ($conta === null) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $arquivos = (array) $this->input->files->get(EnviarOQueFalta::CAMPO, [], 'raw');
        $erro = CentroComponent::instancia()->administrativo()->enviarOQueFalta()->executar(
            $this->input->post->getInt('numero', 0),
            $conta,
            $this->input->post->getString('comentario', ''),
            DocumentoEnviado::doCampo($arquivos)
        );
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=meusadministrativos', false),
            $erro ?? Text::_('COM_CENTRO_MEUS_ADM_ENVIADO'),
            $erro === null ? 'message' : 'error'
        );
    }

    /** @return array<string, list<DocumentoEnviado>> os arquivos de cada campo de anexo */
    private function anexos(): array
    {
        $arquivos = (array) $this->input->files->get('jform', [], 'raw');
        $anexos = [];
        foreach ((array) ($arquivos['anexos'] ?? []) as $campo => $documentos) {
            if (is_string($campo) && is_array($documentos)) {
                $anexos[$campo] = DocumentoEnviado::doCampo($documentos);
            }
        }

        return $anexos;
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException('O pedido só vale no site.');
        }

        return $this->app;
    }

    private function conta(): ?Conta
    {
        $usuario = $this->app->getIdentity();

        return $usuario === null || $usuario->guest ? null : new Conta((int) $usuario->id);
    }

    /** Mesma chave do pedido de visita: IP somado ao cookie do navegador, embaralhados (RN-23). */
    private function chaveDoEnvio(): string
    {
        return ChaveDoEnvio::calcular(
            $this->input->server->getString('REMOTE_ADDR', ''),
            $this->input->cookie->getString(ChaveDoEnvio::COOKIE, ''),
            (string) $this->app->get('secret')
        );
    }
}
