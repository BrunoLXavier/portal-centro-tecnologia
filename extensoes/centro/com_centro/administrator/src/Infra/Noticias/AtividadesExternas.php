<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Noticias;

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\AtividadeExterna;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** RN-53: as atividades fora do prédio, uma por notícia enviada; descartar a notícia não as apaga. */
final class AtividadesExternas
{
    public const TABELA = '#__centro_atividades_externas';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function gravar(int $noticiaId, AtividadeExterna $atividade): void
    {
        $linha = (object) [
            'noticia_id' => $noticiaId,
            'tipo' => $atividade->tipo,
            'data' => $atividade->data,
            'nome' => $atividade->nome,
            'formato_id' => $atividade->formatoId,
            'participacao_id' => $atividade->participacaoId,
            'contatos' => (int) $atividade->contatos,
            'empresas' => $atividade->empresas === '' ? null : $atividade->empresas,
        ];
        $this->banco->insertObject(self::TABELA, $linha);
    }

    /** A atividade da notícia, com os nomes do formato e da participação; nulo quando a notícia não tem. */
    public function daNoticia(int $noticiaId): ?object
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['a.*', 'f.nome AS formato', 'p.nome AS participacao'])
            ->from($this->banco->quoteName(self::TABELA, 'a'))
            ->join('LEFT', $this->banco->quoteName('#__centro_opcoes', 'f'), 'f.id = a.formato_id')
            ->join('LEFT', $this->banco->quoteName('#__centro_opcoes', 'p'), 'p.id = a.participacao_id')
            ->where('a.noticia_id = :noticia')
            ->bind(':noticia', $noticiaId, ParameterType::INTEGER);

        return $this->banco->setQuery($consulta)->loadObject();
    }
}
