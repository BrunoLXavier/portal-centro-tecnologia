<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Listas;

use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\ListasDoAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\OpcoesDoAcesso;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * As marcas das listas do acesso (RN-88), nas colunas da própria opção: "pede biossegurança" nas áreas restritas e
 * "já tem acesso" nas opções de Hub+ e de áreas comuns.
 */
final class DetalhesDoAcesso implements ListasDoAcesso
{
    private const OPCOES = '#__centro_opcoes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public static function temDetalhes(string $lista): bool
    {
        $comMarcas = [Lista::AreasRestritas->value, Lista::AcessosHub->value, Lista::AcessosComuns->value];

        return in_array($lista, $comMarcas, true);
    }

    public function gravar(int $opcao, bool $pedeBiosseguranca, bool $jaTemAcesso): void
    {
        $linha = (object) [
            'id' => $opcao,
            'pede_biosseguranca' => (int) $pedeBiosseguranca,
            'ja_tem_acesso' => (int) $jaTemAcesso,
        ];
        $this->banco->updateObject(self::OPCOES, $linha, 'id');
    }

    /** As opções ativas das quatro listas do acesso, com as marcas. */
    public function opcoes(): OpcoesDoAcesso
    {
        $listas = [Lista::TiposContratacao, Lista::AcessosHub, Lista::AcessosComuns, Lista::AreasRestritas];
        $nomes = array_map(static fn (Lista $lista): string => $lista->value, $listas);
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'lista', 'pede_biosseguranca', 'ja_tem_acesso'])
            ->from($this->banco->quoteName(self::OPCOES))
            ->whereIn($this->banco->quoteName('lista'), $nomes, ParameterType::STRING)
            ->where('ativa = 1');
        $porLista = array_fill_keys($nomes, []);
        $bio = [];
        $jaTem = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $id = (int) $linha->id;
            $porLista[$linha->lista][] = $id;
            if ((int) $linha->pede_biosseguranca === 1) {
                $bio[] = $id;
            }
            if ((int) $linha->ja_tem_acesso === 1) {
                $jaTem[] = $id;
            }
        }

        return new OpcoesDoAcesso(
            $porLista[Lista::TiposContratacao->value],
            $porLista[Lista::AcessosHub->value],
            $porLista[Lista::AcessosComuns->value],
            $porLista[Lista::AreasRestritas->value],
            $bio,
            $jaTem
        );
    }
}
