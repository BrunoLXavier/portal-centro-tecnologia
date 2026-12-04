<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Predio;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\TipoDeUnidade;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Unidades e coordenadores nas tabelas #__centro_unidades e #__centro_coordenadores. */
final class RepositorioDoPredioJoomla implements RepositorioDoPredio
{
    public const UNIDADES = '#__centro_unidades';
    public const COORDENADORES = '#__centro_coordenadores';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    /** @return list<Unidade> */
    public function unidadesPublicadas(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'nome', 'tipo', 'competencias'])
            ->from($this->banco->quoteName(self::UNIDADES))
            ->where('publicada = 1')
            ->order(['ordem ASC', 'id ASC']);
        $unidades = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $tipo = TipoDeUnidade::tryFrom((string) $linha->tipo);
            if ($tipo !== null) {
                $competencias = (string) $linha->competencias;
                $unidades[] = new Unidade((int) $linha->id, (string) $linha->nome, $tipo, $competencias);
            }
        }

        return $unidades;
    }

    /** @return list<Coordenador> */
    public function coordenadores(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['unidade_id', 'nome', 'email', 'ramal', 'celular', 'whatsapp'])
            ->from($this->banco->quoteName(self::COORDENADORES))
            ->order(['ordem ASC', 'nome ASC']);

        return array_values(array_map(
            static fn (object $linha): Coordenador => new Coordenador(
                (int) $linha->unidade_id,
                (string) $linha->nome,
                (string) $linha->email,
                (string) $linha->ramal,
                (string) $linha->celular,
                (string) $linha->whatsapp
            ),
            $this->banco->setQuery($consulta)->loadObjectList()
        ));
    }
}
