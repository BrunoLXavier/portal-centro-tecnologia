<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/**
 * RN-113: lê, grava e apaga os "Dados para viagem" de uma conta, sempre cifrados. Apagar tira da conta e não dos
 * pedidos já enviados, que guardam a própria cópia. Sem a chave, a seção não lê nem grava.
 */
final class DadosDeViagemDaConta
{
    public function __construct(
        private readonly RepositorioDeDadosDeViagem $repositorio,
        private readonly Cifra $cifra,
        private readonly Relogio $relogio,
    ) {
    }

    public function disponivel(): bool
    {
        return $this->cifra->disponivel();
    }

    public function ler(int $contaId): ?DadosParaViagem
    {
        $cifrados = $this->disponivel() ? $this->repositorio->cifradosDaConta($contaId) : null;
        $json = $cifrados === null ? null : $this->cifra->decifrar($cifrados);

        return $json === null ? null : DadosParaViagem::deJson($json);
    }

    /** @return array<string, string> os erros por campo; vazio quando gravou */
    public function guardar(int $contaId, DadosParaViagem $dados): array
    {
        $erros = $dados->erros();
        if ($erros !== [] || !$this->disponivel()) {
            return $erros !== [] ? $erros : ['nascimento' => 'Os dados para viagem estão fora do ar no momento.'];
        }
        if ($dados->vazio()) {
            $this->repositorio->apagar($contaId);

            return [];
        }
        $this->repositorio->gravar($contaId, $this->cifra->cifrar($dados->paraJson()), $this->relogio->agora());

        return [];
    }

    public function apagar(int $contaId): void
    {
        $this->repositorio->apagar($contaId);
    }
}
