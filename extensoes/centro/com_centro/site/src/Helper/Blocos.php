<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;

\defined('_JEXEC') or die;

/** Valores dos campos personalizados dos blocos da página inicial (números, unidades e cases, tarefa 11). */
final class Blocos
{
    /** @return array<string, string> valor gravado de cada campo, pelo nome */
    public static function campos(object $artigo): array
    {
        $valores = [];
        foreach (FieldsHelper::getFields('com_content.article', $artigo) as $campo) {
            $valores[(string) $campo->name] = is_array($campo->rawvalue)
                ? implode(',', $campo->rawvalue) : (string) $campo->rawvalue;
        }

        return $valores;
    }

    /**
     * Linhas de um subformulário, cada uma com o valor gravado de cada campo filho, pelo nome.
     *
     * @return list<array<string, string>>
     */
    public static function linhas(object $artigo, string $subformulario): array
    {
        foreach (FieldsHelper::getFields('com_content.article', $artigo, true) as $campo) {
            if ($campo->name !== $subformulario) {
                continue;
            }

            return array_map(
                static fn (array $linha): array => array_map(
                    // Campo de lista pode devolver o valor gravado como lista.
                    static fn (object $filho): string => is_array($filho->rawvalue)
                        ? implode(', ', $filho->rawvalue) : (string) $filho->rawvalue,
                    $linha
                ),
                array_values((array) ($campo->subform_rows ?? []))
            );
        }

        return [];
    }
}
