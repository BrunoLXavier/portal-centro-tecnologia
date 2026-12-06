<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\RepositorioDeGerados;

/** Repositório falso dos PDFs gerados no site (RN-156, RN-157); anota os anexados. */
final class GeradosEmMemoria implements RepositorioDeGerados
{
    /** @var array<int, DocumentoGuardado> */
    public array $documentos = [];

    /** @var list<array{int, int, ?int}> id, pedido e dono de cada anexar */
    public array $anexados = [];

    /** O estado do pedido de todos os documentos; null é pedido que não existe. */
    public ?string $estado = null;

    /** @var array<string, int> gerados na última hora, por sessão; a chave '' é o site inteiro */
    private array $contagem;

    /** @param array<string, int> $contagem */
    public function __construct(array $contagem = [])
    {
        $this->contagem = $contagem;
    }

    public function gravar(DocumentoGuardado $documento): int
    {
        $id = count($this->documentos) + 1;
        $this->documentos[$id] = $documento;

        return $id;
    }

    public function documento(int $id): ?DocumentoGuardado
    {
        return $this->documentos[$id] ?? null;
    }

    public function doPedido(string $formulario, int $pedidoId): array
    {
        return array_values(array_filter(
            $this->documentos,
            static fn (DocumentoGuardado $documento): bool => $documento->formulario === $formulario
                && $documento->pedidoId === $pedidoId
        ));
    }

    public function geradosDesde(DateTimeImmutable $desde, ?string $sessao = null): int
    {
        return $this->contagem[$sessao ?? ''] ?? 0;
    }

    public function anexar(int $id, int $pedidoId, ?int $donoId, int $versao = 1): void
    {
        $this->anexados[] = [$id, $pedidoId, $donoId];
        $documento = $this->documentos[$id] ?? null;
        if ($documento !== null) {
            $this->documentos[$id] = new DocumentoGuardado(
                $id,
                $documento->modeloId,
                $documento->formulario,
                $documento->campo,
                $pedidoId,
                $versao,
                $documento->sessao,
                $donoId,
                $documento->valores,
                $documento->cifrados,
                $documento->arquivo,
                $documento->bytes,
                $documento->criadoEm
            );
        }
    }

    public function estadoDoPedido(string $formulario, int $pedidoId): ?string
    {
        return $this->estado;
    }

    public function apagarValoresDoPedido(string $formulario, int $pedidoId): void
    {
    }

    public function apagarValoresDosPedidosNoFim(): int
    {
        return 0;
    }

    public function rascunhosAntesDe(DateTimeImmutable $instante): array
    {
        return [];
    }

    public function apagar(int $id): void
    {
        unset($this->documentos[$id]);
    }
}
