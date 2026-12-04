<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Administrativo;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\PedidoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\RepositorioDeAdministrativos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\MudancaDeEstadoDoAdministrativo;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Pedidos administrativos em #__centro_administrativos; as respostas em JSON, {"valores": {...}, "cifrados": [...]},
 * com os sensíveis já cifrados. Instantes em UTC.
 */
final class RepositorioDeAdministrativosJoomla implements RepositorioDeAdministrativos
{
    public const TABELA = '#__centro_administrativos';
    public const ANEXOS = '#__centro_administrativos_anexos';
    public const CORRECOES = '#__centro_administrativos_correcoes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function registrar(PedidoGuardado $pedido, ?int $contaId, DateTimeImmutable $quando): int
    {
        $solicitante = $pedido->solicitante;
        $linha = (object) [
            'nome' => $solicitante->nome,
            'unidade_id' => $solicitante->unidadeId,
            'unidade_nome' => $solicitante->unidadeNome,
            'cargo_id' => $solicitante->cargoId,
            'email' => $solicitante->email,
            'telefone' => $solicitante->telefone === '' ? null : $solicitante->telefone,
            'plataforma_id' => $pedido->plataformaId,
            'tipo' => $pedido->tipo->value,
            'respostas' => json_encode(
                ['valores' => $pedido->respostas, 'cifrados' => $pedido->cifrados],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            'estado' => 'recebido',
            'conta_id' => $contaId,
            'criado_em' => self::utc($quando),
        ];
        $this->banco->insertObject(self::TABELA, $linha, 'id');

        return (int) $linha->id;
    }

    public function mudarEstado(int $numero, MudancaDeEstadoDoAdministrativo $mudanca, DateTimeImmutable $quando): void
    {
        $linha = (object) [
            'id' => $numero,
            'estado' => $mudanca->estado->value,
            'texto_financeiro' => $mudanca->texto,
            'estado_em' => self::utc($quando),
        ];
        $this->banco->updateObject(self::TABELA, $linha, 'id', true);
    }

    private static function utc(DateTimeImmutable $quando): string
    {
        return $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
