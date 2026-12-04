<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\FotosDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\FotoDaNoticia;
use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use Firjan\Component\Centro\Site\Model\NoticiaModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** Tela 7: recebe a notícia, com o token CSRF do Joomla, de quem entrou ou não (RN-30). */
final class NoticiaController extends BaseController
{
    public function enviar(): void
    {
        $this->checkToken();
        $modelo = $this->getModel('Noticia', 'Site');
        if (!$modelo instanceof NoticiaModel) {
            throw new RuntimeException('Modelo da notícia ausente.');
        }
        $bruto = $this->input->post->get('jform', [], 'array');
        $dados = is_array($bruto) ? $bruto : [];
        $arquivos = (array) $this->input->files->get('jform', [], 'raw');
        $noticia = new NoticiaEnviada($dados);
        $fotos = new FotosDoEnvio(
            new FotoDaNoticia((array) ($arquivos['foto'] ?? [])),
            array_values(array_map(
                static fn (mixed $arquivo): FotoDaNoticia => new FotoDaNoticia((array) $arquivo),
                (array) ($arquivos['mais_fotos'] ?? [])
            ))
        );
        $resultado = CentroComponent::instancia()->enviarNoticia()->executar(
            $noticia,
            $fotos,
            $this->conta(),
            $this->chaveDoEnvio()
        );
        if ($resultado->foiEnviado()) {
            $this->aplicacao()->setUserState(NoticiaModel::ESTADO_FORMULARIO, null);
            $resumo = $modelo->resumo($noticia, $fotos->algumaEnviada());
            $this->aplicacao()->setUserState(NoticiaModel::ESTADO_ENVIADO, $resumo);
            $this->setRedirect(Route::_('index.php?option=com_centro&view=noticia&layout=enviado', false));

            return;
        }
        if ($resultado->foiBloqueado()) {
            $this->app->enqueueMessage(Text::_('COM_CENTRO_PEDIDO_BLOQUEADO'), 'warning');
        } else {
            $this->app->enqueueMessage(Text::_('COM_CENTRO_PEDIDO_REVISE'), 'error');
        }
        // A foto não volta: o navegador não deixa preencher o arquivo de novo.
        unset($dados[NoticiaEnviada::ARMADILHA]);
        $this->aplicacao()->setUserState(
            NoticiaModel::ESTADO_FORMULARIO,
            ['dados' => $dados, 'erros' => $resultado->erros]
        );
        $this->setRedirect(Route::_('index.php?option=com_centro&view=noticia', false));
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException('O envio só vale no site.');
        }

        return $this->app;
    }

    private function conta(): ?Conta
    {
        $usuario = $this->app->getIdentity();

        return $usuario === null || $usuario->guest ? null : new Conta((int) $usuario->id);
    }

    /** Mesma chave do pedido de visita: IP somado ao cookie do navegador, embaralhados (RN-38). */
    private function chaveDoEnvio(): string
    {
        return ChaveDoEnvio::calcular(
            $this->input->server->getString('REMOTE_ADDR', ''),
            $this->input->cookie->getString(ChaveDoEnvio::COOKIE, ''),
            (string) $this->app->get('secret')
        );
    }
}
