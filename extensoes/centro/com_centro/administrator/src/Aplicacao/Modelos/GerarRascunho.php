<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Preenchimento;

/**
 * "Gerar PDF" no site (RN-156, RN-157): confere os valores, gera o PDF e o guarda preso à sessão, sem pedido ainda,
 * com os valores sensíveis cifrados (ADR 0007). Até 20 gerações por sessão e 200 no site inteiro por hora, para o
 * conversor não virar serviço aberto: a sessão nova a cada pedido não escapa do teto geral.
 */
final class GerarRascunho
{
    public const LIMITE_POR_HORA = 20;
    public const LIMITE_GERAL_POR_HORA = 200;

    public function __construct(
        private readonly RepositorioDeModelos $modelos,
        private readonly RepositorioDeGerados $gerados,
        private readonly GerarDocumento $gerar,
        private readonly ArquivosDosModelos $arquivos,
        private readonly Cifra $cifra,
    ) {
    }

    /** @param array<string, string> $valores */
    public function executar(int $modeloId, array $valores, QuemGera $quem): DocumentoGerado
    {
        $modelo = $this->modelos->modelo($modeloId);
        if ($modelo === null || !$modelo->publicado) {
            return new DocumentoGerado(falhou: true);
        }
        $preenchimento = new Preenchimento($modelo, $valores);
        $erros = $preenchimento->erros();
        if ($erros !== []) {
            return new DocumentoGerado(erros: $erros);
        }
        [, $sensiveis] = $preenchimento->separados();
        $comSensivel = array_filter($sensiveis, static fn (string $valor): bool => $valor !== '') !== [];
        if ($comSensivel && !$this->cifra->disponivel()) {
            return new DocumentoGerado(falhou: true);
        }
        if ($this->passouDoLimite($quem)) {
            return new DocumentoGerado(limite: true);
        }
        try {
            $pdf = $this->gerar->pdf($modelo, $preenchimento);
        } catch (ConversaoFalhou) {
            return new DocumentoGerado(falhou: true);
        }

        return new DocumentoGerado(
            $this->guardar($modelo, $preenchimento, $pdf, $quem),
            self::paginas($pdf),
            $modelo->pedeAssinatura
        );
    }

    /** Conta os objetos de página do PDF; basta para o "N páginas" do campo. */
    public static function paginas(string $pdf): int
    {
        return max(1, preg_match_all('#/Type\s*/Page(?!s)#', $pdf));
    }

    private function passouDoLimite(QuemGera $quem): bool
    {
        $desde = $quem->agora->modify('-1 hour');

        return $this->gerados->geradosDesde($desde, $quem->sessao) >= self::LIMITE_POR_HORA
            || $this->gerados->geradosDesde($desde) >= self::LIMITE_GERAL_POR_HORA;
    }

    private function guardar(ModeloDeDocumento $modelo, Preenchimento $preenchimento, string $pdf, QuemGera $quem): int
    {
        [$comuns, $sensiveis] = $preenchimento->separados();

        return $this->gerados->gravar(new DocumentoGuardado(
            0,
            $modelo->id,
            $modelo->formulario,
            $modelo->campo,
            null,
            1,
            $quem->sessao,
            $quem->donoId,
            $comuns,
            array_map(fn (string $valor): string => $valor === '' ? '' : $this->cifra->cifrar($valor), $sensiveis),
            $this->arquivos->guardarPdf($pdf),
            strlen($pdf),
            $quem->agora
        ));
    }
}
