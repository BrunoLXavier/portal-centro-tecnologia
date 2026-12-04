<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Avisos;

use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;

/** Os e-mails das opções do site, aba "Avisos por e-mail" (RF-16). Vazio: o pedido é gravado sem aviso. */
final readonly class EnderecosDosAvisos
{
    public function __construct(
        private string $manutencaoPredial,
        private string $manutencaoLaboratorio,
        private string $administracao,
        private string $seguranca = '',
        private string $recepcao = '',
    ) {
    }

    /** RN-104: o resumo diário dos visitantes. */
    public function recepcao(): ?string
    {
        return trim($this->recepcao) === '' ? null : trim($this->recepcao);
    }

    /** RN-92: pedidos de acesso ao Parque. */
    public function seguranca(): ?string
    {
        return trim($this->seguranca) === '' ? null : trim($this->seguranca);
    }

    /** RN-61: o do tipo de serviço; o de laboratório vazio usa o predial. */
    public function manutencao(TipoDeServico $tipo): ?string
    {
        $endereco = $tipo === TipoDeServico::Laboratorio && trim($this->manutencaoLaboratorio) !== ''
            ? $this->manutencaoLaboratorio
            : $this->manutencaoPredial;

        return trim($endereco) === '' ? null : trim($endereco);
    }

    /** RN-62: visitas e eventos pedidos pelo site. */
    public function administracao(): ?string
    {
        return trim($this->administracao) === '' ? null : trim($this->administracao);
    }
}
