<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Factory;
use Joomla\CMS\User\UserHelper;
use Joomla\Database\ParameterType;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Quatro achados fictícios, como no mockup da tela 16, gravados direto nas tabelas do com_achados: o Centro não
 * importa classes do componente de achados (ADR 0005). Os fictícios levam a versão "exemplo" nos dados técnicos.
 * Sem o com_achados instalado, não faz nada.
 */
trait ComAchadosDeExemplo
{
    private const MARCA_DOS_ACHADOS = '%"versao":"exemplo"%';

    /** Autor, título da tela, endereço, estado, marcações [tipo, comentário], horas atrás. */
    private const ACHADOS = [
        ['F', 'Início, agenda da semana', '/', 'em_analise', [
            ['erro', 'O aviso de conflito aparece, mas não diz com qual visita.'],
            ['sugestao', 'Mostrar a semana seguinte já na quinta.'],
        ], 30],
        ['A', 'Pedir visita', '/index.php/pedir-visita', 'aberto', [
            ['atencao', 'O campo de horário fecha antes de escolher.'],
        ], 52],
        ['F', 'Enviar pauta', '/index.php/enviar-pauta', 'em_desenvolvimento', [
            ['atencao', 'Não fica claro o tamanho máximo da foto.'],
        ], 80],
        ['admin', 'Painel: Visitas', '/administrator/index.php?option=com_centro&view=visitas', 'aceito', [], 100],
    ];

    private function temAchados(): bool
    {
        $tabelas = $this->banco()->getTableList();

        return in_array($this->banco()->replacePrefix('#__achados'), $tabelas, true);
    }

    private function apagarAchadosDeExemplo(): int
    {
        if (!$this->temAchados()) {
            return 0;
        }
        $marca = self::MARCA_DOS_ACHADOS;
        $consulta = $this->banco()->getQuery(true)
            ->select(['id', 'imagem'])
            ->from($this->banco()->quoteName('#__achados'))
            ->where('dados_tecnicos LIKE :marca')
            ->bind(':marca', $marca);
        $achados = $this->banco()->setQuery($consulta)->loadObjectList();
        foreach ($achados as $achado) {
            $imagem = $this->pastaDasCapturas() . '/' . basename((string) $achado->imagem);
            if ($achado->imagem !== null && is_file($imagem)) {
                unlink($imagem);
            }
            foreach (['achados_marcacoes', 'achados_historico', 'achados_comentarios', 'achados_leituras'] as $tabela) {
                $this->apagarLinhas('#__' . $tabela, 'achado_id', (int) $achado->id);
            }
            $this->apagarLinhas('#__achados', 'id', (int) $achado->id);
        }

        return count($achados);
    }

    private function criarAchadosDeExemplo(): int
    {
        if (!$this->temAchados()) {
            return 0;
        }
        $autores = ['A' => $this->criarPessoa('A'), 'F' => $this->criarPessoa('F'), 'admin' => $this->superusuario()];
        foreach (self::ACHADOS as [$autor, $titulo, $endereco, $estado, $marcacoes, $horas]) {
            $quando = Factory::getDate("-{$horas} hours")->toSql();
            $id = $this->inserirAchado($autores[$autor], $titulo, $endereco, $quando);
            foreach ($marcacoes as $posicao => [$tipo, $comentario]) {
                $this->inserir('#__achados_marcacoes', ['achado_id' => $id, 'numero' => $posicao + 1, 'tipo' => $tipo,
                    'x' => 0.1 + 0.3 * $posicao, 'y' => 0.2, 'largura' => 0.25, 'altura' => 0.15,
                    'comentario' => $comentario]);
            }
            $this->inserirHistorico($id, null, 'aberto', $autores[$autor], $quando);
            if ($estado !== 'aberto') {
                $depois = Factory::getDate("-{$horas} hours +2 hours")->toSql();
                $this->inserirHistorico($id, 'aberto', $estado, $autores['admin'], $depois);
                $this->inserir('#__achados_comentarios', ['achado_id' => $id, 'autor_id' => $autores['admin'],
                    'texto' => 'Resposta fictícia da administração.', 'quando' => $depois]);
            }
            $ultima = $estado === 'aberto' ? $quando : Factory::getDate("-{$horas} hours +2 hours")->toSql();
            $this->atualizarAchado($id, $estado, $this->desenharCaptura($id), $ultima);
        }

        return count(self::ACHADOS);
    }

    private function inserirAchado(int $autor, string $titulo, string $endereco, string $quando): int
    {
        $tecnicos = ['versao' => 'exemplo', 'perfis' => ['Contribuidor'], 'navegador' => 'Chrome no Android',
            'tela' => '390 × 844', 'erros' => []];

        $json = (string) json_encode($tecnicos, JSON_UNESCAPED_UNICODE);

        return $this->inserir('#__achados', ['autor_id' => $autor, 'endereco' => $endereco, 'titulo_tela' => $titulo,
            'descricao' => '', 'estado' => 'aberto', 'dados_tecnicos' => $json,
            'criado_em' => $quando, 'atualizado_em' => $quando]);
    }

    private function inserirHistorico(int $achado, ?string $de, string $para, int $autor, string $quando): void
    {
        $this->inserir('#__achados_historico', ['achado_id' => $achado, 'de' => $de, 'para' => $para,
            'autor_id' => $autor, 'quando' => $quando]);
    }

    private function atualizarAchado(int $id, string $estado, string $imagem, string $ultima): void
    {
        $linha = (object) ['id' => $id, 'estado' => $estado, 'imagem' => $imagem, 'atualizado_em' => $ultima];
        $this->banco()->updateObject('#__achados', $linha, 'id');
    }

    /** Captura fictícia de 390 × 600 com dois retângulos, sem dados reais. */
    private function desenharCaptura(int $id): string
    {
        $imagem = imagecreatetruecolor(390, 600);
        imagefilledrectangle($imagem, 0, 0, 390, 600, (int) imagecolorallocate($imagem, 238, 242, 247));
        imagefilledrectangle($imagem, 20, 60, 370, 160, (int) imagecolorallocate($imagem, 255, 255, 255));
        imagerectangle($imagem, 39, 120, 136, 210, (int) imagecolorallocate($imagem, 179, 38, 30));
        $pasta = $this->pastaDasCapturas();
        if (!is_dir($pasta) && !mkdir($pasta, 0750, true) && !is_dir($pasta)) {
            throw new RuntimeException("Não foi possível criar {$pasta}.");
        }
        $nome = $id . '-exemplo.png';
        imagepng($imagem, $pasta . '/' . $nome);

        return $nome;
    }

    private function pastaDasCapturas(): string
    {
        return dirname(JPATH_ROOT) . '/achados-capturas';
    }

    /** Conta fictícia, sem senha conhecida: serve só para assinar os achados de exemplo. */
    private function criarPessoa(string $letra): int
    {
        $senha = UserHelper::genRandomPassword(24);
        $usuario = self::PREFIXO_DOS_USUARIOS . 'pessoa-' . strtolower($letra);
        $dados = ['name' => "Pessoa Exemplo {$letra}", 'username' => $usuario,
            'email' => 'pessoa.' . strtolower($letra) . '@exemplo.invalid', 'password' => $senha, 'password2' => $senha,
            'block' => 0, 'groups' => [2]];
        $usuarios = $this->modelo('com_users', 'User');
        if (!$usuarios->save($dados)) {
            throw new RuntimeException('Falha ao criar a pessoa fictícia: ' . $usuarios->getError());
        }

        return (int) $usuarios->getState('user.id');
    }

    private function superusuario(): int
    {
        return (int) $this->aplicacao()->getIdentity()?->id;
    }

    /** @param array<string, scalar|null> $campos */
    private function inserir(string $tabela, array $campos): int
    {
        $linha = (object) $campos;
        $this->banco()->insertObject($tabela, $linha, 'id');

        return (int) ($linha->id ?? 0);
    }

    private function apagarLinhas(string $tabela, string $coluna, int $valor): void
    {
        $consulta = $this->banco()->getQuery(true)
            ->delete($this->banco()->quoteName($tabela))
            ->where($this->banco()->quoteName($coluna) . ' = :valor')
            ->bind(':valor', $valor, ParameterType::INTEGER);
        $this->banco()->setQuery($consulta)->execute();
    }
}
