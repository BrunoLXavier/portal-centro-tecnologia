<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/**
 * O que o pedido de acesso usa para ser guardado: o pedido com o CPF cifrado (ADR 0007), os arquivos do de acordo
 * e as listas com as marcas que valem na conferência (RN-88).
 */
final readonly class GuardaDoAcesso
{
    public function __construct(
        public RepositorioDeAcessos $repositorio,
        public ArquivosDoAcesso $arquivos,
        public Cifra $cifra,
        public ListasDoAcesso $listas,
    ) {
    }

    /** RN-90: sem a chave, nada é gravado. */
    public function disponivel(): bool
    {
        return $this->cifra->disponivel();
    }

    /** @param list<DocumentoDoEnvio> $documentos */
    public function gravar(PedidoDeAcesso $pedido, array $documentos, ?int $contaId, DateTimeImmutable $quando): int
    {
        $numero = $this->repositorio->gravar($pedido, CpfGuardado::de($pedido->cpf, $this->cifra), $contaId, $quando);
        foreach ($documentos as $documento) {
            $this->arquivos->guardar($numero, $documento);
        }

        return $numero;
    }
}
