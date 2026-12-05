<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;

\defined('_JEXEC') or die;

/**
 * RN-135: o campo "Centros de custo" (vários) da unidade e da coordenação, que fica fora da tabela, nas ligações.
 * Quem usa diz o dono pela constante DONO.
 */
trait ComCentrosDeCusto
{
    /** @param int|null $pk */
    public function getItem($pk = null): object|false
    {
        $item = parent::getItem($pk);
        if ($item !== false) {
            $id = (int) ($item->id ?? 0);
            $item->centros_custo = $id > 0 ? $this->predio()->centrosDeCustoLigados(self::DONO, $id) : [];
        }

        return $item;
    }

    /** @param array<string, mixed> $data */
    public function save($data): bool
    {
        if (!parent::save($data)) {
            return false;
        }
        $id = (int) $this->getState($this->getName() . '.id');
        $escolhidos = is_array($data['centros_custo'] ?? null) ? $data['centros_custo'] : [];
        $this->predio()->salvarCentrosDeCusto(self::DONO, $id, array_values(array_map('intval', $escolhidos)));

        return true;
    }

    /** Sem a unidade ou a coordenação, as ligações dela também saem. */
    private function apagarCentrosDeCusto(int $id): void
    {
        $this->predio()->salvarCentrosDeCusto(self::DONO, $id, []);
    }

    private function predio(): RepositorioDoPredio
    {
        return new RepositorioDoPredioJoomla($this->getDatabase());
    }
}
