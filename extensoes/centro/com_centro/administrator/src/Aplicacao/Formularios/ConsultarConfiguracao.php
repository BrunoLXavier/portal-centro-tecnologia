<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;

/** A configuração efetiva de um formulário: catálogo, ajustes dele e dos blocos comuns que usa (ADR 0008). */
final class ConsultarConfiguracao
{
    public function __construct(
        private readonly RegistroDeCatalogos $registro,
        private readonly AjustesDosFormularios $ajustes,
        private readonly TetoDoServidorAtual $teto,
    ) {
    }

    public function __invoke(string $formulario): ?ConfiguracaoEfetiva
    {
        $catalogo = $this->registro->catalogo($formulario);
        if ($catalogo === null) {
            return null;
        }
        $teto = $this->teto->ler();
        $comuns = [];
        foreach ($catalogo->comuns() as $chave) {
            $comum = $this->registro->catalogo($chave);
            if ($comum !== null) {
                $comuns[$chave] = ConfiguracaoEfetiva::de($comum, [], $this->ajustes->doFormulario($chave), $teto);
            }
        }

        return ConfiguracaoEfetiva::de($catalogo, $comuns, $this->ajustes->doFormulario($formulario), $teto);
    }
}
