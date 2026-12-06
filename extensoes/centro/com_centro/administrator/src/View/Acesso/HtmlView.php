<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Acesso;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\NavegacaoDaFicha;
use Firjan\Component\Centro\Administrator\Model\AcessoModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/**
 * RF-55 e RF-56 (telas 10 e 11 do mockup da fase 3): um pedido de acesso. Só quem decifra vê o CPF inteiro e os
 * arquivos; só quem muda o estado vê o formulário do estado.
 */
final class HtmlView extends BaseHtmlView
{
    public object $item;

    /** @var array<string, list<string>> */
    public array $escolhas = [];

    /** @var list<DocumentoGuardado> */
    public array $arquivos = [];

    public int $quantosArquivos = 0;

    /** O CPF para a tela: inteiro, mascarado, "não informado", "apagado" ou "ilegível". */
    public string $cpf = '';

    public bool $podeDecifrar = false;

    public bool $podeMudar = false;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof AcessoModel) {
            throw new \RuntimeException('Modelo do pedido de acesso ausente.');
        }
        $numero = Factory::getApplication()->getInput()->getInt('id');
        $item = $modelo->item($numero);
        if ($item === null) {
            throw new \RuntimeException(Text::_('COM_CENTRO_ACESSO_NAO_ENCONTRADO'), 404);
        }
        $usuario = Factory::getApplication()->getIdentity();
        $this->podeDecifrar = $usuario?->authorise('centro.acesso.decifrar', 'com_centro') ?? false;
        $this->podeMudar = $usuario?->authorise('centro.acesso.estado', 'com_centro') ?? false;
        if ($this->podeMudar) {
            $modelo->marcarAberto($numero);
        }
        $this->item = $item;
        $this->escolhas = $modelo->escolhas($numero);
        $guarda = CentroComponent::instancia()->acesso()->guarda();
        $arquivos = $guarda->arquivos->doAcesso($numero);
        // Sem decifrar, a tela diz só quantos há; nem os nomes aparecem (RF-56).
        $this->quantosArquivos = count($arquivos);
        $this->arquivos = $this->podeDecifrar ? $arquivos : [];
        $this->cpf = $this->textoDoCpf($item, $guarda->cifra);
        ToolbarHelper::title(Text::sprintf('COM_CENTRO_ACESSO_NUMERO', $numero));
        NavegacaoDaFicha::barra('acessos', 'acesso', $numero);
        parent::display($tpl);
    }

    private function textoDoCpf(object $item, Cifra $cifra): string
    {
        if ($item->dados_apagados_em !== null) {
            return Text::_('COM_CENTRO_ACESSO_CPF_APAGADO');
        }
        if ($item->cpf_cifrado === null) {
            return Text::_('COM_CENTRO_ACESSO_CPF_NAO_INFORMADO');
        }
        if (!$this->podeDecifrar) {
            return Cpf::mascaraDosFinais((string) $item->cpf_finais);
        }
        // Foco da revisão 3: chave trocada mostra o aviso, sem erro fatal.
        $claro = $cifra->decifrar((string) $item->cpf_cifrado);
        $cpf = $claro === null ? null : Cpf::deTexto($claro);

        return $cpf?->formatado() ?? Text::_('COM_CENTRO_ACESSO_CPF_ILEGIVEL');
    }
}
