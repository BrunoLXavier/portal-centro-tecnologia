<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/**
 * Recusa o que a tela não deixa fazer, também quando chega por requisição forjada: desligar ou tirar o obrigatório de
 * travado (RN-115), tirar bloco fixo do lugar ou campo do seu bloco (RN-116), reordenar dependente (RN-117) e limite
 * fora do teto (RN-118).
 */
final class ConferenciaDosAjustes
{
    public const ROTULO_MAXIMO = 255;
    public const AJUDA_MAXIMA = 1000;

    /**
     * @param list<Ajuste> $ajustes
     * @return array<string, string> mensagem por "bloco" ou "bloco.campo"
     */
    public static function erros(Catalogo $catalogo, array $ajustes, TetoDoServidor $teto): array
    {
        $erros = [];
        foreach ($ajustes as $ajuste) {
            $chave = MontagemDaConfiguracao::chave($ajuste->bloco, $ajuste->campo);
            $erro = self::erro($catalogo, $ajuste, $teto);
            if ($erro !== null) {
                $erros[$chave] = $erro;
            }
        }

        return $erros;
    }

    private static function erro(Catalogo $catalogo, Ajuste $ajuste, TetoDoServidor $teto): ?string
    {
        $bloco = $catalogo->bloco($ajuste->bloco);
        if ($bloco === null) {
            return 'Este bloco não é deste formulário.';
        }
        if ($ajuste->campo === null) {
            return self::textos($ajuste) ?? self::doBloco($bloco, $ajuste);
        }
        $campo = $bloco->campo($ajuste->campo);
        if ($campo === null) {
            return 'Este campo não é deste bloco.';
        }

        return self::textos($ajuste) ?? self::trava($campo, $ajuste) ?? self::ordemDoCampo($campo, $ajuste)
            ?? ConferenciaDosLimites::erro($campo, $ajuste->limites, $teto);
    }

    private static function doBloco(BlocoDoCatalogo $bloco, Ajuste $ajuste): ?string
    {
        if ($ajuste->ordem !== null && $bloco->posicao !== PosicaoDoBloco::Livre) {
            return $bloco->posicao === PosicaoDoBloco::Primeiro
                ? 'Este bloco fica sempre no início.'
                : 'Este bloco fica sempre no fim.';
        }

        return $ajuste->ordem !== null && $ajuste->ordem < 0 ? 'Ordem inválida.' : null;
    }

    private static function textos(Ajuste $ajuste): ?string
    {
        if (mb_strlen((string) $ajuste->rotulo) > self::ROTULO_MAXIMO) {
            return 'Use até ' . self::ROTULO_MAXIMO . ' caracteres no nome.';
        }
        if (mb_strlen((string) $ajuste->ajuda) > self::AJUDA_MAXIMA) {
            return 'Use até ' . self::AJUDA_MAXIMA . ' caracteres na ajuda.';
        }

        return null;
    }

    private static function trava(CampoDoCatalogo $campo, Ajuste $ajuste): ?string
    {
        if (!$campo->travado()) {
            return null;
        }
        if ($ajuste->aparece === false) {
            return 'Campo travado: aparece sempre.';
        }

        return $campo->obrigatorio && $ajuste->obrigatorio === false ? 'Campo travado: continua obrigatório.' : null;
    }

    private static function ordemDoCampo(CampoDoCatalogo $campo, Ajuste $ajuste): ?string
    {
        if ($ajuste->ordem === null) {
            return null;
        }
        if ($campo->pai !== null) {
            return 'Campo dependente: vai junto com o de cima.';
        }

        return $ajuste->ordem < 0 ? 'Ordem inválida.' : null;
    }
}
