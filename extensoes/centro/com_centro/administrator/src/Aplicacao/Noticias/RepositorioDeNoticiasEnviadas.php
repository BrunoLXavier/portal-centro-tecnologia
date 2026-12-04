<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

use DateTimeImmutable;

/** Porta das notícias enviadas pelo site, guardadas até a administração transformar ou descartar (RN-30). */
interface RepositorioDeNoticiasEnviadas
{
    /** @param array{principal: string, mais: list<array{foto: string, descricao: string}>} $fotos caminhos gravados */
    public function registrar(NoticiaEnviada $noticia, array $fotos, ?int $contaId, DateTimeImmutable $quando): int;

    /** @return list<int> as categorias que o envio pode sugerir (árvore Notícias) */
    public function categoriasAceitas(): array;

    /** @return list<int> as unidades publicadas de "Quem está no prédio" (chamado 65) */
    public function unidadesAceitas(): array;

    /** @return list<int> as opções ativas da lista Cargos (RN-37) */
    public function cargosAceitos(): array;

    /** @return list<int> as edições da Conecta News abertas (RN-35) */
    public function edicoesAbertas(): array;

    /** @return list<int> as opções ativas da lista "Seções da Conecta News" (chamado 68) */
    public function secoesAceitas(): array;
}
