<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Pedidos;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\OutrosDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;

/**
 * O bloco "Solicitante", igual em todos os formulários do site (RN-55): nome, unidade solicitante, cargo e e-mail,
 * obrigatórios, e telefone, opcional. A unidade "Outra" pede o nome digitado (RN-56); o cargo "Outro", o texto dele
 * (RN-179).
 */
final readonly class Solicitante
{
    /** Valor da escolha "Outra" na lista de unidades. */
    public const OUTRA = 'outra';

    /** A chave do bloco comum na configuração dos formulários (ADR 0008). */
    public const COMUM = 'solicitante';

    private const TAMANHO_MAXIMO = 150;

    public string $nome;
    public ?int $unidadeId;
    /** Só com "Outra": o que a pessoa digitou em "Qual unidade?" ('' quando deixou vazio). */
    public ?string $unidadeNome;
    public ?int $cargoId;
    public OutrosDoEnvio $outros;
    public string $email;
    public string $telefone;

    /**
     * @param array<string, mixed> $campos com os nomes dos campos do formulário
     * @param string $campoDoNome "demandante" na visita e no evento, "nome" nos demais
     */
    public function __construct(array $campos, private string $campoDoNome = 'nome')
    {
        $this->nome = CamposDoFormulario::texto($campos, $campoDoNome);
        $outra = CamposDoFormulario::texto($campos, 'unidade_id') === self::OUTRA;
        $this->unidadeId = $outra ? null : CamposDoFormulario::id($campos, 'unidade_id');
        $this->unidadeNome = $outra ? CamposDoFormulario::texto($campos, 'unidade_nome') : null;
        $this->cargoId = CamposDoFormulario::id($campos, 'cargo_id');
        $this->outros = OutrosDoEnvio::ler($campos, ['cargo_id' => Lista::Cargos]);
        $this->email = CamposDoFormulario::texto($campos, 'email');
        $this->telefone = self::telefone(CamposDoFormulario::texto($campos, 'telefone'));
    }

    /** RN-136: no formato, quando se lê; senão, como veio, para a conferência recusar. */
    public static function telefone(string $digitado): string
    {
        return Telefone::deTexto($digitado)?->formatado() ?? $digitado;
    }

    /** RN-136: vazio passa (o telefone é opcional), fora do formato não. */
    public static function telefoneInvalido(string $telefone): bool
    {
        return $telefone !== '' && Telefone::deTexto($telefone) === null;
    }

    /** @return array<string, string> mensagem por nome de campo */
    public function erros(): array
    {
        $erros = [];
        if ($this->nome === '' || mb_strlen($this->nome) > self::TAMANHO_MAXIMO) {
            $erros[$this->campoDoNome] = 'Escreva seu nome, com até 150 caracteres.';
        }
        if ($this->unidadeId === null && $this->unidadeNome === null) {
            $erros['unidade_id'] = 'Escolha a unidade na lista.';
        }
        if ($this->unidadeNome !== null && ($this->unidadeNome === '' || mb_strlen($this->unidadeNome) > 150)) {
            $erros['unidade_nome'] = 'Diga qual unidade, com até 150 caracteres.';
        }
        if ($this->cargoId === null && !$this->outros->escolheu('cargo_id')) {
            $erros['cargo_id'] = 'Escolha o cargo na lista.';
        }
        $this->outros->conferir($erros);
        // RN-24: a administração responde por este e-mail.
        $email = $this->email;
        if (mb_strlen($email) > self::TAMANHO_MAXIMO || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $erros['email'] = 'Informe um e-mail válido, como nome@exemplo.invalid.';
        }
        if (self::telefoneInvalido($this->telefone)) {
            $erros['telefone'] = Telefone::MENSAGEM;
        }

        return $erros;
    }

    /** @return array<string, mixed> com o nome na coluna do mesmo nome do campo */
    public function paraColunas(): array
    {
        return [
            $this->campoDoNome => $this->nome,
            'unidade_id' => $this->unidadeId,
            'unidade_nome' => $this->unidadeNome,
            'cargo_id' => $this->cargoId,
            'email' => $this->email,
            'telefone' => $this->telefone === '' ? null : $this->telefone,
        ];
    }
}
