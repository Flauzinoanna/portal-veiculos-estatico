<?php

namespace Controllers;

use Models\AnuncianteModel;

require_once __DIR__ . '/../models/AnuncianteModel.php';

session_start();

header('Content-Type: application/json; charset=UTF-8');

$acao = $_GET['action'] ?? null;
$response = ['success' => false, 'message' => 'Ação inválida.'];

$controller = new AuthController();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método inválido.']);
    exit;
}

switch ($acao) {
    case 'register':
        $controller->register();
        break;
    case 'login':
        $controller->login();
        break;
    default:
        echo json_encode($response);
        break;
}

class AuthController
{
    private AnuncianteModel $model;

    public function __construct()
    {
        $this->model = new AnuncianteModel();
    }

    private function getJsonInput()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        return is_array($input) ? $input : [];
    }

    public function register()
    {
        $dados = $this->getJsonInput();

        $nome = trim($dados['nome'] ?? '');
        $cpf = trim($dados['cpf'] ?? '');
        $email = trim($dados['email'] ?? '');
        $senha = $dados['senha'] ?? '';
        $telefone = trim($dados['telefone'] ?? '');

        if ($nome === '' || $cpf === '' || $email === '' || $senha === '') {
            $this->json(['success' => false, 'message' => 'Todos os campos obrigatórios devem ser preenchidos.']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['success' => false, 'message' => 'Email inválido.']);
        }

        if ($this->model->buscarPorEmail($email)) {
            $this->json(['success' => false, 'message' => 'Este e-mail já está cadastrado.']);
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        try {
            $id = $this->model->criarAnunciante([
                'nome' => htmlspecialchars($nome, ENT_QUOTES, 'UTF-8'),
                'cpf' => htmlspecialchars($cpf, ENT_QUOTES, 'UTF-8'),
                'email' => htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
                'senhaHash' => $senhaHash,
                'telefone' => htmlspecialchars($telefone, ENT_QUOTES, 'UTF-8'),
            ]);

            $this->json(['success' => true, 'message' => 'Cadastro realizado com sucesso.', 'id' => $id]);
        } catch (\Exception $e) {
            $this->json(['success' => false, 'message' => 'Erro ao cadastrar usuário.']);
        }
    }

    public function login()
    {
        $dados = $this->getJsonInput();

        $email = trim($dados['email'] ?? '');
        $senha = $dados['senha'] ?? '';

        if ($email === '' || $senha === '') {
            $this->json(['success' => false, 'message' => 'Email e senha são obrigatórios.']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['success' => false, 'message' => 'Email inválido.']);
        }

        $usuario = $this->model->buscarPorEmail($email);

        if (!$usuario || !password_verify($senha, $usuario['SenhaHash'])) {
            $this->json(['success' => false, 'message' => 'Email ou senha incorretos.']);
        }

        $_SESSION['usuario'] = [
            'id' => $usuario['Id'],
            'nome' => $usuario['Nome'],
            'email' => $usuario['Email'],
        ];

        $this->json(['success' => true, 'message' => 'Login realizado com sucesso.']);
    }

    public function json($data)
    {
        echo json_encode($data);
        exit;
    }
}
