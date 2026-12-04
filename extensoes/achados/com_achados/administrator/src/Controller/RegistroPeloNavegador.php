<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Controller;

use Blx\Component\Achados\Administrator\Dominio\DadosDoRegistro;
use Blx\Component\Achados\Administrator\Dominio\DadosTecnicos;
use Blx\Component\Achados\Administrator\Dominio\Marcacao;
use Blx\Component\Achados\Administrator\Dominio\RegistroInvalido;
use Blx\Component\Achados\Administrator\Dominio\Retangulo;
use Blx\Component\Achados\Administrator\Dominio\TipoMarcacao;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use DateTimeImmutable;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * Recebe o achado que o captura.js envia (JSON), no site e no painel, que têm sessões separadas. Só quem tem
 * login registra (RN-ACH-01); a versão do site e os perfis vêm do servidor, não do navegador (RN-ACH-04).
 */
trait RegistroPeloNavegador
{
    public function registrar(): void
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return;
        }
        $aplicacao->getLanguage()->load('com_achados', JPATH_ADMINISTRATOR . '/components/com_achados');
        $usuario = $aplicacao->getIdentity();
        try {
            if (!Session::checkToken('get') || $usuario === null || $usuario->guest) {
                throw new RegistroInvalido('sem_permissao');
            }
            $corpo = (array) json_decode((string) file_get_contents('php://input'), true);
            $id = AchadosComponent::instancia()->registrarAchado()->executar(
                $this->dadosDoRegistro($corpo, $usuario),
                $this->captura((string) ($corpo['captura'] ?? '')),
                $usuario->authorise('achados.gerir', 'com_achados')
            );
            $resposta = ['ok' => true, 'id' => $id];
        } catch (RegistroInvalido $erro) {
            $resposta = ['ok' => false, 'erro' => Text::_('COM_ACHADOS_ERRO_' . strtoupper($erro->getMessage()))];
        }
        $aplicacao->setHeader('Content-Type', 'application/json; charset=utf-8');
        $aplicacao->sendHeaders();
        echo json_encode($resposta, JSON_UNESCAPED_UNICODE);
        $aplicacao->close();
    }

    /** @param array<mixed> $corpo */
    private function dadosDoRegistro(array $corpo, User $usuario): DadosDoRegistro
    {
        $tecnicos = (array) ($corpo['tecnicos'] ?? []);
        $erros = array_values(array_map('strval', (array) ($tecnicos['erros'] ?? [])));

        return new DadosDoRegistro(
            (int) $usuario->id,
            (string) ($corpo['endereco'] ?? ''),
            (string) ($corpo['titulo'] ?? ''),
            (string) ($corpo['descricao'] ?? ''),
            array_map($this->marcacao(...), array_values((array) ($corpo['marcacoes'] ?? []))),
            new DadosTecnicos(
                AchadosComponent::instancia()->parametros()->versaoDoSite(),
                $this->perfis($usuario),
                mb_substr((string) ($tecnicos['navegador'] ?? ''), 0, 200),
                mb_substr((string) ($tecnicos['tela'] ?? ''), 0, 40),
                $erros
            ),
            new DateTimeImmutable()
        );
    }

    private function marcacao(mixed $dados): Marcacao
    {
        $dados = (array) $dados + ['tipo' => '', 'x' => -1, 'y' => -1, 'largura' => -1, 'altura' => -1];
        $tipo = TipoMarcacao::tryFrom((string) $dados['tipo']) ?? throw new RegistroInvalido('marcacao_tipo');
        $medidas = array_map('floatval', [$dados['x'], $dados['y'], $dados['largura'], $dados['altura']]);
        $area = new Retangulo(...$medidas);

        return new Marcacao(
            $tipo->numerada() ? (int) ($dados['numero'] ?? 0) : 0,
            $tipo,
            $area,
            $tipo->numerada() ? mb_substr(trim((string) ($dados['comentario'] ?? '')), 0, 2000) : ''
        );
    }

    /** A captura chega como data URL; o formato é conferido pelo conteúdo no domínio (RN-ACH-12). */
    private function captura(string $dataUrl): ?string
    {
        if ($dataUrl === '') {
            return null;
        }
        $virgula = strpos($dataUrl, ',');
        $conteudo = base64_decode(substr($dataUrl, $virgula === false ? 0 : $virgula + 1), true);

        return $conteudo === false ? throw new RegistroInvalido('captura_formato') : $conteudo;
    }

    /** @return list<string> */
    private function perfis(User $usuario): array
    {
        $titulos = [];
        foreach (Access::getGroupsByUser((int) $usuario->id, false) as $grupo) {
            $titulos[] = (string) UserGroupsHelper::getInstance()->get((int) $grupo)?->title;
        }

        return array_values(array_filter($titulos));
    }
}
