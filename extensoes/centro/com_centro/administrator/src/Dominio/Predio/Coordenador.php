<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/**
 * RN-42: quem coordena uma unidade; uma unidade pode ter vários. Em destaque, vem na frente em Contatos (RN-143); o
 * cargo, Coordenador ou Gerente, vale para a conta com o mesmo e-mail (RN-145).
 */
final readonly class Coordenador
{
    public function __construct(
        public int $unidadeId,
        public string $nome,
        public string $email,
        public string $ramal,
        public string $celular = '',
        public string $whatsapp = '',
        public int $id = 0,
        public bool $destaque = false,
        public CargoDeGestor $cargo = CargoDeGestor::Coordenador,
    ) {
    }

    /** RN-43: o ramal só aparece para quem entrou; nome, e-mail, celular e WhatsApp, para todos (chamado 56). */
    public function paraQuem(bool $entrou): self
    {
        return $entrou ? $this
            : new self(
                $this->unidadeId,
                $this->nome,
                $this->email,
                '',
                $this->celular,
                $this->whatsapp,
                $this->id,
                $this->destaque,
                $this->cargo
            );
    }

    /** Endereço da conversa no WhatsApp: só dígitos, com o 55 do Brasil quando o número vem sem ele. */
    public function linkDoWhatsapp(): string
    {
        $digitos = preg_replace('/\D+/', '', $this->whatsapp) ?? '';
        if ($digitos === '') {
            return '';
        }

        return 'https://wa.me/' . (strlen($digitos) <= 11 ? '55' . $digitos : $digitos);
    }
}
