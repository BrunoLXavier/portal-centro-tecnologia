<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Noticias;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\RepositorioDeNoticiasEnviadas;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Notícias enviadas em #__centro_noticias_enviadas; a data fica em UTC, como as do Joomla. */
final class RepositorioDeNoticiasEnviadasJoomla implements RepositorioDeNoticiasEnviadas
{
    public const TABELA = '#__centro_noticias_enviadas';
    public const RECEBIDA = 'recebida';
    public const TRANSFORMADA = 'transformada';
    public const DESCARTADA = 'descartada';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function registrar(NoticiaEnviada $noticia, array $fotos, ?int $contaId, DateTimeImmutable $quando): int
    {
        $capa = $fotos[0] ?? ['foto' => '', 'descricao' => '', 'autorizacao' => ''];
        $linha = (object) [
            'titulo' => $noticia->titulo,
            'texto' => $noticia->texto,
            'sobre' => $noticia->sobre,
            'visita_id' => $noticia->visitaId,
            // 0: "Não sei; a administração escolhe" (achado 84); edição e seção ficam com a administração (85).
            'categoria_id' => $noticia->categoriaId ?? 0,
            'foto' => $capa['foto'],
            'foto_descricao' => $capa['descricao'],
            'autorizacao' => $capa['autorizacao'],
            'mais_fotos' => json_encode(array_slice($fotos, 1), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'botao_texto' => $noticia->botaoTexto,
            'botao_endereco' => $noticia->botaoEndereco,
            'nome' => $noticia->nome,
            'email' => $noticia->email,
            'cargo_id' => $noticia->cargoId,
            'unidade_id' => $noticia->unidadeId,
            'conta_id' => $contaId,
            'estado' => self::RECEBIDA,
            'criada_em' => $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ];
        $this->banco->insertObject(self::TABELA, $linha, 'id');
        if ($noticia->atividade !== null) {
            (new AtividadesExternas($this->banco))->gravar((int) $linha->id, $noticia->atividade);
        }

        return (int) $linha->id;
    }

    /** @return list<int> */
    public function categoriasAceitas(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from($this->banco->quoteName('#__categories'))
            ->where("extension = 'com_content' AND published = 1 AND path LIKE 'noticias/%'");

        return array_values(array_map('intval', $this->banco->setQuery($consulta)->loadColumn()));
    }

    /** @return list<int> */
    public function unidadesAceitas(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from($this->banco->quoteName('#__centro_unidades'))
            ->where('publicada = 1');

        return array_values(array_map('intval', $this->banco->setQuery($consulta)->loadColumn()));
    }

    /** @return list<int> */
    public function cargosAceitos(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from($this->banco->quoteName('#__centro_opcoes'))
            ->where("lista = 'Cargos' AND ativa = 1");

        return array_values(array_map('intval', $this->banco->setQuery($consulta)->loadColumn()));
    }

    /** @return list<int> */
    public function opcoesAceitas(Lista $lista): array
    {
        $nome = $lista->value;
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from($this->banco->quoteName('#__centro_opcoes'))
            ->where('lista = :lista AND ativa = 1')
            ->bind(':lista', $nome);

        return array_values(array_map('intval', $this->banco->setQuery($consulta)->loadColumn()));
    }

    /** @return list<int> */
    public function pedidosRealizadosDaConta(int $contaId): array
    {
        [$realizada, $site] = [EstadoVisita::Realizada->value, OrigemVisita::Site->value];
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from($this->banco->quoteName(RepositorioDeVisitasJoomla::TABELA))
            ->where('registrado_por = :conta AND estado = :estado AND origem = :origem')
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->bind(':estado', $realizada)
            ->bind(':origem', $site);

        return array_values(array_map('intval', $this->banco->setQuery($consulta)->loadColumn()));
    }
}
