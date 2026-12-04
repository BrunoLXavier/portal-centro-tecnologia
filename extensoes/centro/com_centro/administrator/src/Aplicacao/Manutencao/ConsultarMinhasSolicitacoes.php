<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Manutencao;

/** RN-63: os pedidos de manutenção da própria conta, do mais novo ao mais antigo; nunca os de outra conta. */
final class ConsultarMinhasSolicitacoes
{
    private const RESUMO = 60;

    public function __construct(private readonly RepositorioDeManutencao $repositorio)
    {
    }

    /** @return list<Solicitacao> */
    public function executar(int $contaId): array
    {
        return $contaId > 0 ? $this->repositorio->daConta($contaId) : [];
    }

    /** O começo da descrição, cortado no fim de uma palavra, para a lista. */
    public static function resumo(string $descricao): string
    {
        $linha = trim((string) preg_replace('/\s+/u', ' ', $descricao));
        if (mb_strlen($linha) <= self::RESUMO) {
            return $linha;
        }
        $corte = mb_substr($linha, 0, self::RESUMO);
        $espaco = mb_strrpos($corte, ' ');

        return rtrim($espaco === false ? $corte : mb_substr($corte, 0, $espaco), ' ,.;:') . '…';
    }
}
