<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * RN-144: a coordenação do perfil, entre as da unidade escolhida no perfil. Cada opção leva a unidade em
 * data-unidade, e um script mostra só as da unidade e esconde o campo sem unidade ou com "Outra".
 */
final class CoordenacaodopredioField extends ListField
{
    /** @var string */
    protected $type = 'Coordenacaodopredio';

    /** @var string o campo da unidade no mesmo formulário */
    private const UNIDADE = 'unidade';

    /** @return array<object> */
    protected function getOptions(): array
    {
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_ADMINISTRATOR . '/components/com_centro');
        $opcoes = [HTMLHelper::_('select.option', '', Text::_('COM_CENTRO_SELECIONE'))];
        foreach ($this->predio()->coordenacoesPorUnidade() as $unidade => $coordenacoes) {
            foreach ($coordenacoes as $id => $nome) {
                $opcao = HTMLHelper::_('select.option', (string) $id, $nome);
                $opcao->optionattr = ['data-unidade' => (string) $unidade];
                $opcoes[] = $opcao;
            }
        }

        return $opcoes;
    }

    private function predio(): RepositorioDoPredioJoomla
    {
        return new RepositorioDoPredioJoomla(Factory::getContainer()->get(DatabaseInterface::class));
    }

    protected function getInput(): string
    {
        $unidade = str_replace('[' . $this->fieldname . ']', '[' . self::UNIDADE . ']', $this->name);
        $aplicacao = Factory::getApplication();
        if ($aplicacao instanceof CMSWebApplicationInterface) {
            $aplicacao->getDocument()->getWebAssetManager()->addInlineScript(self::script($this->id, $unidade));
        }

        return parent::getInput();
    }

    private static function script(string $id, string $unidade): string
    {
        $id = json_encode($id, JSON_THROW_ON_ERROR);
        $unidade = json_encode($unidade, JSON_THROW_ON_ERROR);

        return <<<JS
            document.addEventListener('DOMContentLoaded', () => {
              const coordenacao = document.getElementById({$id});
              const unidade = document.querySelector('[name=' + JSON.stringify({$unidade}) + ']');
              const grupo = coordenacao?.closest('[data-coordenacao], .control-group');
              if (!coordenacao || !unidade || !grupo) {
                return;
              }
              const acompanhar = () => {
                [...coordenacao.options].forEach((opcao) => {
                  const outra = opcao.dataset.unidade !== undefined && opcao.dataset.unidade !== unidade.value;
                  opcao.hidden = outra;
                  opcao.disabled = outra;
                  if (outra && opcao.selected) {
                    coordenacao.value = '';
                  }
                });
                grupo.hidden = !coordenacao.querySelector('option[data-unidade]:not([disabled])');
              };
              unidade.addEventListener('change', acompanhar);
              acompanhar();
            });
            JS;
    }
}
