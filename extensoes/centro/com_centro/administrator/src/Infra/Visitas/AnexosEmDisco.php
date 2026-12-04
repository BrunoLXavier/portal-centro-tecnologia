<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AnexosDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\RegraDosDocumentos;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-49: os documentos ficam no volume centro_documentos (/var/www/centro-documentos/AAAA-MM/), fora de
 * /var/www/html, com nome aleatório; não há endereço que chegue a eles sem passar pelo painel.
 */
final class AnexosEmDisco implements AnexosDoPedido
{
    public const PASTA = '/var/www/centro-documentos';
    private const TABELA = '#__centro_visitas_documentos';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function guardar(int $visitaId, DocumentoDoEnvio $documento): DocumentoGuardado
    {
        $tipo = (string) $documento->tipoReal();
        $mes = date('Y-m');
        if (!is_dir(self::PASTA . '/' . $mes) && !mkdir(self::PASTA . '/' . $mes, 0750, true)) {
            throw new RuntimeException('Falha ao criar a pasta dos documentos.');
        }
        $arquivo = $mes . '/' . bin2hex(random_bytes(16)) . '.' . (RegraDosDocumentos::TIPOS[$tipo] ?? 'bin');
        $documento->gravarEm(self::PASTA . '/' . $arquivo);
        $linha = (object) [
            'visita_id' => $visitaId,
            'nome_original' => $documento->nomeOriginal(),
            'arquivo' => $arquivo,
            'tipo' => $tipo,
            'bytes' => $documento->bytes(),
            'criado_em' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
        ];
        $this->banco->insertObject(self::TABELA, $linha, 'id');

        return new DocumentoGuardado(
            (int) $linha->id,
            $visitaId,
            $linha->nome_original,
            $arquivo,
            $tipo,
            $linha->bytes
        );
    }

    public function abrir(int $documentoId): ?DocumentoGuardado
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName(self::TABELA))
            ->where('id = :id')
            ->bind(':id', $documentoId, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return $linha === null ? null : new DocumentoGuardado(
            (int) $linha->id,
            (int) $linha->visita_id,
            (string) $linha->nome_original,
            (string) $linha->arquivo,
            (string) $linha->tipo,
            (int) $linha->bytes,
        );
    }
}
