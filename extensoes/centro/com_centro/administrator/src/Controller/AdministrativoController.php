<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\AnexoGuardado;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegraDosAnexos;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-109, RN-110 e RF-61 (tela 10 do mockup da fase 5): muda o estado de um pedido administrativo e entrega os
 * anexos com o nome "Adm-nº-campo-ordem", só a quem gere o administrativo, com o token CSRF do Joomla.
 */
final class AdministrativoController extends BaseController
{
    public function mudar(): void
    {
        $this->checkToken();
        $this->exigir();
        $numero = $this->input->getInt('id', 0);
        $erro = CentroComponent::instancia()->administrativo()->mudarEstado()->executar(
            $numero,
            $this->input->getCmd('estado', ''),
            $this->input->getString('texto', '')
        );
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=administrativo&id=' . $numero, false),
            $erro ?? Text::_('COM_CENTRO_MANUTENCAO_ESTADO_GRAVADO'),
            $erro === null ? 'message' : 'error'
        );
    }

    public function anexo(): void
    {
        $this->checkToken('get');
        $this->exigir();
        $arquivos = CentroComponent::instancia()->administrativo()->guarda()->arquivos;
        $anexo = $arquivos->abrir($this->input->getInt('id', 0));
        $caminho = $anexo === null ? '' : $arquivos->caminho($anexo);
        if ($anexo === null || !is_file($caminho) || !$this->app instanceof CMSApplication) {
            throw new RuntimeException(Text::_('COM_CENTRO_DOCUMENTO_NAO_ENCONTRADO'), 404);
        }
        $nome = rawurlencode(self::nomePadrao($anexo, $arquivos->doPedido($anexo->administrativoId)));
        $this->app->setHeader('Content-Type', $anexo->tipo, true);
        $this->app->setHeader('Content-Length', (string) filesize($caminho), true);
        $this->app->setHeader('Content-Disposition', "attachment; filename*=UTF-8''{$nome}", true);
        $this->app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        readfile($caminho);
        $this->app->close();
    }

    /**
     * Resposta 6A: "Adm-38-obrigatorios-2.pdf", com a ordem do anexo entre os do mesmo campo.
     *
     * @param list<AnexoGuardado> $doPedido
     */
    private static function nomePadrao(AnexoGuardado $anexo, array $doPedido): string
    {
        $mesmoCampo = array_values(array_filter(
            $doPedido,
            static fn (AnexoGuardado $outro): bool => $outro->campo === $anexo->campo
        ));
        $ordem = 1 + (int) array_search(
            $anexo->id,
            array_map(static fn (AnexoGuardado $outro): int => $outro->id, $mesmoCampo),
            true
        );
        $extensao = RegraDosAnexos::TIPOS[$anexo->tipo] ?? 'bin';

        return "Adm-{$anexo->administrativoId}-{$anexo->campo}-{$ordem}.{$extensao}";
    }

    private function exigir(): void
    {
        if (!($this->app->getIdentity()?->authorise('centro.administrativo.gerir', 'com_centro') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
