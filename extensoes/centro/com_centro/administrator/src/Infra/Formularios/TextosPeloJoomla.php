<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Formularios;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\TextosAjustados;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoAjustado;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Throwable;

\defined('_JEXEC') or die;

/** Os textos mudados em #__centro_formularios_textos, só o que difere do padrão; datas em UTC (RN-121). */
final class TextosPeloJoomla implements TextosAjustados
{
    public const TABELA = '#__centro_formularios_textos';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function doFormulario(string $formulario): array
    {
        return array_map(self::texto(...), $this->linhas($formulario, false));
    }

    public function substituir(string $formulario, array $textos): void
    {
        $this->banco->transactionStart();
        try {
            $apagar = $this->banco->getQuery(true)
                ->delete($this->banco->quoteName(self::TABELA))
                ->where($this->banco->quoteName('formulario') . ' = :formulario')
                ->bind(':formulario', $formulario);
            $this->banco->setQuery($apagar)->execute();
            foreach ($textos as $texto) {
                $linha = (object) [
                    'formulario' => $formulario,
                    'chave' => $texto->chave,
                    'texto' => $texto->texto,
                    'alterado_em' => $texto->alteradoEm->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
                    'alterado_por' => $texto->alteradoPor,
                ];
                $this->banco->insertObject(self::TABELA, $linha);
            }
            $this->banco->transactionCommit();
        } catch (Throwable $erro) {
            $this->banco->transactionRollback();
            throw $erro;
        }
    }

    public function ultimaMudanca(string $formulario): ?TextoAjustado
    {
        $linhas = $this->linhas($formulario, true);

        return $linhas === [] ? null : self::texto($linhas[0]);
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

    private static function texto(object $linha): TextoAjustado
    {
        return new TextoAjustado(
            (string) $linha->chave,
            (string) $linha->texto,
            new DateTimeImmutable((string) $linha->alterado_em, new DateTimeZone('UTC')),
            (int) $linha->alterado_por,
        );
    }
}
