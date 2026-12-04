<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Model;

use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

/** Telas 15 e 17: um chamado com marcações, histórico, conversa e dados técnicos. Abrir marca como lido. */
final class AchadoModel extends BaseDatabaseModel
{
    /** @return object{achado: object, marcacoes: list<object>, historico: list<object>, comentarios: list<object>, tecnicos: array<string, mixed>}|null */
    public function chamado(int $id, int $leitor): ?object
    {
        $consulta = AchadosComponent::instancia()->consulta();
        $achado = $consulta->achado($id);
        if ($achado === null) {
            return null;
        }
        $consulta->marcarLido($id, $leitor, Factory::getDate()->toSql());

        return (object) [
            'achado' => $achado,
            'marcacoes' => $consulta->marcacoes($id),
            'historico' => $consulta->historico($id),
            'comentarios' => $consulta->comentarios($id),
            'tecnicos' => (array) json_decode((string) $achado->dados_tecnicos, true),
        ];
    }
}
