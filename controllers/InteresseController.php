<?php

namespace Controllers;

use Models\InteresseModel;

require_once __DIR__ . '/../models/InteresseModel.php';

session_start();

header('Content-Type: application/json; charset=UTF-8');

$acao = $_GET['action'] ?? null;
$controller = new InteresseController();

switch ($acao) {
    case 'salvarInteresse':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->salvarInteresse();
        } else {
            $controller->json(['success' => false, 'message' => 'Método inválido.']);
        }
        break;
    case 'listarMensagens':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $controller->verificarAutenticacao();
            $controller->listarMensagens();
        } else {
            $controller->json(['success' => false, 'message' => 'Método inválido.']);
        }
        break;
    case 'excluirInteresse':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->verificarAutenticacao();
            $controller->excluirInteresse();
        } else {
            $controller->json(['success' => false, 'message' => 'Método inválido.']);
        }
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
        break;
}
exit;

class InteresseController
{
    private InteresseModel $model;

    public function __construct()
    {
        $this->model = new InteresseModel();
    }

    private function getJsonInput()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        return is_array($input) ? $input : [];
    }

    public function verificarAutenticacao()
    {
        if (empty($_SESSION['usuario'])) {
            http_response_code(401);
            $this->json(['success' => false, 'message' => 'Usuário não autenticado.']);
        }
    }

    public function salvarInteresse()
    {
        $dados = $this->getJsonInput();
        $idAnuncio = isset($dados['idAnuncio']) ? (int)$dados['idAnuncio'] : 0;
        $nome = trim($dados['nome'] ?? '');
        $telefone = trim($dados['telefone'] ?? '');
        $mensagem = trim($dados['mensagem'] ?? '');

        if ($idAnuncio <= 0 || $nome === '' || $mensagem === '') {
            $this->json(['success' => false, 'message' => 'Todos os campos obrigatórios devem ser preenchidos.']);
        }

        try {
            $this->model->salvarInteresse([
                'nome' => htmlspecialchars($nome, ENT_QUOTES, 'UTF-8'),
                'telefone' => htmlspecialchars($telefone, ENT_QUOTES, 'UTF-8'),
                'mensagem' => htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8'),
                'idanuncio' => $idAnuncio,
            ]);

            $this->json(['success' => true, 'message' => 'Interesse salvo com sucesso.']);
        } catch (\Exception $e) {
            $this->json(['success' => false, 'message' => 'Erro ao salvar interesse.']);
        }
    }

    public function listarMensagens()
    {
        $this->verificarAutenticacao();
        $anuncianteId = (int)$_SESSION['usuario']['id'];
        $mensagens = $this->model->listarPorAnunciante($anuncianteId);
        $this->json(['success' => true, 'mensagens' => $mensagens]);
    }

    public function excluirInteresse()
    {
        $this->verificarAutenticacao();
        $dados = $this->getJsonInput();
        $idInteresse = isset($dados['id']) ? (int)$dados['id'] : 0;

        if ($idInteresse <= 0) {
            $this->json(['success' => false, 'message' => 'ID de interesse inválido.']);
        }

        $usuarioId = (int)$_SESSION['usuario']['id'];

        if (!$this->model->pertenceAoUsuario($idInteresse, $usuarioId)) {
            $this->json(['success' => false, 'message' => 'Permissão negada.']);
        }

        $sucesso = $this->model->excluir($idInteresse);
        if (!$sucesso) {
            $this->json(['success' => false, 'message' => 'Erro ao excluir interesse.']);
        }

        $this->json(['success' => true, 'message' => 'Interesse excluído com sucesso.']);
    }

    public function json($data)
    {
        echo json_encode($data);
        exit;
    }
}
