<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarFinanceiro;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;

/**
 * RN-110: em "aguardando correção", a dona do pedido junta anexos e um comentário ao mesmo pedido, que volta a
 * recebido e em destaque, e o financeiro é avisado (RN-112). Outra conta, ou outro estado, é recusado.
 */
final class EnviarOQueFalta
{
    public const CAMPO = 'correcao';
    private const COMENTARIO_MAXIMO = 2000;

    public function __construct(
        private readonly GuardaDoAdministrativo $guarda,
        private readonly Relogio $relogio,
        private readonly AvisarFinanceiro $aviso,
    ) {
    }

    /**
     * @param list<DocumentoDoEnvio> $documentos
     * @return ?string a mensagem para quem tentou, quando o envio não vale
     */
    public function executar(int $numero, Conta $conta, string $comentario, array $documentos): ?string
    {
        $pedido = $this->guarda->repositorio->daContaPorNumero($numero, $conta->id);
        if ($pedido === null || $pedido->estado !== EstadoAdministrativo::AguardandoCorrecao) {
            return 'Este pedido não está aguardando correção.';
        }
        $comentario = trim($comentario);
        $enviados = array_values(array_filter($documentos, static fn (DocumentoDoEnvio $d): bool => $d->enviada()));
        if ($comentario === '' && $enviados === []) {
            return 'Envie os arquivos que faltam ou escreva um comentário.';
        }
        if (mb_strlen($comentario) > self::COMENTARIO_MAXIMO) {
            return 'Use até 2000 caracteres no comentário.';
        }
        $erro = PedirAdministrativo::erroDoCampo(new CampoDeAnexo(self::CAMPO, 10, false), $enviados);
        if ($erro !== null) {
            return $erro;
        }
        $rodada = $this->guarda->repositorio->registrarCorrecao($numero, $comentario, $this->relogio->agora());
        foreach ($enviados as $documento) {
            $this->guarda->arquivos->guardar($numero, self::CAMPO, $rodada, $documento);
        }
        $this->aviso->avisar($numero, $pedido->tipo, true);

        return null;
    }
}
