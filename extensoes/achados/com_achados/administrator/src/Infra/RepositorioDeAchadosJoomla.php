<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Infra;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\RepositorioDeAchados;
use Blx\Component\Achados\Administrator\Dominio\Achado;
use Blx\Component\Achados\Administrator\Dominio\Comentario;
use Blx\Component\Achados\Administrator\Dominio\DadosDoRegistro;
use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Dominio\MudancaDeEstado;
use DateTimeImmutable;
use DateTimeZone;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Chamados nas tabelas #__achados*, com as datas em UTC. */
final class RepositorioDeAchadosJoomla implements RepositorioDeAchados
{
    private const FORMATO = 'Y-m-d H:i:s';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function registrar(Achado $achado, DadosDoRegistro $dados): int
    {
        $quando = $this->utc($dados->quando);
        $linha = (object) [
            'autor_id' => $dados->autorId,
            'endereco' => mb_substr($dados->endereco, 0, 2048),
            'titulo_tela' => mb_substr($dados->tituloDaTela, 0, 255),
            'descricao' => trim($dados->descricao),
            'estado' => $achado->estado()->value,
            'dados_tecnicos' => (string) json_encode($dados->dadosTecnicos->paraArray(), JSON_UNESCAPED_UNICODE),
            'criado_em' => $quando,
            'atualizado_em' => $quando,
        ];
        $this->banco->insertObject('#__achados', $linha, 'id');
        $id = (int) $linha->id;
        foreach ($achado->marcacoes as $marcacao) {
            $linhaDaMarcacao = (object) [
                'achado_id' => $id,
                'numero' => $marcacao->numero,
                'tipo' => $marcacao->tipo->value,
                'x' => $marcacao->area->x,
                'y' => $marcacao->area->y,
                'largura' => $marcacao->area->largura,
                'altura' => $marcacao->area->altura,
                'comentario' => $marcacao->comentario,
            ];
            $this->banco->insertObject('#__achados_marcacoes', $linhaDaMarcacao);
        }
        foreach ($achado->historico() as $mudanca) {
            $this->inserirMudanca($id, $mudanca);
        }

        return $id;
    }

    public function anexarImagem(int $achadoId, string $nome): void
    {
        $this->atualizar($achadoId, ['imagem' => $nome]);
    }

    public function buscar(int $achadoId): ?Achado
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['autor_id', 'estado', 'encerrado_em'])
            ->from($this->banco->quoteName('#__achados'))
            ->where('id = :id')
            ->bind(':id', $achadoId, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();
        if ($linha === null) {
            return null;
        }

        $encerrado = $linha->encerrado_em === null
            ? null : new DateTimeImmutable((string) $linha->encerrado_em, new DateTimeZone('UTC'));

        return Achado::gravado((int) $linha->autor_id, EstadoAchado::from((string) $linha->estado), $encerrado);
    }

    public function acrescentarMudanca(int $achadoId, MudancaDeEstado $mudanca): void
    {
        $this->inserirMudanca($achadoId, $mudanca);
        $this->atualizar($achadoId, [
            'estado' => $mudanca->para->value,
            'encerrado_em' => $mudanca->para->encerrado() ? $this->utc($mudanca->quando) : null,
            'atualizado_em' => $this->utc($mudanca->quando),
        ]);
    }

    public function acrescentarComentario(int $achadoId, Comentario $comentario): void
    {
        $linha = (object) [
            'achado_id' => $achadoId,
            'autor_id' => $comentario->autorId,
            'texto' => $comentario->texto,
            'quando' => $this->utc($comentario->quando),
        ];
        $this->banco->insertObject('#__achados_comentarios', $linha);
        $this->atualizar($achadoId, ['atualizado_em' => $this->utc($comentario->quando)]);
    }

    public function quantosDesde(int $autorId, DateTimeImmutable $inicio): int
    {
        $desde = $this->utc($inicio);
        $consulta = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->banco->quoteName('#__achados'))
            ->where('autor_id = :autor')
            ->where('criado_em >= :desde')
            ->bind(':autor', $autorId, ParameterType::INTEGER)
            ->bind(':desde', $desde);

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }

    public function encerradosComImagem(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'imagem', 'encerrado_em'])
            ->from($this->banco->quoteName('#__achados'))
            ->where('imagem IS NOT NULL')
            ->where('encerrado_em IS NOT NULL');

        return array_map(
            static fn (object $linha): array => [
                'id' => (int) $linha->id,
                'imagem' => (string) $linha->imagem,
                'encerradoEm' => new DateTimeImmutable((string) $linha->encerrado_em, new DateTimeZone('UTC')),
            ],
            $this->banco->setQuery($consulta)->loadObjectList()
        );
    }

    public function retirarImagem(int $achadoId): void
    {
        $this->atualizar($achadoId, ['imagem' => null]);
    }

    private function inserirMudanca(int $achadoId, MudancaDeEstado $mudanca): void
    {
        $linha = (object) [
            'achado_id' => $achadoId,
            'de' => $mudanca->de?->value,
            'para' => $mudanca->para->value,
            'autor_id' => $mudanca->autorId,
            'comentario' => $mudanca->comentario,
            'quando' => $this->utc($mudanca->quando),
        ];
        $this->banco->insertObject('#__achados_historico', $linha);
    }

    /** @param array<string, scalar|null> $campos */
    private function atualizar(int $achadoId, array $campos): void
    {
        $linha = (object) (['id' => $achadoId] + $campos);
        $this->banco->updateObject('#__achados', $linha, 'id', true);
    }

    private function utc(DateTimeImmutable $instante): string
    {
        return $instante->setTimezone(new DateTimeZone('UTC'))->format(self::FORMATO);
    }
}
