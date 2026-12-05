<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Site\Helper\Perfil;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

/** "Pedido administrativo" e a confirmação (RN-105): o que volta ao formulário e o resumo do enviado. */
final class AdministrativoModel extends BaseDatabaseModel
{
    public const ESTADO_FORMULARIO = 'com_centro.administrativo.formulario';
    public const ESTADO_ENVIADO = 'com_centro.administrativo.enviado';

    /** @var ?array<string, mixed> */
    private ?array $guardado = null;

    /** @return array<string, mixed> com dados e erros; lido uma vez e apagado */
    public function guardado(): array
    {
        if ($this->guardado === null) {
            $this->guardado = $this->lerUmaVez(self::ESTADO_FORMULARIO);
        }

        return $this->guardado;
    }

    /** @return array<string, mixed> o resumo da confirmação, lido uma vez */
    public function enviado(): array
    {
        return $this->lerUmaVez(self::ESTADO_ENVIADO);
    }

    /**
     * RN-55, RN-95: quem entrou já vê nome, e-mail, cargo e unidade da conta, e pode corrigir.
     *
     * @return array{0: array<string, string>, 1: array<string, string>} os campos do Solicitante e os do caminho
     */
    public function dados(): array
    {
        $dados = $this->guardado()['dados'] ?? [];
        if (is_array($dados) && $dados !== []) {
            $caminho = is_array($dados['caminho'] ?? null) ? $dados['caminho'] : [];

            return [self::textos($dados), self::textos($caminho)];
        }
        $usuario = Factory::getApplication()->getIdentity();
        if ($usuario === null || $usuario->guest) {
            return [[], []];
        }

        return [[
            'nome' => (string) $usuario->name,
            'email' => (string) $usuario->email,
            'cargo_id' => (string) Perfil::cargo((int) $usuario->id),
        ] + Perfil::unidade((int) $usuario->id) + Perfil::coordenacao((int) $usuario->id)
            + Perfil::telefone((int) $usuario->id), []];
    }

    /**
     * @param array<mixed> $campos
     * @return array<string, string>
     */
    private static function textos(array $campos): array
    {
        $textos = [];
        foreach ($campos as $nome => $valor) {
            if (is_string($nome) && is_scalar($valor)) {
                $textos[$nome] = (string) $valor;
            }
        }

        return $textos;
    }

    /** @return array<string, mixed> */
    private function lerUmaVez(string $chave): array
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return [];
        }
        $valor = $aplicacao->getUserState($chave, []);
        $aplicacao->setUserState($chave, null);

        return is_array($valor) ? $valor : [];
    }
}
