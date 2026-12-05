<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Coordenadores fictícios de "Quem está no prédio" (RN-42, RN-43), nas duas primeiras unidades. Reconhecidos pelo
 * e-mail em exemplo.invalid: apagados e recriados a cada execução.
 */
trait ComCoordenadoresDeExemplo
{
    /** Posição da unidade na ordem, nome, e-mail, ramal e se está em destaque (RN-143). */
    private const COORDENADORES = [
        [0, 'Pessoa Exemplo A', 'pessoa.a@exemplo.invalid', '1234', 0],
        [0, 'Pessoa Exemplo B', 'pessoa.b@exemplo.invalid', '1235', 0],
        [1, 'Pessoa Exemplo C', 'pessoa.c@exemplo.invalid', '1300', 1],
    ];

    abstract private function banco(): DatabaseInterface;

    private function criarCoordenadoresDeExemplo(): int
    {
        $banco = $this->banco();
        $tabela = RepositorioDoPredioJoomla::COORDENADORES;
        $banco->setQuery(
            $banco->getQuery(true)->delete($banco->quoteName($tabela))->where("email LIKE '%@exemplo.invalid'")
        )->execute();
        $unidades = $banco->setQuery(
            $banco->getQuery(true)->select('id')->from($banco->quoteName(RepositorioDoPredioJoomla::UNIDADES))
                ->order(['ordem ASC', 'id ASC'])
        )->loadColumn();
        $criados = 0;
        foreach (self::COORDENADORES as $ordem => [$posicao, $nome, $email, $ramal, $destaque]) {
            if (!isset($unidades[$posicao])) {
                continue;
            }
            $linha = (object) [
                'unidade_id' => (int) $unidades[$posicao],
                'nome' => $nome,
                'email' => $email,
                'ramal' => $ramal,
                'destaque' => $destaque,
                'ordem' => $ordem + 1,
            ];
            $banco->insertObject($tabela, $linha);
            $criados++;
        }

        return $criados;
    }
}
