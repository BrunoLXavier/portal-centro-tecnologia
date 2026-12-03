<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao\Portas;

use Blx\Component\Achados\Administrator\Dominio\Achado;
use Blx\Component\Achados\Administrator\Dominio\Comentario;
use Blx\Component\Achados\Administrator\Dominio\DadosDoRegistro;
use Blx\Component\Achados\Administrator\Dominio\MudancaDeEstado;
use DateTimeImmutable;

/** Chamados gravados. O histórico e a conversa só recebem entradas novas: nada se altera nem se apaga. */
interface RepositorioDeAchados
{
    public function registrar(Achado $achado, DadosDoRegistro $dados): int;

    public function anexarImagem(int $achadoId, string $nome): void;

    public function buscar(int $achadoId): ?Achado;

    public function acrescentarMudanca(int $achadoId, MudancaDeEstado $mudanca): void;

    public function acrescentarComentario(int $achadoId, Comentario $comentario): void;

    public function quantosDesde(int $autorId, DateTimeImmutable $inicio): int;

    /** @return list<array{id: int, imagem: string, encerradoEm: DateTimeImmutable}> chamados encerrados com imagem */
    public function encerradosComImagem(): array;

    public function retirarImagem(int $achadoId): void;
}
