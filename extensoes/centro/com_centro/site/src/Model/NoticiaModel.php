<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Firjan\Component\Centro\Site\Helper\Perfil;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Tela 7 e confirmação: o que volta para o formulário depois do envio e o resumo do que foi enviado. */
final class NoticiaModel extends BaseDatabaseModel
{
    public const ESTADO_FORMULARIO = 'com_centro.noticia.formulario';
    public const ESTADO_ENVIADO = 'com_centro.noticia.enviado';

    /** @var ?array<string, mixed> */
    private ?array $guardado = null;

    /**
     * O que volta para o formulário depois de um envio que não passou; lido uma vez e apagado.
     *
     * @return array<string, mixed> com dados e erros
     */
    public function guardado(): array
    {
        if ($this->guardado === null) {
            $aplicacao = Factory::getApplication();
            if (!$aplicacao instanceof CMSApplication) {
                return [];
            }
            $guardado = $aplicacao->getUserState(self::ESTADO_FORMULARIO, []);
            $aplicacao->setUserState(self::ESTADO_FORMULARIO, null);
            $this->guardado = is_array($guardado) ? $guardado : [];
        }

        return $this->guardado;
    }

    /**
     * RN-37: quem entrou já vê nome, e-mail e cargo da conta, e pode corrigir. RN-54: "Contar como foi" chega com
     * "Visita ou evento no prédio" e o pedido já escolhidos.
     *
     * @return array<string, mixed>
     */
    public function dados(): array
    {
        $dados = $this->guardado()['dados'] ?? [];
        if (is_array($dados) && $dados !== []) {
            return $dados;
        }
        $usuario = Factory::getApplication()->getIdentity();

        if ($usuario === null || $usuario->guest) {
            return [];
        }
        $entrada = Factory::getApplication()->getInput();
        $visita = $entrada->getInt('visita');

        return [
            'nome' => $usuario->name,
            'email' => $usuario->email,
            'cargo_id' => Perfil::cargo((int) $usuario->id),
        ] + Perfil::unidade((int) $usuario->id) + Perfil::telefone((int) $usuario->id)
            + ($entrada->getCmd('sobre') === NoticiaEnviada::SOBRE_PEDIDO && $visita > 0
            ? ['sobre' => NoticiaEnviada::SOBRE_PEDIDO, 'visita_id' => (string) $visita] : []);
    }

    /**
     * Confirmação: título, categoria e se houve foto; o mesmo para o envio descartado (RN-23).
     *
     * @return array<string, string|bool>
     */
    public function resumo(NoticiaEnviada $noticia, bool $comFoto): array
    {

        return [
            'email' => $noticia->solicitante->email,
            'titulo' => $noticia->titulo,
            'categoria' => $noticia->categoriaId === null ? Text::_('COM_CENTRO_NOTICIA_SEM_CATEGORIA')
                : $this->nomeDaCategoria($noticia->categoriaId),
            'foto' => $comFoto,
        ];
    }

    /**
     * RN-53: os pedidos que a conta fez pelo site e já foram realizados, do mais recente, como "Nome, 10/12".
     *
     * @return list<array{valor: string, texto: string}>
     */
    public function pedidosParaContar(int $contaId): array
    {
        $banco = $this->getDatabase();
        [$realizada, $site] = [EstadoVisita::Realizada->value, OrigemVisita::Site->value];
        $consulta = $banco->getQuery(true)
            ->select(['v.id', 'v.natureza', 'v.evento_nome', 'v.inicio_em'])
            ->select(OrganizacoesDaVisita::nomesEmSql($banco, 'v') . ' AS organizacoes')
            ->from($banco->quoteName(RepositorioDeVisitasJoomla::TABELA, 'v'))
            ->where('v.registrado_por = :conta AND v.estado = :estado AND v.origem = :origem')
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->bind(':estado', $realizada)
            ->bind(':origem', $site)
            ->order('v.inicio_em DESC');

        return array_map(static fn (object $pedido): array => [
            'valor' => (string) $pedido->id,
            'texto' => ($pedido->natureza === 'evento' ? (string) $pedido->evento_nome
                : OrganizacoesDaVisita::juntar($pedido->organizacoes))
                . ', ' . (new \DateTimeImmutable((string) $pedido->inicio_em))->format('d/m'),
        ], $banco->setQuery($consulta)->loadObjectList());
    }

    private function nomeDaCategoria(int $id): string
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select('title')
            ->from($banco->quoteName('#__categories'))
            ->where('id = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return (string) $banco->setQuery($consulta)->loadResult();
    }
}
