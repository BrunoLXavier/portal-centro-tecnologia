<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoGuardado;

/** Os arquivos do de acordo (RN-89), fora da pasta pública; só o grupo Segurança os abre (RF-56). */
interface ArquivosDoAcesso
{
    public function guardar(int $acessoId, DocumentoDoEnvio $documento): void;

    public function abrir(int $arquivoId): ?DocumentoGuardado;

    /** @return list<DocumentoGuardado> os arquivos do pedido; o campo visitaId leva o número do acesso */
    public function doAcesso(int $acessoId): array;

    public function caminho(DocumentoGuardado $documento): string;

    /** Apaga do disco um arquivo já tirado do banco (RN-93); arquivo ausente não é erro. */
    public function apagarDoDisco(string $arquivo): void;
}
