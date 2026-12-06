<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\RepositorioDeModelos;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Marcador;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\TipoDeMarcador;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/** Modelos em #__centro_modelos e marcadores em #__centro_modelos_marcadores (RN-152, RN-153). */
final class RepositorioDeModelosJoomla implements RepositorioDeModelos
{
    public const TABELA = '#__centro_modelos';
    public const MARCADORES = '#__centro_modelos_marcadores';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function modelo(int $id): ?ModeloDeDocumento
    {
        return $this->lerUm('id = ' . $id);
    }

    public function doCampo(string $formulario, string $campo): ?ModeloDeDocumento
    {
        return $this->lerUm(
            'formulario = ' . $this->banco->quote($formulario) . ' AND campo = ' . $this->banco->quote($campo)
        );
    }

    public function todos(string $busca = ''): array
    {
        $consulta = $this->banco->getQuery(true)->select('*')->from(self::TABELA)->order('nome');
        if (trim($busca) !== '') {
            $consulta->where('nome LIKE ' . $this->banco->quote('%' . $this->banco->escape(trim($busca), true) . '%'));
        }

        return $this->montar($this->banco->setQuery($consulta)->loadObjectList());
    }

    public function gravar(ModeloDeDocumento $modelo, DateTimeImmutable $quando): int
    {
        $linha = (object) [
            'id' => $modelo->id > 0 ? $modelo->id : null,
            'nome' => $modelo->nome,
            'formulario' => $modelo->formulario,
            'campo' => $modelo->campo,
            'arquivo' => $modelo->arquivo,
            'pede_assinatura' => (int) $modelo->pedeAssinatura,
            'publicado' => (int) $modelo->publicado,
            'atualizado_em' => $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ];
        if ($modelo->id > 0) {
            $this->banco->updateObject(self::TABELA, $linha, 'id');
        } else {
            $this->banco->insertObject(self::TABELA, $linha, 'id');
        }
        $id = (int) $linha->id;
        $this->apagarMarcadores($id);
        foreach ($modelo->marcadores as $marcador) {
            $linhaDoMarcador = (object) [
                'modelo_id' => $id,
                'chave' => $marcador->chave,
                'nome' => $marcador->nome,
                'ajuda' => $marcador->ajuda,
                'tipo' => $marcador->tipo->value,
                'obrigatorio' => (int) $marcador->obrigatorio,
                'sensivel' => (int) $marcador->sensivel,
                'origem' => $marcador->origem,
                'ordem' => $marcador->ordem,
            ];
            $this->banco->insertObject(self::MARCADORES, $linhaDoMarcador);
        }

        return $id;
    }

    public function apagar(int $id): void
    {
        $this->apagarMarcadores($id);
        $consulta = $this->banco->getQuery(true)->delete(self::TABELA)->where('id = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->banco->setQuery($consulta)->execute();
    }

    private function apagarMarcadores(int $modeloId): void
    {
        $consulta = $this->banco->getQuery(true)->delete(self::MARCADORES)->where('modelo_id = :id')
            ->bind(':id', $modeloId, ParameterType::INTEGER);
        $this->banco->setQuery($consulta)->execute();
    }

    private function lerUm(string $condicao): ?ModeloDeDocumento
    {
        $consulta = $this->banco->getQuery(true)->select('*')->from(self::TABELA)->where($condicao);

        return $this->montar($this->banco->setQuery($consulta)->loadObjectList())[0] ?? null;
    }

    /**
     * @param list<object> $linhas
     * @return list<ModeloDeDocumento>
     */
    private function montar(array $linhas): array
    {
        $marcadores = $this->marcadores(array_map(static fn (object $l): int => (int) $l->id, $linhas));

        return array_map(static fn (object $linha): ModeloDeDocumento => new ModeloDeDocumento(
            (int) $linha->id,
            (string) $linha->nome,
            (string) $linha->formulario,
            (string) $linha->campo,
            (string) $linha->arquivo,
            (bool) $linha->pede_assinatura,
            (bool) $linha->publicado,
            $marcadores[(int) $linha->id] ?? []
        ), $linhas);
    }

    /**
     * @param list<int> $ids
     * @return array<int, list<Marcador>>
     */
    private function marcadores(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $consulta = $this->banco->getQuery(true)->select('*')->from(self::MARCADORES)
            ->whereIn('modelo_id', $ids)->order(['modelo_id', 'ordem']);
        $porModelo = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $porModelo[(int) $linha->modelo_id][] = new Marcador(
                (string) $linha->chave,
                (string) $linha->nome,
                (string) $linha->ajuda,
                TipoDeMarcador::tryFrom((string) $linha->tipo) ?? TipoDeMarcador::Texto,
                (bool) $linha->obrigatorio,
                (bool) $linha->sensivel,
                $linha->origem === null || $linha->origem === '' ? null : (string) $linha->origem,
                (int) $linha->ordem
            );
        }

        return $porModelo;
    }
}
