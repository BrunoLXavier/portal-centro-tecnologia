<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Noticias;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Os campos da notícia para a Conecta News (RN-34, RN-44, chamado 68): a seção, as fotos a mais, cada uma com a
 * descrição, e o botão. O subformulário "Mais fotos" grava JSON, com os filhos pela chave "field<ID>".
 */
final class ExtrasDaNoticia
{
    public const CAMPO_SECAO = 'secao-conecta';
    public const CAMPO_FOTOS = 'mais-fotos';
    public const CAMPO_FOTO = 'mais-fotos-foto';
    public const CAMPO_DESCRICAO = 'mais-fotos-descricao';
    public const CAMPO_BOTAO_TEXTO = 'botao-texto';
    public const CAMPO_BOTAO_ENDERECO = 'botao-endereco';
    public const LIMITE_DE_FOTOS = 10;

    private const CAMPOS = [self::CAMPO_SECAO, self::CAMPO_FOTOS, self::CAMPO_BOTAO_TEXTO, self::CAMPO_BOTAO_ENDERECO];

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    /**
     * @param list<int> $artigos
     * @return array<int, array{secao: int, fotos: list<array{foto: string, descricao: string}>, botaoTexto: string,
     *     botaoEndereco: string}>
     */
    public function deArtigos(array $artigos): array
    {
        $extras = [];
        foreach ($artigos as $artigo) {
            $extras[$artigo] = ['secao' => 0, 'fotos' => [], 'botaoTexto' => '', 'botaoEndereco' => ''];
        }
        if ($artigos === []) {
            return $extras;
        }
        $filhos = $this->chavesDosFilhos();
        foreach ($this->valores($artigos) as $linha) {
            $artigo = (int) $linha->item_id;
            $valor = (string) $linha->value;
            match ((string) $linha->name) {
                self::CAMPO_SECAO => $extras[$artigo]['secao'] = (int) $valor,
                self::CAMPO_FOTOS => $extras[$artigo]['fotos'] = self::fotos($valor, $filhos),
                self::CAMPO_BOTAO_TEXTO => $extras[$artigo]['botaoTexto'] = trim($valor),
                default => $extras[$artigo]['botaoEndereco'] = trim($valor),
            };
        }

        return $extras;
    }

    /**
     * @param list<int> $artigos
     * @return list<object>
     */
    private function valores(array $artigos): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['v.item_id', 'f.name', 'v.value'])
            ->from($this->banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $this->banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.context = 'com_content.article'")
            ->whereIn('f.name', self::CAMPOS, ParameterType::STRING)
            ->whereIn('v.item_id', array_map('strval', $artigos), ParameterType::STRING);

        return array_values($this->banco->setQuery($consulta)->loadObjectList());
    }

    /** @return array{foto: string, descricao: string} as chaves "field<ID>" dos filhos do subformulário */
    public function chavesDosFilhos(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'name'])
            ->from($this->banco->quoteName('#__fields'))
            ->where("context = 'com_content.article'")
            ->whereIn('name', [self::CAMPO_FOTO, self::CAMPO_DESCRICAO], ParameterType::STRING);
        $ids = $this->banco->setQuery($consulta)->loadAssocList('name', 'id');

        return [
            'foto' => 'field' . ($ids[self::CAMPO_FOTO] ?? ''),
            'descricao' => 'field' . ($ids[self::CAMPO_DESCRICAO] ?? ''),
        ];
    }

    /**
     * @param array{foto: string, descricao: string} $filhos
     * @return list<array{foto: string, descricao: string}>
     */
    private static function fotos(string $json, array $filhos): array
    {
        $linhas = json_decode($json, true);
        $fotos = [];
        foreach (is_array($linhas) ? $linhas : [] as $linha) {
            $foto = is_array($linha) ? trim((string) ($linha[$filhos['foto']] ?? '')) : '';
            if ($foto !== '') {
                $fotos[] = ['foto' => $foto, 'descricao' => trim((string) ($linha[$filhos['descricao']] ?? ''))];
            }
        }

        return array_slice($fotos, 0, self::LIMITE_DE_FOTOS);
    }
}
