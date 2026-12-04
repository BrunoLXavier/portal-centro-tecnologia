<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Firjan\Component\Centro\Site\Helper\Perfil;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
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
     * RN-37: quem entrou já vê nome, e-mail e cargo da conta, e pode corrigir.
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

        return [
            'nome' => $usuario->name,
            'email' => $usuario->email,
            'cargo_id' => Perfil::cargo((int) $usuario->id),
        ];
    }

    /**
     * Confirmação: título, categoria, edição e se houve foto; o mesmo para o envio descartado (RN-23).
     *
     * @return array<string, string|bool>
     */
    public function resumo(NoticiaEnviada $noticia, bool $comFoto): array
    {
        $edicao = $noticia->edicaoId === null ? null
            : CentroComponent::instancia()->edicoes()->edicao($noticia->edicaoId);

        return [
            'email' => $noticia->email,
            'titulo' => $noticia->titulo,
            'categoria' => $this->nomeDaCategoria($noticia->categoriaId),
            'edicao' => $edicao === null ? '' : EdicoesDaConecta::rotulo($edicao),
            'foto' => $comFoto,
        ];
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
