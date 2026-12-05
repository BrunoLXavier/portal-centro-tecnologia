<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Formularios;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjustesDosFormularios;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Throwable;

\defined('_JEXEC') or die;

/** Os ajustes em #__centro_formularios_ajustes, só o que difere do padrão; datas em UTC (ADR 0008). */
final class AjustesPeloJoomla implements AjustesDosFormularios
{
    public const TABELA = '#__centro_formularios_ajustes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function doFormulario(string $formulario): array
    {
        return array_map(self::ajuste(...), $this->linhas($formulario, false));
    }

    public function substituir(string $formulario, array $ajustes): void
    {
        $this->banco->transactionStart();
        try {
            $apagar = $this->banco->getQuery(true)
                ->delete($this->banco->quoteName(self::TABELA))
                ->where($this->banco->quoteName('formulario') . ' = :formulario')
                ->bind(':formulario', $formulario);
            $this->banco->setQuery($apagar)->execute();
            foreach ($ajustes as $ajuste) {
                $linha = self::linha($formulario, $ajuste);
                $this->banco->insertObject(self::TABELA, $linha);
            }
            $this->banco->transactionCommit();
        } catch (Throwable $erro) {
            $this->banco->transactionRollback();
            throw $erro;
        }
    }

    public function ultimaMudanca(string $formulario): ?Ajuste
    {
        $linhas = $this->linhas($formulario, true);

        return $linhas === [] ? null : self::ajuste($linhas[0]);
    }

    /** @return list<object> */
    private function linhas(string $formulario, bool $soAUltima): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName(self::TABELA))
            ->where($this->banco->quoteName('formulario') . ' = :formulario')
            ->bind(':formulario', $formulario, ParameterType::STRING)
            ->order($this->banco->quoteName($soAUltima ? 'alterado_em' : 'id') . ($soAUltima ? ' DESC' : ' ASC'));
        if ($soAUltima) {
            $consulta->setLimit(1);
        }

        return array_values($this->banco->setQuery($consulta)->loadObjectList());
    }

    private static function ajuste(object $linha): Ajuste
    {
        $limites = $linha->limites === null ? null : json_decode((string) $linha->limites, true);

        return new Ajuste(
            (string) $linha->bloco,
            $linha->campo === null ? null : (string) $linha->campo,
            $linha->rotulo === null ? null : (string) $linha->rotulo,
            $linha->ajuda === null ? null : (string) $linha->ajuda,
            $linha->aparece === null ? null : (bool) $linha->aparece,
            $linha->obrigatorio === null ? null : (bool) $linha->obrigatorio,
            is_array($limites) ? Limites::deValores($limites) : null,
            $linha->ordem === null ? null : (int) $linha->ordem,
            new DateTimeImmutable((string) $linha->alterado_em, new DateTimeZone('UTC')),
            (int) $linha->alterado_por,
        );
    }

    private static function linha(string $formulario, Ajuste $ajuste): object
    {
        return (object) [
            'formulario' => $formulario,
            'bloco' => $ajuste->bloco,
            'campo' => $ajuste->campo,
            'rotulo' => $ajuste->rotulo,
            'ajuda' => $ajuste->ajuda,
            'aparece' => $ajuste->aparece === null ? null : (int) $ajuste->aparece,
            'obrigatorio' => $ajuste->obrigatorio === null ? null : (int) $ajuste->obrigatorio,
            'limites' => $ajuste->limites === null ? null : json_encode($ajuste->limites->valores()),
            'ordem' => $ajuste->ordem,
            'alterado_em' => $ajuste->alteradoEm->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'alterado_por' => $ajuste->alteradoPor,
        ];
    }
}
