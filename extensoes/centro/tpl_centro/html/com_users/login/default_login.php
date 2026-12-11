<?php

/**
 * Tela 6: entrar. Sem cadastro aberto e sem recuperação por e-mail (RN-50, RN-51):
 * "Esqueci minha senha" leva à explicação da tela 18. Com a entrada pela Microsoft ligada (RN-173, ADR 0014),
 * a tela tem duas portas (mockup 2026-12-07-pagina-entrar): "Colaborador da Firjan", com o botão da Microsoft, e
 * "Não é da Firjan?", com usuário e senha. No celular, a segunda fica recolhida até haver uma tentativa de senha.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Users\Site\View\Login\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$microsoft = CentroComponent::instancia()->contas()->provedor()->configurado();
// RN-197: "Permanecer conectado" usa o lembrar do Joomla (plugin de autenticação por cookie), desmarcado.
$comLembrar = PluginHelper::isEnabled('authentication', 'cookie');
$lembrar = fn (string $nome, string $valor, string $dica): string => !$comLembrar ? ''
    : '<label class="centro-entrar__lembrar"><input type="checkbox" name="' . $nome . '" value="' . $valor . '">'
    . '<span>' . Text::_('TPL_CENTRO_ENTRAR_LEMBRAR') . '<small>' . Text::_($dica) . '</small></span></label>';
$tentouSenha = (string) (Factory::getApplication()->getUserState('users.login.form.data', [])['username'] ?? '') !== '';
?>
<?php
$senha = function () use ($microsoft, $lembrar): void {
    ?>
    <form action="<?php echo Route::_('index.php?task=user.login'); ?>" method="post" class="form-validate">
        <?php echo $this->form->renderFieldset('credentials'); ?>
        <?php echo $lembrar('remember', 'yes', 'TPL_CENTRO_ENTRAR_LEMBRAR_DICA_SENHA'); ?>
        <button type="submit" class="btn <?php echo $microsoft ? 'btn-outline-primary' : 'btn-primary'; ?> w-100 mt-2">
            <?php echo Text::_($microsoft ? 'TPL_CENTRO_ENTRAR_COM_SENHA' : 'TPL_CENTRO_ENTRAR_BOTAO'); ?></button>
        <?php echo $this->form->renderControlFields(); ?>
    </form>
    <p class="mt-3"><a href="<?php echo Route::_('index.php?option=com_users&view=reset'); ?>">
        <?php echo Text::_('TPL_CENTRO_ESQUECI'); ?></a></p>
    <?php
};
?>
<div class="centro-conta">
    <h1><?php echo Text::_('TPL_CENTRO_ENTRAR_TITULO'); ?></h1>
    <p class="centro-conta__intro"><?php echo Text::_('TPL_CENTRO_ENTRAR_INTRO'); ?></p>
    <?php if ($microsoft) : ?>
        <div class="centro-entrar">
            <section class="centro-entrar__firjan" aria-labelledby="centro-entrar-firjan">
                <h2 id="centro-entrar-firjan"><?php echo Text::_('TPL_CENTRO_ENTRAR_PORTA_FIRJAN'); ?></h2>
                <p><?php echo Text::_('TPL_CENTRO_ENTRAR_PORTA_FIRJAN_INTRO'); ?></p>
                <?php // Formulário GET: a consulta do endereço da ação se perde, por isso option e task vão ocultos. ?>
                <form action="<?php echo Route::_('index.php'); ?>" method="get">
                    <input type="hidden" name="option" value="com_centro">
                    <input type="hidden" name="task" value="microsoft.entrar">
                    <?php echo $lembrar('lembrar', '1', 'TPL_CENTRO_ENTRAR_LEMBRAR_DICA'); ?>
                    <button type="submit" class="btn centro-entrar__botao">
                        <span class="centro-entrar__marca" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                        <?php echo Text::_('TPL_CENTRO_ENTRAR_FIRJAN'); ?></button>
                </form>
                <ul class="centro-entrar__avisos">
                    <li><?php echo Text::_('TPL_CENTRO_ENTRAR_FIRJAN_DICA'); ?></li>
                    <li class="centro-entrar__so-computador">
                        <?php echo Text::_('TPL_CENTRO_ENTRAR_FIRJAN_CONTA'); ?></li>
                </ul>
            </section>
            <details class="centro-entrar__senha" open data-tentou="<?php echo $tentouSenha ? '1' : '0'; ?>">
                <summary><?php echo Text::_('TPL_CENTRO_ENTRAR_NAO_FIRJAN_LINHA'); ?></summary>
                <h2><?php echo Text::_('TPL_CENTRO_ENTRAR_NAO_FIRJAN'); ?></h2>
                <p class="centro-entrar__quem"><?php echo Text::_('TPL_CENTRO_SEM_CONTA_FORA'); ?></p>
                <?php $senha(); ?>
            </details>
        </div>
        <script>
            /* No celular, a porta da senha começa fechada, salvo depois de uma tentativa (mockup 2026-12-07). */
            (() => {
                const senha = document.querySelector('.centro-entrar__senha');
                const largo = window.matchMedia('(min-width: 768px)');
                const ajustar = () => { senha.open = largo.matches || senha.dataset.tentou === '1'; };
                ajustar();
                largo.addEventListener('change', ajustar);
            })();
        </script>
    <?php else : ?>
        <?php $senha(); ?>
        <div class="card card-body"><?php echo Text::_('TPL_CENTRO_SEM_CONTA'); ?></div>
    <?php endif; ?>
</div>
