<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Preenchimento;

/**
 * "Gerar PDF" no site (RN-156, RN-157): confere os valores, gera o PDF e o guarda preso à sessão, sem pedido ainda,
 * com os valores sensíveis cifrados (ADR 0007). Até 20 gerações por sessão por hora, para o conversor não virar
 * serviço aberto.
 */
final class GerarRascunho
{
    public const LIMITE_POR_HORA = 20;

    public function __construct(
        private readonly RepositorioDeModelos $modelos,
        private readonly RepositorioDeGerados $gerados,
        private readonly GerarDocumento $gerar,
        private readonly ArquivosDosModelos $arquivos,
        private readonly Cifra $cifra,
    ) {
    }

    /** @param array<string, string> $valores */
    public function executar(
        int $modeloId,
        array $valores,
        string $sessao,
        ?int $donoId,
        DateTimeImmutable $agora,
    ): DocumentoGerado {
        $modelo = $this->modelos->modelo($modeloId);
        if ($modelo === null || !$modelo->publicado) {
            return new DocumentoGerado(falhou: true);
        }
        $preenchimento = new Preenchimento($modelo, $valores);
        $erros = $preenchimento->erros();
        if ($erros !== []) {
            return new DocumentoGerado(erros: $erros);
        }
        [$comuns, $sensiveis] = $preenchimento->separados();
        if (array_filter($sensiveis) !== [] && !$this->cifra->disponivel()) {
            return new DocumentoGerado(falhou: true);
        }
        if ($this->gerados->daSessaoDesde($sessao, $agora->modify('-1 hour')) >= self::LIMITE_POR_HORA) {
            return new DocumentoGerado(limite: true);
        }
        try {
            $pdf = $this->gerar->pdf($modelo, $preenchimento);
        } catch (ConversaoFalhou) {
            return new DocumentoGerado(falhou: true);
        }
        $arquivo = $this->arquivos->guardarPdf($pdf);
        $id = $this->gerados->gravar(new DocumentoGuardado(
            0,
            $modelo->id,
            $modelo->formulario,
            $modelo->campo,
            null,
            1,
            $sessao,
            $donoId,
            $comuns,
            array_map(fn (string $valor): string => $valor === '' ? '' : $this->cifra->cifrar($valor), $sensiveis),
            $arquivo,
            strlen($pdf),
            $agora
        ));

        return new DocumentoGerado($id, self::paginas($pdf), $modelo->pedeAssinatura);
    }

    /** Conta os objetos de página do PDF; basta para o "N páginas" do campo. */
    public static function paginas(string $pdf): int
    {
        return max(1, preg_match_all('#/Type\s*/Page(?!s)#', $pdf));
    }
}
