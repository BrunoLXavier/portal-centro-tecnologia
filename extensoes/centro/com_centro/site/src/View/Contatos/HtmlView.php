<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Contatos;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\FiltroDeContatos;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\UnidadeNaTela;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Página Contatos (RF-71, RN-143, tela 2 do mockup dos chamados 99 a 108): busca e filtros, aberta a todos. */
final class HtmlView extends BaseHtmlView
{
    public string $busca = '';

    public FiltroDeContatos $filtro;

    /** @var list<UnidadeNaTela> */
    public array $unidades = [];

    /** @var array<int, string> nome por id das unidades com contatos, para o filtro */
    public array $opcoesDeUnidade = [];

    /** @var list<array{id: int, nome: string, unidade: int}> as coordenações com contatos, para o filtro */
    public array $opcoesDeCoordenacao = [];

    public int $encontrados = 0;

    public function display($tpl = null): void
    {
        $aplicacao = Factory::getApplication();
        $entrada = $aplicacao->getInput();
        $usuario = $aplicacao->getIdentity();
        $entrou = $usuario !== null && !$usuario->guest;
        $consulta = CentroComponent::instancia()->predio()->consultarContatos();
        foreach ($consulta->executar($entrou, new FiltroDeContatos()) as $naTela) {
            $this->opcoesDeUnidade[$naTela->unidade->id] = $naTela->unidade->nome;
            foreach ($naTela->coordenacoes as $coordenacao) {
                $this->opcoesDeCoordenacao[] = [
                    'id' => $coordenacao['id'],
                    'nome' => $coordenacao['nome'],
                    'unidade' => $naTela->unidade->id,
                ];
            }
        }
        $this->busca = trim($entrada->getString('busca', ''));
        $unidade = $entrada->getInt('unidade');
        $coordenacao = $entrada->getInt('coordenacao');
        $this->filtro = new FiltroDeContatos(
            $this->busca,
            $unidade > 0 ? $unidade : null,
            $coordenacao > 0 ? $coordenacao : null
        );
        $this->unidades = $consulta->executar($entrou, $this->filtro);
        foreach ($this->unidades as $naTela) {
            $this->encontrados += count($naTela->coordenadores);
            foreach ($naTela->coordenacoes as $daCoordenacao) {
                $this->encontrados += count($daCoordenacao['gestores']);
            }
        }
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_CONTATOS_TITULO'));
        parent::display($tpl);
    }
}
