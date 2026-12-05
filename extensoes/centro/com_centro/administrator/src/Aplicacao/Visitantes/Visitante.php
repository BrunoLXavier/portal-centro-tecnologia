<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/**
 * Um visitante de fora num pedido (RN-98): nome e e-mail obrigatórios; empresa, cargo, telefone, CPF e "primeira vez
 * na unidade?" opcionais. O id existe na correção, para manter o CPF já gravado quando o campo fica vazio.
 */
final readonly class Visitante
{
    private const TAMANHO_MAXIMO = 150;

    public function __construct(
        public ?int $id,
        public string $nome,
        public string $email,
        public string $empresa = '',
        public string $cargo = '',
        public string $telefone = '',
        public string $cpfDigitado = '',
        public ?bool $primeiraVez = null,
    ) {
    }

    /** @param array<string, mixed> $campos os campos de um cartão */
    public static function doCartao(array $campos): self
    {
        $primeira = CamposDoFormulario::texto($campos, 'primeira_vez');

        return new self(
            CamposDoFormulario::id($campos, 'id'),
            CamposDoFormulario::texto($campos, 'nome'),
            CamposDoFormulario::texto($campos, 'email'),
            CamposDoFormulario::texto($campos, 'empresa'),
            CamposDoFormulario::texto($campos, 'cargo'),
            Solicitante::telefone(CamposDoFormulario::texto($campos, 'telefone')),
            CamposDoFormulario::texto($campos, 'cpf'),
            $primeira === '' ? null : $primeira === '1',
        );
    }

    public function cpf(): ?Cpf
    {
        return $this->cpfDigitado === '' ? null : Cpf::deTexto($this->cpfDigitado);
    }

    /** @return array<string, string> mensagem por campo do cartão */
    public function erros(): array
    {
        $erros = [];
        if ($this->nome === '' || mb_strlen($this->nome) > self::TAMANHO_MAXIMO) {
            $erros['nome'] = 'Escreva o nome do visitante.';
        }
        $emailInvalido = filter_var($this->email, FILTER_VALIDATE_EMAIL) === false;
        if (mb_strlen($this->email) > self::TAMANHO_MAXIMO || $emailInvalido) {
            $erros['email'] = 'Informe um e-mail válido.';
        }
        if (mb_strlen($this->empresa) > self::TAMANHO_MAXIMO || mb_strlen($this->cargo) > self::TAMANHO_MAXIMO) {
            $erros['empresa'] = 'Use até 150 caracteres em empresa e cargo.';
        }
        if (Solicitante::telefoneInvalido($this->telefone)) {
            $erros['telefone'] = Telefone::MENSAGEM;
        }
        if ($this->cpfDigitado !== '' && $this->cpf() === null) {
            $erros['cpf'] = 'Confira o CPF: os dígitos não batem. Ou deixe o campo vazio.';
        }

        return $erros;
    }
}
