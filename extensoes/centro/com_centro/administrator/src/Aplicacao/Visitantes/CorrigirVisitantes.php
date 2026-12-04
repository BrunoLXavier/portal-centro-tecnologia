<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateInterval;
use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Dominio\Visitantes\CodigoDeCorrecao;

/**
 * "Corrigir visitantes" (RN-100): até o fim do pedido, quem pediu troca a lista de visitantes. Sem login, número e
 * código abrem a lista; cinco códigos errados bloqueiam o pedido por uma hora. Com login, só o dono do pedido.
 */
final class CorrigirVisitantes
{
    public const LIBERADO = 'liberado';
    public const RECUSADO = 'recusado';
    public const BLOQUEADO = 'bloqueado';
    public const ENCERRADO = 'encerrado';

    public function __construct(
        private readonly RepositorioDeVisitantes $repositorio,
        private readonly GuardarVisitantes $guardar,
        private readonly Relogio $relogio,
    ) {
    }

    /** @return string uma das constantes: liberado, recusado, bloqueado ou encerrado */
    public function abrirComCodigo(int $numero, string $codigo): string
    {
        $guardado = $numero > 0 ? $this->repositorio->codigo($numero) : null;
        if ($guardado === null) {
            return self::RECUSADO;
        }
        $agora = $this->relogio->agora();
        if ($guardado->bloqueadoAte !== null && $guardado->bloqueadoAte > $agora) {
            return self::BLOQUEADO;
        }
        if (!CodigoDeCorrecao::confere($codigo, $guardado->resumo)) {
            $tentativas = $guardado->tentativas + 1;
            $bloqueio = $tentativas >= CodigoDeCorrecao::MAXIMO_DE_TENTATIVAS
                ? $agora->add(new DateInterval('PT' . CodigoDeCorrecao::MINUTOS_DE_BLOQUEIO . 'M')) : null;
            $this->repositorio->registrarTentativa($numero, $bloqueio === null ? $tentativas : 0, $bloqueio);

            return $bloqueio === null ? self::RECUSADO : self::BLOQUEADO;
        }
        $this->repositorio->registrarTentativa($numero, 0, null);

        return $this->terminou($guardado->fimDoPedido) ? self::ENCERRADO : self::LIBERADO;
    }

    /** Com login: o pedido é da conta e ainda não terminou. */
    public function podePelaConta(int $numero, int $contaId): bool
    {
        $fim = $this->repositorio->fimDoPedidoDaConta($numero, $contaId);

        return $fim !== null && !$this->terminou($fim);
    }

    /** Sem login: o código já abriu a lista nesta sessão; o pedido ainda não pode ter terminado. */
    public function aindaAberto(int $numero): bool
    {
        $guardado = $this->repositorio->codigo($numero);

        return $guardado !== null && !$this->terminou($guardado->fimDoPedido);
    }

    /** @return list<VisitanteGravado> */
    public function lista(int $numero): array
    {
        return $this->repositorio->daVisita($numero);
    }

    public function salvar(int $numero, ListaDeVisitantes $lista): void
    {
        $this->guardar->substituir($numero, $lista, $this->relogio->agora());
    }

    /** O fim do pedido é relógio de parede do prédio; o agora vem com fuso e é refeito sem ele. */
    private function terminou(DateTimeImmutable $fim): bool
    {
        return $fim <= new DateTimeImmutable($this->relogio->agora()->format('Y-m-d H:i:s'));
    }
}
