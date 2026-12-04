<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Infra;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\Parametros;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Version;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Opções do com_achados (tela 30), lidas a cada uso; os padrões repetem os do config.xml. */
final class ParametrosDoComponente implements Parametros
{
    private const MEGABYTE = 1048576;

    private function opcoes(): Registry
    {
        return ComponentHelper::getParams('com_achados');
    }

    public function ligado(): bool
    {
        return (int) $this->opcoes()->get('ligado', 1) === 1;
    }

    public function atalho(): string
    {
        return (string) $this->opcoes()->get('atalho', 'Ctrl+Alt+R');
    }

    public function limiteDeMarcacoes(): int
    {
        return max(1, (int) $this->opcoes()->get('limite_marcacoes', 9));
    }

    public function limiteDiario(): int
    {
        return max(0, (int) $this->opcoes()->get('limite_diario', 10));
    }

    public function diasDeRetencao(): int
    {
        return max(1, (int) $this->opcoes()->get('dias_retencao', 180));
    }

    public function tamanhoMaximoDaCaptura(): int
    {
        return (int) round(max(0.5, (float) $this->opcoes()->get('tamanho_maximo_mb', 3)) * self::MEGABYTE);
    }

    /** Em branco, a versão do Joomla; o site hospedeiro pode gravar a sua nas opções. */
    public function versaoDoSite(): string
    {
        $versao = trim((string) $this->opcoes()->get('versao_site', ''));

        return $versao !== '' ? $versao : (new Version())->getShortVersion();
    }

    /** Fora da raiz pública do site (RN-ACH-12). */
    public function pastaDasCapturas(): string
    {
        $pasta = trim((string) $this->opcoes()->get('pasta_capturas', ''));

        return $pasta !== '' ? $pasta : dirname(JPATH_ROOT) . '/achados-capturas';
    }
}
