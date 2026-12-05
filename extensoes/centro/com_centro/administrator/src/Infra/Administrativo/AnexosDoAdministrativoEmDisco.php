<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Administrativo;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\AnexoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\ArquivosDoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegraDosAnexos;
use Firjan\Component\Centro\Administrator\Infra\Visitas\AnexosEmDisco;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-109: os anexos ficam no volume dos documentos, na pasta administrativos/AAAA-MM/, fora de /var/www/html, com
 * nome aleatório; só saem pelo painel, com o nome no padrão "Adm-nº-campo-ordem" (resposta 6A).
 */
final class AnexosDoAdministrativoEmDisco implements ArquivosDoAdministrativo
{
    private const PASTA = AnexosEmDisco::PASTA . '/administrativos';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function guardar(int $administrativoId, string $campo, int $rodada, DocumentoDoEnvio $documento): void
    {
        $tipo = (string) $documento->tipoReal();
        $mes = date('Y-m');
        if (!is_dir(self::PASTA . '/' . $mes) && !mkdir(self::PASTA . '/' . $mes, 0750, true)) {
            throw new RuntimeException('Falha ao criar a pasta dos anexos do administrativo.');
        }
        $arquivo = $mes . '/' . bin2hex(random_bytes(16)) . '.' . (RegraDosAnexos::TIPOS[$tipo] ?? 'bin');
        $documento->gravarEm(self::PASTA . '/' . $arquivo);
        $linha = (object) [
            'administrativo_id' => $administrativoId,
            'campo' => $campo,
            'rodada' => $rodada,
            'nome_original' => $documento->nomeOriginal(),
            'arquivo' => $arquivo,
            'tipo' => $tipo,
            'bytes' => $documento->bytes(),
            'criado_em' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
        ];
        $this->banco->insertObject(RepositorioDeAdministrativosJoomla::ANEXOS, $linha, 'id');
    }

    public function abrir(int $anexoId): ?AnexoGuardado
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName(RepositorioDeAdministrativosJoomla::ANEXOS))
            ->where('id = :id')
            ->bind(':id', $anexoId, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return is_object($linha) ? self::paraAnexo($linha) : null;
    }

    public function doPedido(int $administrativoId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName(RepositorioDeAdministrativosJoomla::ANEXOS))
            ->where('administrativo_id = :pedido')
            ->bind(':pedido', $administrativoId, ParameterType::INTEGER)
            ->order('id');

        return array_map(self::paraAnexo(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function caminho(AnexoGuardado $anexo): string
    {
        // O nome vem do banco, mas a conferência impede sair da pasta mesmo se ele for adulterado.
        if (preg_match('#^\d{4}-\d{2}/[0-9a-f]{32}\.[a-z]{3,4}$#', $anexo->arquivo) !== 1) {
            throw new RuntimeException('Anexo com caminho inválido.');
        }

        return self::PASTA . '/' . $anexo->arquivo;
    }

    private static function paraAnexo(object $linha): AnexoGuardado
    {
        return new AnexoGuardado(
            (int) $linha->id,
            (int) $linha->administrativo_id,
            (string) $linha->campo,
            (int) $linha->rodada,
            (string) $linha->nome_original,
            (string) $linha->arquivo,
            (string) $linha->tipo,
            (int) $linha->bytes,
        );
    }
}
