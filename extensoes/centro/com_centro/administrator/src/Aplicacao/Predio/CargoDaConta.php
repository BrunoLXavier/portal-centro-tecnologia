<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\CargoDeGestor;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenacao;

/**
 * RN-145 (chamado 108, 11A): a conta cujo e-mail é o de um gestor, sem diferença de maiúsculas, tem o cargo e a
 * primeira coordenação dele; as demais ficam com o cargo do perfil, que não vale quando é Coordenador ou Gerente.
 */
final class CargoDaConta
{
    public function __construct(private readonly RepositorioDoPredio $predio)
    {
    }

    public function executar(string $email, ?string $cargoDoPerfil): CargoNaConta
    {
        $email = mb_strtolower(trim($email));
        foreach ($email === '' ? [] : $this->predio->coordenadores() as $gestor) {
            if (mb_strtolower(trim($gestor->email)) !== $email) {
                continue;
            }
            $coordenacoes = array_values(array_filter(
                $this->predio->coordenacoes(),
                static fn (Coordenacao $coordenacao): bool => in_array($gestor->id, $coordenacao->gestores, true)
            ));

            return new CargoNaConta(
                $gestor->cargo->value,
                true,
                $coordenacoes[0]->id ?? null,
                $coordenacoes[0]->nome ?? ''
            );
        }
        $valeNoPerfil = $cargoDoPerfil !== null && trim($cargoDoPerfil) !== ''
            && !CargoDeGestor::reservado($cargoDoPerfil);

        return new CargoNaConta($valeNoPerfil ? $cargoDoPerfil : null);
    }
}
