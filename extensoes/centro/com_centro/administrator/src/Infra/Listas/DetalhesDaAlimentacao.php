<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Listas;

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
}
