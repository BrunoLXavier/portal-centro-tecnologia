<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoEfetivo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Joomla\CMS\Form\Form;

\defined('_JEXEC') or die;

/**
 * Leva a configuração (ADR 0008) ao formulário do Joomla, que desenha parte dos campos e os confere no servidor:
 * campo desligado sai do formulário (e o filtro descarta o valor, foco 3); nome, obrigatório e limites mudam só no
 * campo que a administração ajustou, para o HTML sem ajuste continuar o de hoje (foco 1).
 */
final class FormularioAjustado
{
    private const ATRIBUTOS = ['caracteres' => 'maxlength', 'minimo' => 'min', 'maximo' => 'max'];

    /** @param array<string, string> $nomes o nome no formulário, quando difere da chave do catálogo */
    public static function aplicar(Form $form, ConfiguracaoEfetiva $configuracao, array $nomes = []): void
    {
        foreach ($configuracao->todosOsCampos() as $campo) {
            $nome = $nomes[$campo->chave()] ?? $campo->chave();
            if (!$campo->mudado || $form->getField($nome) === false) {
                continue;
            }
            if (!$campo->aparece) {
                $form->removeField($nome);

                continue;
            }
            self::ajustar($form, $nome, $campo);
        }
    }

    private static function ajustar(Form $form, string $nome, CampoEfetivo $campo): void
    {
        $catalogo = $campo->catalogo;
        if ($campo->rotuloDigitado !== null) {
            $form->setFieldAttribute($nome, 'label', htmlspecialchars($campo->rotuloDigitado, ENT_QUOTES, 'UTF-8'));
        }
        // O dependente e o que uma regra fecha se exigem no caso de uso, não no formulário.
        if ($campo->obrigatorio !== $catalogo->obrigatorio && $catalogo->pai === null) {
            $form->setFieldAttribute($nome, 'required', $campo->obrigatorio ? 'true' : 'false');
        }
        $padrao = $catalogo->padrao->valores();
        foreach ($campo->limites->valores() as $limite => $valor) {
            if (isset(self::ATRIBUTOS[$limite]) && $valor !== ($padrao[$limite] ?? null)) {
                $form->setFieldAttribute($nome, self::ATRIBUTOS[$limite], (string) $valor);
            }
        }
    }
}
