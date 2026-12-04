<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Listas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Se a opção de alimentação pede dados contábeis (RN-28), na coluna da própria opção. Só a lista Alimentação usa. */
final class DetalhesDaAlimentacao
{
    private const OPCOES = '#__centro_opcoes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function gravar(int $opcao, bool $pedeContabeis): void
    {
        $linha = (object) ['id' => $opcao, 'pede_contabeis' => (int) $pedeContabeis];
        $this->banco->updateObject(self::OPCOES, $linha, 'id');
    }

    /** @return list<int> as opções de alimentação ativas que pedem dados contábeis */
    public function quePedemContabeis(): array
    {
        $lista = Lista::Alimentacao->value;
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from($this->banco->quoteName(self::OPCOES))
            ->where('lista = :lista AND pede_contabeis = 1 AND ativa = 1')
            ->bind(':lista', $lista);

        return array_map('intval', $this->banco->setQuery($consulta)->loadColumn());
    }
}
