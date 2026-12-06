<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Noticiaenviada;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\NavegacaoDaFicha;
use Firjan\Component\Centro\Administrator\Infra\Noticias\AtividadesExternas;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Tela 31: uma notícia enviada, com "Transformar em notícia" e "Descartar" (RN-30). */
final class HtmlView extends BaseHtmlView
{
    public object $item;

    /** @var list<Opcao> motivos de não publicação, para o descarte */
    public array $motivos = [];

    public bool $podeTratar = false;

    /** RN-53: a atividade fora do prédio, quando a notícia é sobre uma; fica mesmo com a notícia descartada. */
    public ?object $atividade = null;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof NoticiaenviadaModel) {
            throw new \RuntimeException('Modelo da notícia enviada ausente.');
        }
        $item = $modelo->item(Factory::getApplication()->getInput()->getInt('id'));
        if ($item === null) {
            throw new \RuntimeException(Text::_('COM_CENTRO_NOTICIA_NAO_ENCONTRADA'), 404);
        }
        $this->item = $item;
        $this->atividade = (new AtividadesExternas(Factory::getContainer()->get(DatabaseInterface::class)))
            ->daNoticia((int) $item->id);
        $this->motivos = CentroComponent::instancia()->repositorioDeOpcoes()->ativas(Lista::MotivosNaoPublicacao);
        $this->podeTratar = Factory::getApplication()->getIdentity()?->authorise('core.create', 'com_content')
            ?? false;
        ToolbarHelper::title($this->escape((string) $item->titulo));
        NavegacaoDaFicha::barra('noticiasenviadas', 'noticiaenviada', (int) $item->id);
        parent::display($tpl);
    }
}
