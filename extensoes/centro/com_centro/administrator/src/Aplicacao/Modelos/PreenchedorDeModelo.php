<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

/** Lê e preenche os marcadores {{chave}} de um modelo Word (RN-153, RN-154, ADR 0011). */
interface PreenchedorDeModelo
{
    /**
     * @return list<string> as chaves, na ordem em que aparecem (corpo, tabelas, cabeçalho e rodapé), sem repetir
     */
    public function marcadores(string $caminhoDocx): array;

    /**
     * Grava num arquivo temporário o Word com cada marcador trocado pelo valor (texto puro); quem chama o apaga.
     *
     * @param array<string,string> $valores por chave; marcador sem valor vira texto vazio
     */
    public function preencher(string $caminhoDocx, array $valores): string;
}
