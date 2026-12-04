<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Avisos;

use Closure;
use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisoPorEmail;
use Firjan\Component\Centro\Administrator\Infra\Manutencao\RepositorioDeManutencaoJoomla;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\Mail;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Throwable;

\defined('_JEXEC') or die;

/**
 * Os avisos pelo correio do Joomla (ADR 0006), no padrão das telas 11 e 12 do mockup da fase 2. Os avisos saem
 * só de pedidos feitos no site, então os textos ficam no idioma do site. Sem nome nem descrição de quem pediu.
 */
final class AvisoPeloJoomla implements AvisoPorEmail
{
    /** @param Closure(DateTimeImmutable, DateTimeImmutable): string $periodo o período por extenso, como na agenda */
    public function __construct(
        private readonly DatabaseInterface $banco,
        private readonly MailerFactoryInterface $correio,
        private readonly Closure $periodo,
    ) {
    }

    public function pedidoDeManutencao(int $numero, string $para): void
    {
        $pedido = $this->linha(
            $this->banco->getQuery(true)
                ->select(['m.tipo', 'm.prioridade', 'm.criado_em', 'COALESCE(u.nome, m.unidade_nome) AS unidade'])
                ->from($this->banco->quoteName(RepositorioDeManutencaoJoomla::TABELA, 'm'))
                ->join('LEFT', $this->banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = m.unidade_id')
                ->where('m.id = :id')
                ->bind(':id', $numero, ParameterType::INTEGER)
        );
        if ($pedido === null) {
            return;
        }
        $prioridade = 'COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE_' . strtoupper((string) $pedido->prioridade);
        $tipo = Text::_('COM_CENTRO_SITE_MANUTENCAO_TIPO_' . strtoupper((string) $pedido->tipo));
        $assunto = Text::sprintf('COM_CENTRO_SITE_AVISO_MANUTENCAO_ASSUNTO', $numero, Text::_($prioridade), $tipo);
        $this->enviar(new MensagemDoAviso(
            $para,
            $assunto,
            Text::_('COM_CENTRO_SITE_AVISO_MANUTENCAO_CHEGOU'),
            [
                'COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE' => Text::_($prioridade) . ' ('
                    . Text::_('COM_CENTRO_SITE_AVISO_PRAZO_' . strtoupper((string) $pedido->prioridade)) . ')',
                'COM_CENTRO_SITE_MANUTENCAO_TIPO' => $tipo,
                'COM_CENTRO_PEDIDO_UNIDADE' => (string) $pedido->unidade,
                'COM_CENTRO_SITE_AVISO_ENVIADO' => (string) HTMLHelper::_('date', $pedido->criado_em, 'd/m/Y, H:i'),
            ],
            'index.php?option=com_centro&view=manutencao&id=' . $numero
        ));
    }

    public function pedidoDeVisita(int $visitaId, int $conflitos, string $para): void
    {
        $visita = $this->linha(
            $this->banco->getQuery(true)
                ->select(['v.natureza', 'v.inicio_em', 'v.fim_em', 's.nome AS sala'])
                ->select('COALESCE(u.nome, v.unidade_nome) AS unidade')
                ->from($this->banco->quoteName('#__centro_visitas', 'v'))
                ->join('LEFT', $this->banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = v.unidade_id')
                ->join('LEFT', $this->banco->quoteName('#__centro_opcoes', 's'), 's.id = v.sala_id')
                ->where('v.id = :id')
                ->bind(':id', $visitaId, ParameterType::INTEGER)
        );
        if ($visita === null) {
            return;
        }
        $inicio = new DateTimeImmutable((string) $visita->inicio_em);
        $fim = new DateTimeImmutable((string) $visita->fim_em);
        $natureza = strtoupper((string) $visita->natureza);
        $quando = $inicio->format('d/m') === $fim->format('d/m') ? $inicio->format('d/m')
            : $inicio->format('d/m') . ' a ' . $fim->format('d/m');
        $sala = (string) ($visita->sala ?? '');
        $this->enviar(new MensagemDoAviso(
            $para,
            Text::sprintf('COM_CENTRO_SITE_AVISO_PEDIDO_' . $natureza, $sala === '' ? $quando : "{$quando}, {$sala}"),
            Text::_('COM_CENTRO_SITE_AVISO_CHEGOU_' . $natureza),
            [
                'COM_CENTRO_SITE_AVISO_PERIODO' => ($this->periodo)($inicio, $fim),
                'COM_CENTRO_SITE_AVISO_SALA' => $sala === '' ? Text::_('COM_CENTRO_SEM_PREFERENCIA') : $sala,
                'COM_CENTRO_PEDIDO_UNIDADE' => (string) $visita->unidade,
                'COM_CENTRO_SITE_AVISO_CONFLITO' => $conflitos === 0 ? Text::_('COM_CENTRO_SITE_AVISO_NENHUM')
                    : Text::plural('COM_CENTRO_SITE_AVISO_CONFLITOS', $conflitos),
            ],
            'index.php?option=com_centro&task=visita.edit&id=' . $visitaId
        ));
    }

    /** Falha no envio não impede o pedido: vai para o registro do Joomla (ADR 0006). */
    private function enviar(MensagemDoAviso $mensagem): void
    {
        try {
            $email = $this->correio->createMailer();
            $email->addRecipient($mensagem->para);
            $email->setSubject($mensagem->assunto);
            // A interface do Joomla não tem o formato; o Mail nativo (PHPMailer) tem.
            if ($email instanceof Mail) {
                $email->isHtml(true);
            }
            $email->setBody($mensagem->html(Uri::root() . 'administrator/' . $mensagem->caminhoNoPainel));
            $email->send();
        } catch (Throwable $falha) {
            Log::add('Aviso por e-mail não enviado: ' . $falha->getMessage(), Log::ERROR, 'com_centro');
        }
    }

    private function linha(\Joomla\Database\QueryInterface $consulta): ?object
    {
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return is_object($linha) ? $linha : null;
    }
}
