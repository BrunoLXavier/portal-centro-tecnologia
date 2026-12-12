-- O mod_articles do Joomla 6.2 faz `$images->float_intro .= ...` e avisa "Undefined property" quando o artigo não
-- tem a chave. O formulário do painel sempre a grava (vazia); faltava nas notícias criadas por "Transformar em
-- notícia" e nas gravadas pelo console. O JSON_INSERT só acrescenta as chaves que faltam, vazias.
UPDATE `#__content`
  SET `images` = JSON_INSERT(`images`, '$.float_intro', '', '$.float_fulltext', '')
  WHERE JSON_VALID(`images`)
    AND (JSON_EXTRACT(`images`, '$.float_intro') IS NULL OR JSON_EXTRACT(`images`, '$.float_fulltext') IS NULL);
