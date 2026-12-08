<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarFinanceiro;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjusteDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo as Catalogo;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\Solicitante as BlocoSolicitante;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\EntregaEContabil;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegraDosAnexos;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\ConferenciaDeDatas;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;

/**
 * "Pedido administrativo" (RN-105 a RN-109): aberto a todos, com a armadilha e o limite sem login de RN-23; grava o
 * pedido como "recebido", com os sensíveis cifrados e os anexos de cada campo aberto pelo caminho. Segue a
 * configuração do formulário (RN-114, RN-120): o caminho lê só o que aparece, com os limites ajustados.
 */
final class PedirAdministrativo
{
    private const LISTAS = [
        Lista::Rubricas,
        Lista::CentrosCusto,
        Lista::LocaisEntrega,
        Lista::ItensContabeis,
        Lista::ClassesValor,
    ];

    public function __construct(
        private readonly GuardaDoAdministrativo $guarda,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly AvisarFinanceiro $aviso,
        private readonly ?ConsultarConfiguracao $configuracao = null,
        private readonly ?RespostasOutro $outros = null,
    ) {
    }

    /** @param array<string, mixed> $campos os campos do formulário */
    public function lerPedido(array $campos): PedidoAdministrativo
    {
        $ativas = [];
        foreach (self::LISTAS as $lista) {
            $ativas[$lista->value] = array_map(
                static fn ($opcao): int => (int) $opcao->id,
                $this->guarda->opcoes->ativas($lista)
            );
        }

        $configuracao = $this->configuracao === null ? null : ($this->configuracao)(Catalogo::CHAVE);
        $campos = self::solicitante($configuracao)->semDesligados($campos);

        $opcoes = new OpcoesDoAdministrativo(
            $ativas,
            $this->guarda->predio->coordenacoesPorUnidade(),
            $this->guarda->predio->centrosDeCusto()
        );

        return new PedidoAdministrativo($campos, $this->guarda->caminhos, $opcoes, $configuracao);
    }

    /** @param array<string, list<DocumentoDoEnvio>> $anexos os escolhidos em cada campo de anexo */
    public function executar(
        PedidoAdministrativo $pedido,
        array $anexos,
        ?Conta $conta,
        string $chaveDoEnvio
    ): ResultadoDoPedido {
        // O robô recebe a mesma confirmação de quem enviou, para não aprender a desviar (RN-23).
        if ($pedido->caiuNaArmadilha) {
            return ResultadoDoPedido::enviado(null, []);
        }
        $agora = $this->relogio->agora();
        if ($conta === null && !$this->limitador->permite($chaveDoEnvio, $agora)) {
            return ResultadoDoPedido::bloqueado();
        }
        $erros = $pedido->erros() + $this->errosDosAnexos($pedido, $anexos) + self::errosDasDatas($pedido, $agora);
        $erros = $this->solicitanteAjustado()->erros($erros, $pedido->campos);
        if ($pedido->respostas->sensiveis !== [] && !$this->guarda->cifra->disponivel()) {
            $erros['tipo'] = 'Este tipo de pedido está fora do ar no momento. Fale com o financeiro.';
        }
        if ($erros !== []) {
            return ResultadoDoPedido::invalido($erros);
        }
        $guardado = PedidoGuardado::de($pedido, $this->guarda->cifra);
        $numero = $this->guarda->repositorio->registrar($guardado, $conta?->id, $agora);
        foreach ($pedido->respostas->anexos as $campo) {
            foreach (self::escolhidos($anexos, $campo) as $documento) {
                $this->guarda->arquivos->guardar($numero, $campo->nome, 0, $documento);
            }
        }
        $this->sugerirOutros($pedido, $numero, $agora);
        if ($conta === null) {
            $this->limitador->registrar($chaveDoEnvio, $agora);
        }
        // RN-112: o tipo já existe aqui, porque o pedido sem erros tem tipo.
        if ($pedido->tipo !== null) {
            $this->aviso->avisar($numero, $pedido->tipo, false);
        }

        return ResultadoDoPedido::enviado($numero, []);
    }

    /**
     * RN-148, RN-179: o texto do "Outro" de cada lista do caminho vira sugestão pendente da lista (RN-04); o do
     * cargo fica também com o pedido, porque as respostas do caminho não o guardam.
     */
    private function sugerirOutros(PedidoAdministrativo $pedido, int $numero, \DateTimeImmutable $agora): void
    {
        $origem = new OrigemDaSugestao(Catalogo::CHAVE, $numero);
        $this->outros?->guardar($origem, $pedido->solicitante->outros->respostas(), $agora);
        $valores = $pedido->respostas->valores;
        $listas = EntregaEContabil::CONTABEIS + ['rubrica' => Lista::Rubricas, 'local_entrega' => Lista::LocaisEntrega];
        foreach ($listas as $nome => $lista) {
            if (($valores[$nome] ?? '') === Leitura::OUTRO && ($valores[$nome . '_outro'] ?? '') !== '') {
                $this->guarda->opcoes->sugerirDoAdministrativo($lista, $valores[$nome . '_outro'], $numero, $agora);
            }
        }
    }

    /**
     * @param array<string, list<DocumentoDoEnvio>> $anexos
     * @return array<string, string> erros como "anexos.<campo>"
     */
    private function errosDosAnexos(PedidoAdministrativo $pedido, array $anexos): array
    {
        $erros = [];
        foreach ($pedido->respostas->anexos as $campo) {
            $erro = self::erroDoCampo($campo, self::escolhidos($anexos, $campo));
            if ($erro !== null) {
                $erros['anexos.' . $campo->nome] = $erro;
            }
        }

        return $erros;
    }

    /** @param list<DocumentoDoEnvio> $documentos */
    public static function erroDoCampo(CampoDeAnexo $campo, array $documentos): ?string
    {
        if ($documentos === []) {
            return $campo->obrigatorio ? 'Anexe os arquivos pedidos.' : null;
        }
        if (count($documentos) > $campo->maximo) {
            return "Envie no máximo {$campo->maximo} arquivos.";
        }
        foreach ($documentos as $documento) {
            $recusa = match (true) {
                $documento->grandeDemais() => RegraDosAnexos::passaDe($campo->bytes),
                $documento->falhou() => 'não chegou inteiro; tente de novo',
                default => RegraDosAnexos::recusa($documento->tipoReal(), $documento->bytes(), $campo->bytes),
            };
            if ($recusa !== null) {
                return "O arquivo {$documento->nomeOriginal()} {$recusa}. Escolha os arquivos de novo.";
            }
        }

        return null;
    }

    /**
     * Os campos do caminho se conferem pela Leitura; aqui só o Solicitante, que tem configuração própria e cujos
     * campos ficam fora de jform[caminho].
     */
    private function solicitanteAjustado(): AjusteDoEnvio
    {
        return self::solicitante($this->configuracao === null ? null : ($this->configuracao)(Catalogo::CHAVE));
    }

    private static function solicitante(?ConfiguracaoEfetiva $configuracao): AjusteDoEnvio
    {
        return new AjusteDoEnvio($configuracao?->comum(BlocoSolicitante::CHAVE));
    }

    /**
     * @param array<string, list<DocumentoDoEnvio>> $anexos
     * @return list<DocumentoDoEnvio>
     */
    private static function escolhidos(array $anexos, CampoDeAnexo $campo): array
    {
        return array_values(array_filter(
            $anexos[$campo->nome] ?? [],
            static fn (DocumentoDoEnvio $documento): bool => $documento->enviada()
        ));
    }

    /**
     * RN-138: as datas que não podem ser (a viagem), com os nomes dos campos do caminho.
     *
     * @return array<string, string>
     */
    private static function errosDasDatas(PedidoAdministrativo $pedido, \DateTimeImmutable $agora): array
    {
        $erros = ConferenciaDeDatas::erros($pedido->respostas->valores, $agora);

        return array_combine(
            array_map(static fn (string $campo): string => 'caminho.' . $campo, array_keys($erros)),
            $erros
        );
    }
}
