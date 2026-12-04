<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/** Porta das notícias enviadas pelo site, guardadas até a administração transformar ou descartar (RN-30). */
interface RepositorioDeNoticiasEnviadas
{
    /** @param list<array{foto: string, descricao: string, autorizacao: string}> $fotos gravadas; a primeira é a capa */
    public function registrar(NoticiaEnviada $noticia, array $fotos, ?int $contaId, DateTimeImmutable $quando): int;

    /** @return list<int> as categorias que o envio pode sugerir (árvore Notícias) */
    public function categoriasAceitas(): array;

    /** @return list<int> as unidades publicadas de "Quem está no prédio" (chamado 65) */
    public function unidadesAceitas(): array;

    /** @return list<int> as opções ativas da lista Cargos (RN-37) */
    public function cargosAceitos(): array;

    /** @return list<int> as opções ativas da lista (RN-53) */
    public function opcoesAceitas(Lista $lista): array;

    /** @return list<int> os pedidos que a conta fez pelo site e que já foram realizados (RN-53) */
    public function pedidosRealizadosDaConta(int $contaId): array;
}
