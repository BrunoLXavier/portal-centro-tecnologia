<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Contas;

/**
 * Quem a Microsoft diz que entrou (RF-77): o identificador da pessoa no Entra (`oid`), o diretório (`tid`), o nome e
 * o e-mail, já em minúsculas. Só existe depois de o token ser conferido.
 */
final readonly class IdentidadeMicrosoft
{
    public string $email;

    public function __construct(
        public string $oid,
        public string $diretorio,
        public string $nome,
        string $email,
    ) {
        $this->email = mb_strtolower(trim($email));
    }
}
