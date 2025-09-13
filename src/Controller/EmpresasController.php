<?php

namespace App\Controller;

use App\Entity\Empresas;
use App\Repository\EmpresasRepository;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class EmpresasController extends AbstractController
{
    #[Route('/', name: 'visualizar_empresas', methods: ['GET'])]
    public function index(EmpresasRepository $empresasRepository): Response
    {
        $empresas = $empresasRepository->findAll();
        return $this->render('empresas/index.html.twig', [
            'empresas' => $empresas
        ]);
    }

    #[Route('/inserir', name: 'inserir_empresas_exibicao', methods: ['GET'])]
    public function exibirInclusao(EmpresasRepository $empresasRepository):Response
    {
        $empresas = $empresasRepository->findAll();
        return $this->render('empresas/exibir_inclusao.html.twig', [
            'empresas' => $empresas
        ]);
    }

    #[Route('/importar', name: 'importar_empresas', methods: ['GET'])]
    public function importar(Connection $conexao): Response
    {
        ini_set('max_execution_time', 0); 
        ini_set('memory_limit', '-1'); 

        $inicio = microtime(true);

        $caminhoArquivo = $this->getParameter('kernel.project_dir') . '/empresas.txt';

        $leituraArquivo = fopen($caminhoArquivo, "r");

        $limite = 1000;
        $dados = [];
        $contador = 0;

        while (($linha = fgets($leituraArquivo))) {
            $campos = explode(';', trim($linha));

            if (count($campos) < 7) {
                continue;
            }

            $dados[] = [
                'cnpj_basico' => $campos[0],
                'razao_social' => $campos[1],
                'natureza_juridica' => $campos[2],
                'qualificacao' => $campos[3],
                'capital_social' => $campos[4],
                'porte' => $campos[5],
                'ente_federativo_responsavel' => $campos[6],
            ];

            if (count($dados) >= $limite) {
                $this->inserirLote($conexao, $dados);
                $contador += count($dados);
                $dados = [];
            }
        }

        if (($dados)) {
            $this->inserirLote($conexao, $dados);
            $contador += count($dados);
        }

        fclose($leituraArquivo);

        $fim = microtime(true);
        $tempo = round($fim - $inicio, 2);
        $usoMemoria = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

        return new Response("
            Importação concluída com sucesso!<br>
            Total de registros: {$contador}.<br>
            Tempo total: {$tempo} segundos.<br>
            Pico de memória: {$usoMemoria} MB
        ");
    }

    private function inserirLote(Connection $conexao, array $linhas): void
    {
        if (empty($linhas)) {
            return;
        }

        $colunas = ['cnpj_basico', 'razao_social', 'natureza_juridica', 'qualificacao', 'capital_social', 'porte', 'ente_federativo_responsavel'];

        $placeholders = '(' . implode(',', array_fill(0, count($colunas), '?')) . ')';

        $sql = "INSERT INTO empresas (" . implode(',', $colunas) . ") VALUES ";
        $sql .= implode(',', array_fill(0, count($linhas), $placeholders));

        $lote = [];
        foreach ($linhas as $linha) {
            foreach ($colunas as $coluna) {
                $lote[] = $linha[$coluna];
            }
        }

        $conexao->executeStatement($sql, $lote);
    }

}