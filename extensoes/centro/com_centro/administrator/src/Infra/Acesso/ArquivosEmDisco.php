<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Acesso;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\ArquivosDoAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\RegraDoDeAcordo;
use Firjan\Component\Centro\Administrator\Infra\Visitas\AnexosEmDisco;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-89: os arquivos do de acordo ficam no volume dos documentos, na pasta acessos/AAAA-MM/, fora de /var/www/html,
 * com nome aleatório; só saem pelo painel, para o grupo Segurança (RF-56).
 */
final class ArquivosEmDisco implements ArquivosDoAcesso
{
    private const PASTA = AnexosEmDisco::PASTA . '/acessos';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function guardar(int $acessoId, DocumentoDoEnvio $documento): void
    {
        $tipo = (string) $documento->tipoReal();
        $mes = date('Y-m');
        if (!is_dir(self::PASTA . '/' . $mes) && !mkdir(self::PASTA . '/' . $mes, 0750, true)) {
            throw new RuntimeException('Falha ao criar a pasta dos arquivos do acesso.');
        }
        $arquivo = $mes . '/' . bin2hex(random_bytes(16)) . '.' . (RegraDoDeAcordo::TIPOS[$tipo] ?? 'bin');
        $documento->gravarEm(self::PASTA . '/' . $arquivo);
        $linha = (object) [
            'acesso_id' => $acessoId,
            'nome_original' => $documento->nomeOriginal(),
            'arquivo' => $arquivo,
            'tipo' => $tipo,
            'bytes' => $documento->bytes(),
            'criado_em' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
        ];
        $this->banco->insertObject(RepositorioDeAcessosJoomla::ARQUIVOS, $linha, 'id');
    }

    public function abrir(int $arquivoId): ?DocumentoGuardado
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName(RepositorioDeAcessosJoomla::ARQUIVOS))
            ->where('id = :id')
            ->bind(':id', $arquivoId, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return $linha === null ? null : self::paraDocumento($linha);
    }

    public function doAcesso(int $acessoId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName(RepositorioDeAcessosJoomla::ARQUIVOS))
            ->where('acesso_id = :acesso')
            ->bind(':acesso', $acessoId, ParameterType::INTEGER)
            ->order('id');

        return array_map(self::paraDocumento(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function caminho(DocumentoGuardado $documento): string
    {
        return self::PASTA . '/' . self::conferido($documento->arquivo);
    }

    public function apagarDoDisco(string $arquivo): void
    {
        $caminho = self::PASTA . '/' . self::conferido($arquivo);
        if (is_file($caminho) && !unlink($caminho)) {
            throw new RuntimeException('Falha ao apagar um arquivo do acesso.');
        }
    }

    /** O nome vem do banco, mas a conferência impede sair da pasta mesmo se ele for adulterado. */
    private static function conferido(string $arquivo): string
    {
        if (preg_match('#^\d{4}-\d{2}/[0-9a-f]{32}\.[a-z]{3,4}$#', $arquivo) !== 1) {
            throw new RuntimeException('Arquivo com caminho inválido.');
        }

        return $arquivo;
    }

    private static function paraDocumento(object $linha): DocumentoGuardado
    {
        return new DocumentoGuardado(
            (int) $linha->id,
            (int) $linha->acesso_id,
            (string) $linha->nome_original,
            (string) $linha->arquivo,
            (string) $linha->tipo,
            (int) $linha->bytes,
        );
    }
}
