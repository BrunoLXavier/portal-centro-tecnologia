<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Infra;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\Auditoria;
use Joomla\CMS\Log\Log;

\defined('_JEXEC') or die;

/** Auditoria padrão, sem hospedeiro: uma linha por ação no arquivo de registro achados.php do Joomla. */
final class AuditoriaNoRegistro implements Auditoria
{
    private static bool $preparado = false;

    public function registrar(string $acao, int $achadoId, int $usuarioId, array $detalhes = []): void
    {
        if (!self::$preparado) {
            Log::addLogger(['text_file' => 'achados.php'], Log::INFO, ['achados']);
            self::$preparado = true;
        }
        $linha = ['acao' => $acao, 'achado' => $achadoId, 'usuario' => $usuarioId] + $detalhes;
        Log::add((string) json_encode($linha, JSON_UNESCAPED_UNICODE), Log::INFO, 'achados');
    }
}
