<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Listas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Área, lugares e endereço de cada sala (RN-47, achados 78 e 79), nas colunas da própria opção. Só a lista Salas
 * usa; endereço vazio quer dizer que a sala fica no prédio do Parque.
 */
final class DetalhesDaSala
{
    private const OPCOES = '#__centro_opcoes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function gravar(int $sala, ?int $area, ?int $lugares, string $endereco): void
    {
        $linha = (object) [
            'id' => $sala,
            'area_m2' => $area !== null && $area > 0 ? $area : null,
            'lugares' => $lugares !== null && $lugares > 0 ? $lugares : null,
            'endereco' => trim($endereco) === '' ? null : trim($endereco),
        ];
        $this->banco->updateObject(self::OPCOES, $linha, 'id', true);
    }

    /** @return array<int, array{area: ?int, lugares: ?int, endereco: string}> por ID da sala */
    public function todas(): array
    {
        $lista = Lista::Salas->value;
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'area_m2', 'lugares', 'endereco'])
            ->from($this->banco->quoteName(self::OPCOES))
            ->where('lista = :lista')
            ->bind(':lista', $lista, ParameterType::STRING);
        $detalhes = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $detalhes[(int) $linha->id] = [
                'area' => $linha->area_m2 === null ? null : (int) $linha->area_m2,
                'lugares' => $linha->lugares === null ? null : (int) $linha->lugares,
                'endereco' => (string) $linha->endereco,
            ];
        }

        return $detalhes;
    }
}
