<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\MudancaDeEstadoDoAdministrativo;

/**
 * Onde ficam os pedidos administrativos (RN-105 a RN-111). As respostas chegam com os campos sensíveis já cifrados;
 * o repositório recusa gravar campo sensível sem cifra (riscos do plano da fase 5).
 */
interface RepositorioDeAdministrativos
{
    /** @return int o número do pedido */
    public function registrar(PedidoGuardado $pedido, ?int $contaId, DateTimeImmutable $quando): int;

    /** RN-110: o texto vale para "aguardando correção" e "não atendido"; nos outros estados, ele se apaga. */
    public function mudarEstado(int $numero, MudancaDeEstadoDoAdministrativo $mudanca, DateTimeImmutable $quando): void;

    /** @return list<AdministrativoResumido> os pedidos feitos por esta conta, do mais novo ao mais antigo */
    public function daConta(int $contaId): array;

    /**
     * RN-147: as respostas guardadas do pedido (os cifrados vêm cifrados), para saber que documentos ele pede.
     *
     * @return array<string, mixed>
     */
    public function respostasDe(int $numero): array;

    /** O pedido, só quando é desta conta (RN-110). */
    public function daContaPorNumero(int $numero, int $contaId): ?AdministrativoResumido;

    /**
     * RN-110: guarda o comentário numa rodada nova e põe o pedido de volta em "recebido", em destaque.
     *
     * @return int a rodada da correção
     */
    public function registrarCorrecao(int $numero, string $comentario, DateTimeImmutable $quando): int;

    /**
     * RN-111: tira os campos cifrados das respostas dos pedidos concluídos ou não atendidos antes do limite, e anota
     * quais foram apagados.
     *
     * @return int quantos pedidos mudaram
     */
    public function apagarSensiveis(DateTimeImmutable $limite, DateTimeImmutable $quando): int;
}
