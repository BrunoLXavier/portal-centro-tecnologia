<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Avisos;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\TextosAjustados;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Marcadores;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoSimples;

\defined('_JEXEC') or die;

/**
 * O assunto e o texto que a administração escreveu para um e-mail de aviso (RN-121, RN-124). Sem mudança, o aviso
 * sai como hoje; com o texto mudado, ele substitui a frase, a tabela e o botão, e o {link} leva à ficha.
 */
final class TextoDoAviso
{
    public function __construct(private readonly TextosAjustados $textos)
    {
    }

    /**
     * @param array{0: string, 1: string} $onde formulário e e-mail, como no catálogo ("manutencao", "pedido_novo")
     * @param array<string, string> $valores por marcador, sem as chaves e sem o link, que sai da mensagem
     */
    public function aplicar(MensagemDoAviso $padrao, array $onde, array $valores): MensagemDoAviso
    {
        [$formulario, $email] = $onde;
        $mudados = [];
        foreach ($this->textos->doFormulario($formulario) as $texto) {
            $mudados[$texto->chave] = $texto->texto;
        }
        $assunto = $mudados[$email . '_assunto'] ?? null;
        $corpo = $mudados[$email . '_texto'] ?? null;
        if ($assunto === null && $corpo === null) {
            return $padrao;
        }
        $valores['link'] = $padrao->link();

        return new MensagemDoAviso(
            $padrao->para,
            $assunto === null ? $padrao->assunto
                : Marcadores::trocar((string) preg_replace('/\s*\n\s*/', ' ', $assunto), $valores),
            $padrao->frase,
            $padrao->linhas,
            $padrao->caminhoNoPainel,
            $padrao->botao,
            $corpo === null ? null : TextoSimples::paragrafos($corpo, $valores),
        );
    }
}
