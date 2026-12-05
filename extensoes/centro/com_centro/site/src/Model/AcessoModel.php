<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Site\Helper\Perfil;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

/** "Pedir acesso" e a confirmação (RN-85, RN-91): o que volta ao formulário e o resumo do enviado. */
final class AcessoModel extends BaseDatabaseModel
{
    public const ESTADO_FORMULARIO = 'com_centro.acesso.formulario';
    public const ESTADO_ENVIADO = 'com_centro.acesso.enviado';

    /** @var ?array<string, mixed> */
    private ?array $guardado = null;

    /**
     * O que volta ao formulário depois de um envio que não passou; lido uma vez e apagado.
     *
     * @return array<string, mixed> com dados e erros
     */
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
     * RN-55, RN-22, RN-95: quem entrou já vê nome, e-mail, cargo e unidade da conta, e pode corrigir.
     *
     * @return array<string, string|list<string>> as caixas de Hub+ e de áreas comuns voltam como lista
     */
    public function dados(): array
    {
        $dados = $this->guardado()['dados'] ?? [];
        if (is_array($dados) && $dados !== []) {
            return array_map(
                static fn (mixed $valor): string|array => is_array($valor)
                    ? array_values(array_map('strval', array_filter($valor, 'is_scalar')))
                    : (is_scalar($valor) ? (string) $valor : ''),
                $dados
            );
        }
        $usuario = Factory::getApplication()->getIdentity();
        if ($usuario === null || $usuario->guest) {
            return ['para_mim' => '1'];
        }

        return [
            'para_mim' => '1',
            'nome' => (string) $usuario->name,
            'email' => (string) $usuario->email,
            'cargo_id' => (string) Perfil::cargo((int) $usuario->id),
        ] + Perfil::unidade((int) $usuario->id) + Perfil::telefone((int) $usuario->id);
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
