<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/**
 * Viagens (Forms 4933e a fea23): o viajante (nascimento, RG e CPF, sensíveis), adiantamento, seguro (passaporte,
 * validade, telefone e endereço), ida e volta, bagagem, locação de carro (CNH e anexos), hotel, motivo, reembolso
 * pelo DN, anuência do líder e o fecho contábil sem a entrega.
 */
final class Viagens implements Caminho
{
    public const MEIOS = ['aeroporto', 'rodoviario', 'outro'];

    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::Viagens;
    }

    public function ler(Leitura $leitura): void
    {
        self::lerViajante($leitura);
        self::lerIda($leitura);
        self::lerVolta($leitura);
        $leitura->simOuNao('bagagem');
        if ($leitura->simOuNao('locacao') === true) {
            $leitura->texto('cnh', true, 30, true);
            $leitura->texto('retirada_entrega', true, 2000);
            DocumentosDoAnexo::ler($leitura, 'locacao_documentos', 4);
        }
        $leitura->texto('hotel', true, 2000);
        $leitura->texto('motivo', true, 2000);
        if ($leitura->simOuNao('reembolsavel_dn') === true) {
            $leitura->anexo('autorizacao_dn', 1);
        }
        $leitura->anexo('anuencia_lider', 1);
        DocumentosDoAnexo::lerOutros($leitura);
        EntregaEContabil::lerContabil($leitura);
    }

    private static function lerViajante(Leitura $leitura): void
    {
        $leitura->data('nascimento', true, true);
        $leitura->texto('rg', true, 30, true);
        $leitura->cpf('cpf');
        if ($leitura->simOuNao('adiantamento', false) === true) {
            $leitura->anexo('formulario_adiantamento', 1, false);
        }
        if ($leitura->simOuNao('seguro_viagem') === true) {
            $leitura->texto('passaporte', true, 30, true);
            $leitura->data('passaporte_validade', true, true);
            $leitura->telefone('telefone_contato');
            $leitura->texto('endereco', true, 500, true);
        }
    }

    /** Forms 83219: com "Outro", o formulário pula a origem, o destino e o horário da ida. */
    private static function lerIda(Leitura $leitura): void
    {
        $leitura->data('data_ida');
        $meio = $leitura->escolha('meio_ida', self::MEIOS);
        if ($meio === 'aeroporto' || $meio === 'rodoviario') {
            $leitura->texto('origem_ida', true, 255);
            $leitura->texto('destino_ida', true, 255);
            $leitura->texto('horarios_ida', true, 255);
        }
    }

    private static function lerVolta(Leitura $leitura): void
    {
        $leitura->data('data_volta');
        $leitura->texto('horarios_volta', true, 255);
        if ($leitura->simOuNao('manter_trajeto') === false) {
            $leitura->escolha('meio_volta', self::MEIOS);
            $leitura->texto('origem_volta', true, 255);
            $leitura->texto('destino_volta', true, 255);
        }
    }
}
