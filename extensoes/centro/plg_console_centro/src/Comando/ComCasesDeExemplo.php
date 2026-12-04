<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Factory;
use Joomla\Component\Content\Administrator\Model\ArticleModel;

\defined('_JEXEC') or die;

/**
 * Quatro cases fictícios: três liberados e publicados, e um não liberado, que fica fora do site (RN-41).
 * Clientes e níveis de maturidade fictícios, como no mockup.
 */
trait ComCasesDeExemplo
{
    /** Título, setor, nível, liberado. */
    private const CASES = [
        ['Medição de placas com trena a laser e aplicativo', 'Siderurgia', 'TRL 7', '1'],
        ['Simulador da cabine do convertedor em realidade estendida', 'Siderurgia', 'TRL 6', '1'],
        ['Treinamento em realidade virtual para separador magnético', 'Energia', 'TRL 8', '1'],
        ['Inspeção automatizada de bobinas laminadas', 'Siderurgia', 'TRL 7', '0'],
    ];

    private function criarCasesDeExemplo(ArticleModel $modelo): int
    {
        foreach (self::CASES as $posicao => [$titulo, $setor, $nivel, $liberado]) {
            $id = $this->salvarArtigo($modelo, [
                'title' => $titulo,
                'catid' => $this->idDaCategoria('cases'),
                'articletext' => '<p>Resumo fictício do case para o protótipo.</p>',
                'publish_up' => Factory::getDate('-' . (10 + $posicao) . ' days 09:00')->toSql(),
            ]);
            $this->gravarCampo('setor', $id, (string) $this->idDaOpcaoPeloNome($setor));
            $this->gravarCampo('nivel-trl', $id, $nivel);
            $this->gravarCampo('liberado-divulgacao', $id, $liberado);
            if ($liberado === '1') {
                $this->publicar($modelo, $id);
            }
        }

        return count(self::CASES);
    }

    private function idDaOpcaoPeloNome(string $nome): int
    {
        $consulta = $this->banco()->getQuery(true)
            ->select('id')
            ->from($this->banco()->quoteName('#__centro_opcoes'))
            ->where('nome = :nome')
            ->bind(':nome', $nome);

        return (int) $this->banco()->setQuery($consulta)->loadResult();
    }
}
