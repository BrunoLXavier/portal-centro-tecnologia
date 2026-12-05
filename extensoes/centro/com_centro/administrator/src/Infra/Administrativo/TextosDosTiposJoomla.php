<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\TextosDosTipos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Os textos breves dos tipos em #__centro_administrativos_tipos, uma linha por tipo (RN-106). */
final class TextosDosTiposJoomla implements TextosDosTipos
{
    public const TABELA = '#__centro_administrativos_tipos';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function todos(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['tipo', 'texto'])
            ->from($this->banco->quoteName(self::TABELA));
        $textos = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $textos[(string) $linha->tipo] = (string) $linha->texto;
        }

        return $textos;
    }

    public function gravar(TipoAdministrativo $tipo, string $texto): void
    {
        $linha = (object) ['tipo' => $tipo->value, 'texto' => mb_substr(trim($texto), 0, 255)];
        if (array_key_exists($tipo->value, $this->todos())) {
            $this->banco->updateObject(self::TABELA, $linha, 'tipo');

            return;
        }
        $this->banco->insertObject(self::TABELA, $linha);
    }
}
