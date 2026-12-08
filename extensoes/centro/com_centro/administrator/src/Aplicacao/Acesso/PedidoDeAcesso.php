<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\OutrosDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/**
 * Os campos de "Pedir acesso" como vêm do site (RN-85 a RN-89), depois do bloco Solicitante (RN-55). Os arquivos
 * do de acordo são conferidos por PedirAcesso, que os recebe à parte.
 */
final readonly class PedidoDeAcesso
{
    /** Nome do campo escondido que só robôs preenchem (RN-23). */
    public const ARMADILHA = 'site_web';

    /** RN-179: as listas do acesso que terminam com "Outro"; o texto vai à Segurança como pedido a avaliar (RN-180). */
    public const OUTROS = [
        'contratacao_id' => Lista::TiposContratacao,
        'hub' => Lista::AcessosHub,
        'comuns' => Lista::AcessosComuns,
        'area_restrita_id' => Lista::AreasRestritas,
    ];

    private const TAMANHO_MAXIMO = 150;
    private const CRACHA_MAXIMO = 30;

    public Solicitante $solicitante;
    public bool $paraMim;
    /** Com "É para mim", o nome e o telefone do Solicitante (RN-86). */
    public string $recebeNome;
    public string $recebeTelefone;
    /** O que a pessoa digitou; vazio quando não informou o CPF, que é opcional. */
    public string $cpfDigitado;
    public ?Cpf $cpf;
    public string $cracha;
    public ?int $contratacaoId;
    /** @var list<int> */
    public array $hub;
    /** @var list<int> */
    public array $comuns;
    public ?int $areaRestritaId;
    /** aaaa-mm-dd, ou '' quando não veio ou não se lê. */
    public string $treinamento;
    public bool $caiuNaArmadilha;
    public OutrosDoEnvio $outros;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(public array $campos)
    {
        $this->solicitante = new Solicitante($campos);
        $this->paraMim = CamposDoFormulario::texto($campos, 'para_mim') === '1';
        $this->recebeNome = $this->paraMim
            ? $this->solicitante->nome
            : CamposDoFormulario::texto($campos, 'recebe_nome');
        $this->recebeTelefone = $this->paraMim
            ? $this->solicitante->telefone
            : Solicitante::telefone(CamposDoFormulario::texto($campos, 'recebe_telefone'));
        $this->cpfDigitado = CamposDoFormulario::texto($campos, 'cpf');
        $this->cpf = $this->cpfDigitado === '' ? null : Cpf::deTexto($this->cpfDigitado);
        $this->cracha = CamposDoFormulario::texto($campos, 'cracha');
        $this->contratacaoId = CamposDoFormulario::id($campos, 'contratacao_id');
        $this->hub = DadosDaVisita::ids($campos['hub'] ?? []);
        $this->comuns = DadosDaVisita::ids($campos['comuns'] ?? []);
        $this->areaRestritaId = CamposDoFormulario::id($campos, 'area_restrita_id');
        $this->treinamento = self::data(CamposDoFormulario::texto($campos, 'treinamento'));
        $this->caiuNaArmadilha = CamposDoFormulario::texto($campos, self::ARMADILHA) !== '';
        $this->outros = OutrosDoEnvio::ler($campos, self::OUTROS);
    }

    /** @return array<string, string> mensagem por nome de campo, sem os arquivos */
    public function erros(OpcoesDoAcesso $opcoes): array
    {
        $erros = $this->solicitante->erros() + $this->errosDeQuemRecebe($opcoes);
        $grupos = ['hub' => [$this->hub, $opcoes->hub], 'comuns' => [$this->comuns, $opcoes->comuns]];
        foreach ($grupos as $campo => [$marcadas, $validas]) {
            $erro = self::erroDoGrupo($marcadas, $validas, $opcoes);
            // RN-180: só "Outro" marcado satisfaz o grupo.
            if ($erro !== null && !($marcadas === [] && $this->outros->escolheu($campo))) {
                $erros[$campo] = $erro;
            }
        }
        // RN-180: a área "Outro" a Segurança avalia pelo texto, sem a biossegurança das áreas da lista.
        $areaOutra = $this->outros->escolheu('area_restrita_id');
        if (!$areaOutra && !in_array($this->areaRestritaId, $opcoes->areasRestritas, true)) {
            $erros['area_restrita_id'] = 'Escolha a área restrita, ou Nenhum.';
        } elseif (!$areaOutra && $opcoes->pedeBiosseguranca($this->areaRestritaId) && $this->treinamento === '') {
            $erros['treinamento'] = 'Informe a data do treinamento de biossegurança.';
        }
        $this->outros->conferir($erros);

        return $erros;
    }

    /** @return array<string, string> */
    private function errosDeQuemRecebe(OpcoesDoAcesso $opcoes): array
    {
        $erros = [];
        if (!$this->paraMim && ($this->recebeNome === '' || mb_strlen($this->recebeNome) > self::TAMANHO_MAXIMO)) {
            $erros['recebe_nome'] = 'Escreva o nome completo de quem vai receber o acesso.';
        }
        $telefone = $this->paraMim ? 'telefone' : 'recebe_telefone';
        if ($this->recebeTelefone === '') {
            $erros[$telefone] = 'Informe um telefone; a segurança liga para combinar a biometria.';
        } elseif (Solicitante::telefoneInvalido($this->recebeTelefone)) {
            $erros[$telefone] = Telefone::MENSAGEM;
        }
        if ($this->cpfDigitado !== '' && $this->cpf === null) {
            $erros['cpf'] = 'Confira o CPF: os dígitos não batem. Ou deixe o campo vazio.';
        }
        if ($this->cracha === '' || mb_strlen($this->cracha) > self::CRACHA_MAXIMO) {
            $erros['cracha'] = 'Informe o número do crachá, que fica no verso dele.';
        }
        $contratacaoOutra = $this->outros->escolheu('contratacao_id');
        if (!$contratacaoOutra && !in_array($this->contratacaoId, $opcoes->contratacoes, true)) {
            $erros['contratacao_id'] = 'Escolha o tipo de contratação.';
        }

        return $erros;
    }

    /**
     * RN-87: ao menos uma opção do grupo, todas da lista, e "já tenho acesso" sozinha.
     *
     * @param list<int> $marcadas
     * @param list<int> $validas
     */
    private static function erroDoGrupo(array $marcadas, array $validas, OpcoesDoAcesso $opcoes): ?string
    {
        if ($marcadas === [] || array_diff($marcadas, $validas) !== []) {
            return 'Marque ao menos uma opção.';
        }
        $jaTem = array_filter($marcadas, $opcoes->querDizerJaTemAcesso(...));

        return $jaTem !== [] && count($marcadas) > 1 ? 'Com "Já tenho acesso", não marque as outras opções.' : null;
    }

    /** O campo de data do navegador envia aaaa-mm-dd; aceita também dd/mm/aaaa, digitado à mão. */
    private static function data(string $texto): string
    {
        foreach (['!Y-m-d', '!d/m/Y'] as $formato) {
            $data = DateTimeImmutable::createFromFormat($formato, $texto);
            if ($data !== false && $data->format(substr($formato, 1)) === $texto) {
                return $data->format('Y-m-d');
            }
        }

        return '';
    }
}
