<?php

declare(strict_types=1);

namespace Blx\Plugin\System\Achados\Extension;

use Blx\Component\Achados\Administrator\Dominio\TipoMarcacao;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/**
 * Põe "Relatar achado" em toda tela do site e do painel, só para quem tem login e com o recurso ligado (RN-ACH-01),
 * com a contagem de respostas novas (RN-ACH-10) e o atalho configurável. O botão vai no [data-achados-lugar] do
 * tema hospedeiro; sem ele, flutua no canto da tela.
 */
final class BotaoDeAchados extends CMSPlugin implements SubscriberInterface
{
    /** @var bool */
    protected $autoloadLanguage = true;

    /** Guarda os erros do navegador desde o carregamento, para os dados técnicos (RN-ACH-04). */
    private const COLETOR_DE_ERROS = 'window.__achadosErros=[];(function(){var g=function(m){'
        . 'window.__achadosErros.push(String(m).slice(0,400));if(window.__achadosErros.length>20)'
        . 'window.__achadosErros.shift();};window.addEventListener("error",function(e){g(e.message)});'
        . 'window.addEventListener("unhandledrejection",function(e){g(e.reason)});var c=console.error;'
        . 'console.error=function(){g(Array.prototype.join.call(arguments," "));c.apply(console,arguments)};})();';

    private const TEXTOS = ['RELATAR', 'DICA', 'ATALHO', 'RESPOSTAS_NOVAS', 'FECHAR', 'PASSO1', 'PASSO2',
        'AREA_MARCACAO', 'FERRAMENTAS', 'CONTINUAR', 'DESFAZER', 'DICA_MARCAR', 'TARJA_COBRE', 'COMENTARIO_DICA',
        'DESCRICAO_DICA',
        'DESCRICAO', 'DESCRICAO_OPCIONAL', 'VOLTAR', 'ENVIAR', 'MARCACOES', 'NO', 'TEC_TELA', 'TEC_VERSAO',
        'TEC_PERFIL', 'TEC_NAVEGADOR', 'TEC_ERROS', 'NENHUM', 'VAI_JUNTO', 'ERRO_COMENTARIO', 'ERRO_DESCRICAO',
        'FALHA_ENVIO', 'FALHA_CAPTURA', 'ENVIADO', 'DADO_PESSOAL', 'DADOS_COBERTOS'];

    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return ['onBeforeCompileHead' => 'porBotao'];
    }

    public function porBotao(): void
    {
        $aplicacao = $this->getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return;
        }
        $documento = $aplicacao->getDocument();
        $usuario = $aplicacao->getIdentity();
        $janela = $aplicacao->getInput()->getCmd('tmpl') === 'component';
        $comLogin = $usuario !== null && !$usuario->guest;
        $instalado = ComponentHelper::isEnabled('com_achados');
        if (!$documento instanceof HtmlDocument || !$comLogin || $janela || !$instalado) {
            return;
        }
        $achados = AchadosComponent::instancia();
        if (!$achados->parametros()->ligado()) {
            return;
        }
        $documento->addScriptOptions('achados', $this->opcoes($achados, $usuario));
        foreach (self::TEXTOS as $chave) {
            Text::script('PLG_SYSTEM_ACHADOS_' . $chave);
        }
        $documento->getWebAssetManager()
            ->addInlineScript(self::COLETOR_DE_ERROS, ['position' => 'before'], [], [])
            ->registerAndUseStyle('achados', 'com_achados/achados.css')
            ->registerAndUseScript('achados.html2canvas', 'com_achados/html2canvas.min.js', [], ['defer' => true])
            ->registerAndUseScript('achados.copia', 'com_achados/captura-copia.js', [], ['defer' => true])
            ->registerAndUseScript('achados.cobertura', 'com_achados/captura-cobertura.js', [], ['defer' => true])
            ->registerAndUseScript(
                'achados.captura',
                'com_achados/captura.js',
                [],
                ['defer' => true],
                ['core', 'messages', 'achados.html2canvas', 'achados.copia', 'achados.cobertura']
            );
    }

    /** @return array<string, mixed> */
    private function opcoes(AchadosComponent $achados, User $usuario): array
    {
        $parametros = $achados->parametros();
        $tipos = [];
        foreach (TipoMarcacao::cases() as $tipo) {
            $tipos[$tipo->value] = $achados->listas()->nomeDoTipo($tipo);
        }

        return [
            'endpoint' => Uri::base(true) . '/index.php?option=com_achados&task=achado.registrar&'
                . Session::getFormToken() . '=1',
            'atalho' => $parametros->atalho(),
            'limite' => $parametros->limiteDeMarcacoes(),
            'versao' => $parametros->versaoDoSite(),
            'perfis' => array_values(array_filter(array_map(
                static fn (int $grupo): string => (string) UserGroupsHelper::getInstance()->get($grupo)?->title,
                Access::getGroupsByUser((int) $usuario->id, false)
            ))),
            'tipos' => $tipos,
            'novas' => $achados->consulta()->respostasNovas((int) $usuario->id),
        ];
    }
}
