<?php

/**
 * Tela 30, "Minha conta" (RF-52, chamado 26, mockup 2026-12-04-chamados-26-a-38): nome, usuário, e-mail, cargo,
 * unidade e coordenação (RN-144),
 * no estilo do site, sem as configurações técnicas do Joomla (editor, fuso, idioma), que seguem o padrão do site.
 * Quem entra pela Microsoft (RN-177) vê nome e e-mail à parte, com a nota de que vêm da conta da Firjan.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Perfil;
use Firjan\Component\Centro\Site\Helper\SecaoDadosDeViagem;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Users\Site\View\Profile\HtmlView $this */

$valores = [];
foreach ($this->data->jcfields ?? [] as $campo) {
    $valores[$campo->name] = trim(strip_tags((string) $campo->value));
}
// RN-145: cargo e coordenação de quem é gestor vêm da ficha; Coordenador e Gerente só valem por ela.
$daConta = Perfil::cargoNaConta((int) $this->data->id);
$cargo = (string) $daConta->cargo;
$coordenacao = $daConta->ehGestor ? $daConta->coordenacao : ($valores['coordenacao'] ?? '');
// RN-95: a unidade da lista ou, com "Outra", o texto digitado.
$unidade = ($valores['unidade'] ?? '') !== '' ? $valores['unidade'] : ($valores['unidade-outra'] ?? '');
$daFirjan = CentroComponent::instancia()->contas()->contas()->ligada((int) $this->data->id);
$daMicrosoft = [
    'TPL_CENTRO_CONTA_NOME' => (string) $this->data->name,
    'TPL_CENTRO_CONTA_EMAIL' => (string) $this->data->email,
];
$pessoais = ['TPL_CENTRO_CONTA_NOME', 'TPL_CENTRO_CONTA_USUARIO', 'TPL_CENTRO_CONTA_EMAIL'];
$linhas = [
    'TPL_CENTRO_CONTA_NOME' => (string) $this->data->name,
    'TPL_CENTRO_CONTA_USUARIO' => (string) $this->data->username,
    'TPL_CENTRO_CONTA_EMAIL' => (string) $this->data->email,
    // RN-131 (PEN-010): o telefone do perfil, que vem preenchido no Solicitante.
    'TPL_CENTRO_CONTA_TELEFONE' => ($valores['telefone'] ?? '') === ''
        ? Text::_('TPL_CENTRO_CONTA_SEM_TELEFONE') : $valores['telefone'],
    'TPL_CENTRO_CONTA_CARGO' => $cargo === '' ? Text::_('TPL_CENTRO_CONTA_SEM_CARGO') : $cargo,
    'TPL_CENTRO_CONTA_UNIDADE' => $unidade === '' ? Text::_('TPL_CENTRO_CONTA_SEM_UNIDADE') : $unidade,
    'TPL_CENTRO_CONTA_COORDENACAO' => $coordenacao === '' ? Text::_('TPL_CENTRO_CONTA_SEM_COORDENACAO') : $coordenacao,
];
if ($daFirjan) {
    unset($linhas['TPL_CENTRO_CONTA_NOME'], $linhas['TPL_CENTRO_CONTA_USUARIO'], $linhas['TPL_CENTRO_CONTA_EMAIL']);
}
$editar = Route::_('index.php?option=com_users&task=profile.edit&user_id=' . (int) $this->data->id);
?>
<div class="centro-conta">
    <h1><?php echo Text::_('TPL_CENTRO_CONTA_TITULO'); ?></h1>
    <?php if ($daFirjan) : ?>
        <dl class="card card-body centro-conta__dados mb-1">
            <?php foreach ($daMicrosoft as $rotulo => $valor) : ?>
                <dt><?php echo Text::_($rotulo); ?></dt>
                <dd <?php echo DadoPessoal::ATRIBUTO; ?>><?php echo $this->escape($valor); ?></dd>
            <?php endforeach; ?>
        </dl>
        <p class="form-text mb-3"><?php echo Text::_('TPL_CENTRO_CONTA_DA_FIRJAN'); ?></p>
    <?php endif; ?>
    <dl class="card card-body centro-conta__dados">
        <?php foreach ($linhas as $rotulo => $valor) : ?>
            <dt><?php echo Text::_($rotulo); ?></dt>
            <?php // PEN-004: nome, usuário e e-mail saem cobertos na captura dos achados. ?>
            <dd<?php echo in_array($rotulo, $pessoais, true) ? ' ' . DadoPessoal::ATRIBUTO : ''; ?>>
                <?php echo $this->escape($valor); ?></dd>
        <?php endforeach; ?>
    </dl>
    <?php if ($this->getCurrentUser()->id == $this->data->id) : ?>
        <a class="btn btn-primary w-100" href="<?php echo $editar; ?>">
            <?php echo Text::_('TPL_CENTRO_CONTA_EDITAR'); ?></a>
        <?php // RN-113: "Dados para viagem", só para a dona da conta. ?>
        <?php echo SecaoDadosDeViagem::html((int) $this->data->id); ?>
    <?php endif; ?>
</div>
