<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Uri\Uri;
use Joomla\Input\Input;

\defined('_JEXEC') or die;

/**
 * Busca e "Ver mais" de uma lista do site (RF-53, chamados 28 e 38): lê "buscar_<nome>" e "ver_<nome>" do
 * endereço, começa com 10 itens e cresce de 10 em 10. O modelo traz um item a mais que o limite, e cortar()
 * usa esse item só para saber se há mais.
 */
final class ListaDaTela
{
    public const PASSO = 10;
    private const MAXIMO = 500;
    private const TAMANHO_DA_BUSCA = 100;

    public bool $temMais = false;

    private function __construct(
        public readonly string $nome,
        public readonly string $busca,
        public readonly int $limite
    ) {
    }

    public static function ler(Input $entrada, string $nome): self
    {
        $busca = mb_substr(trim($entrada->getString('buscar_' . $nome, '')), 0, self::TAMANHO_DA_BUSCA);
        $limite = min(self::MAXIMO, max(self::PASSO, $entrada->getInt('ver_' . $nome, self::PASSO)));

        return new self($nome, $busca, $limite);
    }

    /**
     * @param list<object> $itens até limite + 1
     * @return list<object>
     */
    public function cortar(array $itens): array
    {
        $this->temMais = count($itens) > $this->limite;

        return array_slice($itens, 0, $this->limite);
    }

    public function campoDaBusca(): string
    {
        return 'buscar_' . $this->nome;
    }

    /** O endereço atual com mais 10 itens nesta lista, mantendo a busca e as outras listas. */
    public function enderecoDeVerMais(): string
    {
        $endereco = clone Uri::getInstance();
        $endereco->setVar('ver_' . $this->nome, (string) ($this->limite + self::PASSO));
        $endereco->setFragment($this->nome);

        return $endereco->toString();
    }

    /** @return array<string, string> os parâmetros que o formulário de busca precisa repetir (as outras listas) */
    public function outrosParametros(): array
    {
        $parametros = [];
        foreach (Uri::getInstance()->getQuery(true) as $chave => $valor) {
            $daLista = $chave === 'buscar_' . $this->nome || $chave === 'ver_' . $this->nome;
            if (!$daLista && is_string($valor)) {
                $parametros[$chave] = $valor;
            }
        }

        return $parametros;
    }
}
