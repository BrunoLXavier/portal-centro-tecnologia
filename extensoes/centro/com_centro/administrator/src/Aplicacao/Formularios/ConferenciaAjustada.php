<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TetoDoServidor;

/**
 * Junta as conferências de hoje com a configuração (RN-120). Campo sem ajuste fica como hoje. Campo desligado não se
 * confere. No campo ajustado, a configuração compara o valor com o padrão do catálogo: o que o padrão recusa e o
 * ajuste aceita (obrigatório tirado, limite aumentado) perde a mensagem de hoje; o que o ajuste recusa e o padrão
 * aceitava ganha a da configuração; nos outros casos fica a de hoje, que também cobre o formato (e-mail, opção) e
 * as regras próprias do formulário.
 */
final class ConferenciaAjustada
{
    /**
     * @param array<string, string> $nomes o nome do campo no formulário, quando difere da chave do catálogo (o nome
     *     do Solicitante é "demandante" na visita); com $prefixo, cada nome vira "<prefixo><nome>"
     */
    public function __construct(
        private readonly ConfiguracaoEfetiva $configuracao,
        private readonly array $nomes = [],
        private readonly string $prefixo = '',
    ) {
    }

    /**
     * @param array<string, string> $deHoje as mensagens das conferências de hoje, pelo nome no formulário
     * @param array<string, mixed> $valores pelo nome no formulário (sem o prefixo)
     * @param array<string, list<int>> $arquivos os tamanhos em bytes, por nome do campo de anexo
     * @param list<string> $fechados chaves do catálogo que uma regra do formulário fechou
     * @return array<string, string>
     */
    public function juntar(array $deHoje, array $valores, array $arquivos = [], array $fechados = []): array
    {
        $ajustados = $this->configuracao->ajustados();
        if ($ajustados === []) {
            return $deHoje;
        }
        $porChave = [];
        foreach ($this->configuracao->todosOsCampos() as $campo) {
            $nome = $this->nome($campo->chave());
            $porChave[$campo->chave()] = $valores[$nome] ?? null;
            $arquivos[$campo->chave()] = $arquivos[$nome] ?? [];
        }
        $ajustada = $this->configuracao->conferir($porChave, $arquivos, $fechados);
        $semAjuste = ConfiguracaoEfetiva::de($this->configuracao->catalogo, [], [], self::semTeto())
            ->conferir($porChave, $arquivos, $fechados);
        foreach ($ajustados as $chave) {
            $nome = $this->prefixo . $this->nome($chave);
            $mensagem = $this->escolher($chave, $deHoje[$nome] ?? null, $ajustada[$chave] ?? null, $semAjuste);
            unset($deHoje[$nome]);
            if ($mensagem !== null) {
                $deHoje[$nome] = $mensagem;
            }
        }

        return $deHoje;
    }

    /** @param array<string, string> $semAjuste */
    private function escolher(string $chave, ?string $deHoje, ?string $ajustada, array $semAjuste): ?string
    {
        if (!($this->configuracao->campo($chave)->aparece ?? true)) {
            return null;
        }
        $padraoRecusa = isset($semAjuste[$chave]);
        if ($ajustada === null) {
            return $padraoRecusa ? null : $deHoje;
        }

        // O padrão também recusa: a recusa não vem do ajuste, e vale a conferência de hoje, que sabe as regras
        // próprias do formulário (a justificativa exigida só em Urgente).
        return $padraoRecusa ? $deHoje : $ajustada;
    }

    /** O padrão do catálogo sem o servidor: o teto do PHP já vale no envio, antes de chegar aqui. */
    private static function semTeto(): TetoDoServidor
    {
        return new TetoDoServidor(PHP_INT_MAX, PHP_INT_MAX);
    }

    private function nome(string $chave): string
    {
        return $this->nomes[$chave] ?? $chave;
    }
}
