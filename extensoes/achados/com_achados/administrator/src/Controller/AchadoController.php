<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Controller;

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Dominio\RegistroInvalido;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use DateTimeImmutable;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** Tela 17: a administração responde ao autor e muda o estado, com comentário opcional (RN-ACH-07 a 09). */
final class AchadoController extends BaseController
{
    use RegistroPeloNavegador;

    public function responder(): void
    {
        $this->agir(function (int $id, int $usuario): void {
            $texto = $this->input->getString('comentario', '');
            AchadosComponent::instancia()->comentar()->executar($id, $usuario, $texto, new DateTimeImmutable());
        }, 'COM_ACHADOS_RESPOSTA_ENVIADA');
    }

    public function mudarestado(): void
    {
        $this->agir(function (int $id, int $usuario): void {
            $destino = EstadoAchado::tryFrom($this->input->getCmd('estado', ''))
                ?? throw new RegistroInvalido('estado');
            $comentario = $this->input->getString('comentario_estado', '');
            AchadosComponent::instancia()->mudarEstado()
                ->executar($id, $destino, $usuario, $comentario, new DateTimeImmutable());
        }, 'COM_ACHADOS_ESTADO_MUDADO');
    }

    /** @param callable(int, int): void $acao */
    private function agir(callable $acao, string $sucesso): void
    {
        $this->checkToken();
        $id = $this->input->getInt('id');
        $usuario = $this->app->getIdentity();
        if ($usuario === null || !$usuario->authorise('achados.gerir', 'com_achados')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        try {
            $acao($id, (int) $usuario->id);
            $this->setMessage(Text::_($sucesso));
        } catch (RegistroInvalido $erro) {
            $this->setMessage(Text::_('COM_ACHADOS_ERRO_' . strtoupper($erro->getMessage())), 'error');
        }
        $this->setRedirect(Route::_('index.php?option=com_achados&view=achado&id=' . $id, false));
    }
}
