<?php

namespace Controllers;

use Models\AnuncioModel;

require_once __DIR__ . '/../models/AnuncioModel.php';

session_start();

header('Content-Type: application/json; charset=UTF-8');

$acao = $_GET['action'] ?? null;
$controller = new AnuncioController();

switch ($acao) {
    case 'listarMarcas':
        $controller->listarMarcas();
        break;
    case 'listarModelos':
        $controller->listarModelos();
        break;
    case 'listarCidades':
        $controller->listarCidades();
        break;
    case 'buscarPublico':
        $controller->buscarPublico();
        break;
    case 'detalhes':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $controller->detalhes();
        } else {
            $controller->json(['success' => false, 'message' => 'Método inválido.']);
        }
        break;
    case 'criar':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->verificarAutenticacao();
            $controller->criar();
        } else {
            $controller->json(['success' => false, 'message' => 'Método inválido.']);
        }
        break;
    case 'listarMeus':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $controller->verificarAutenticacao();
            $controller->listarMeus();
        } else {
            $controller->json(['success' => false, 'message' => 'Método inválido.']);
        }
        break;
    case 'excluir':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->verificarAutenticacao();
            $controller->excluir();
        } else {
            $controller->json(['success' => false, 'message' => 'Método inválido.']);
        }
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
        break;
}
exit;

class AnuncioController
{
    private AnuncioModel $model;
    private string $uploadDir;

    public function __construct()
    {
        $this->model = new AnuncioModel();
        $this->uploadDir = realpath(__DIR__ . '/../uploads') ?: __DIR__ . '/../uploads';

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    public function verificarAutenticacao()
    {
        if (empty($_SESSION['usuario'])) {
            http_response_code(401);
            $this->json(['success' => false, 'message' => 'Usuário não autenticado.']);
        }
    }

    private function getRequestParams()
    {
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
            $input = json_decode(file_get_contents('php://input'), true);
            if (is_array($input)) {
                return $input;
            }
        }

        return $_REQUEST;
    }

    private function resolverNomeFoto($nomeFoto = null)
    {
        $candidatos = [];

        if (is_string($nomeFoto) && trim($nomeFoto) !== '') {
            $candidatos[] = trim($nomeFoto);
        }

        $candidatos[] = $this->buscarPrimeiraFotoDisponivel();

        foreach ($candidatos as $candidato) {
            if ($candidato === null || $candidato === '') {
                continue;
            }

            $nomeArquivo = basename((string)$candidato);
            $arquivo = $this->uploadDir . DIRECTORY_SEPARATOR . $nomeArquivo;

            if ($nomeArquivo !== '' && file_exists($arquivo)) {
                return $nomeArquivo;
            }
        }

        return null;
    }

    private function buscarPrimeiraFotoDisponivel()
    {
        $arquivos = glob($this->uploadDir . DIRECTORY_SEPARATOR . '*');
        if (!is_array($arquivos)) {
            return null;
        }

        $fotos = array_values(array_filter($arquivos, function ($arquivo) {
            return is_file($arquivo);
        }));

        sort($fotos);

        return $fotos[0] ? basename($fotos[0]) : null;
    }

    private function normalizarAnuncio(array $anuncio): array
    {
        if (isset($anuncio['NomeArqFoto'])) {
            $anuncio['NomeArqFoto'] = $this->resolverNomeFoto($anuncio['NomeArqFoto']);
        }

        if (isset($anuncio['fotos']) && is_array($anuncio['fotos'])) {
            $anuncio['fotos'] = array_values(array_filter(array_map(function ($foto) {
                return $this->resolverNomeFoto($foto);
            }, $anuncio['fotos'])));
        }

        return $anuncio;
    }

    private function normalizarAnuncios(array $anuncios): array
    {
        return array_map(function ($anuncio) {
            return is_array($anuncio) ? $this->normalizarAnuncio($anuncio) : [];
        }, $anuncios);
    }

    public function listarMarcas()
    {
        $marcas = $this->model->listarMarcas();
        $this->json(['success' => true, 'marcas' => $marcas]);
    }

    public function listarModelos()
    {
        $params = $this->getRequestParams();
        $marca = trim($params['marca'] ?? '');

        if ($marca === '') {
            $this->json(['success' => true, 'modelos' => []]);
        }

        $modelos = $this->model->listarModelos($marca);
        $this->json(['success' => true, 'modelos' => $modelos]);
    }

    public function listarCidades()
    {
        $params = $this->getRequestParams();
        $marca = trim($params['marca'] ?? '');
        $modelo = trim($params['modelo'] ?? '');

        if ($marca === '' || $modelo === '') {
            $this->json(['success' => true, 'cidades' => []]);
        }

        $cidades = $this->model->listarCidades($marca, $modelo);
        $this->json(['success' => true, 'cidades' => $cidades]);
    }

    public function buscarPublico()
    {
        $params = $this->getRequestParams();
        $marca = trim($params['marca'] ?? '');
        $modelo = trim($params['modelo'] ?? '');
        $cidade = trim($params['cidade'] ?? '');

        $anuncios = $this->model->buscarPublico($marca, $modelo, $cidade);
        $this->json(['success' => true, 'anuncios' => $this->normalizarAnuncios($anuncios)]);
    }

    public function detalhes()
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            $this->json(['success' => false, 'message' => 'ID inválido.']);
        }

        $anuncio = $this->model->buscarPorIdComFotos($id);
        if ($anuncio === null) {
            $this->json(['success' => false, 'message' => 'Anúncio não encontrado.']);
        }

        $this->json(['success' => true, 'anuncio' => $this->normalizarAnuncio($anuncio)]);
    }

    public function criar()
    {
        $dados = $_POST;
        $files = $_FILES['fotos'] ?? null;

        $required = ['marca', 'modelo', 'ano', 'cor', 'quilometragem', 'descricao', 'valor', 'estado', 'cidade'];
        foreach ($required as $campo) {
            if (empty($dados[$campo])) {
                $this->json(['success' => false, 'message' => "O campo {$campo} é obrigatório."]);
            }
        }

        if (empty($files) || !isset($files['name']) || count(array_filter($files['name'])) === 0) {
            $this->json(['success' => false, 'message' => 'Ao menos uma foto é obrigatória.']);
        }

        $fotosSalvas = [];
        $this->model->beginTransaction();

        try {
            $idAnuncio = $this->model->criarAnuncio([
                'marca' => htmlspecialchars($dados['marca'], ENT_QUOTES, 'UTF-8'),
                'modelo' => htmlspecialchars($dados['modelo'], ENT_QUOTES, 'UTF-8'),
                'ano' => (int)$dados['ano'],
                'cor' => htmlspecialchars($dados['cor'], ENT_QUOTES, 'UTF-8'),
                'quilometragem' => (int)$dados['quilometragem'],
                'descricao' => htmlspecialchars($dados['descricao'], ENT_QUOTES, 'UTF-8'),
                'valor' => $dados['valor'],
                'estado' => htmlspecialchars($dados['estado'], ENT_QUOTES, 'UTF-8'),
                'cidade' => htmlspecialchars($dados['cidade'], ENT_QUOTES, 'UTF-8'),
                'idanunciante' => (int)$_SESSION['usuario']['id'],
            ]);

            $fotosSalvas = $this->processarUpload($files);
            $this->model->salvarFotos($idAnuncio, $fotosSalvas);

            $this->model->commit();
            $this->json(['success' => true, 'message' => 'Anúncio criado com sucesso.']);
        } catch (\Exception $e) {
            $this->model->rollBack();
            $this->removerArquivos($fotosSalvas);
            $this->json(['success' => false, 'message' => 'Erro ao criar anúncio.']);
        }
    }

    private function processarUpload($files)
    {
        $fotosSalvas = [];

        foreach ($files['tmp_name'] as $index => $tmpName) {
            if (!is_uploaded_file($tmpName)) {
                continue;
            }

            $nomeOriginal = basename($files['name'][$index]);
            $extensao = pathinfo($nomeOriginal, PATHINFO_EXTENSION);
            $nomeUnico = uniqid('anuncio_', true) . '.' . ($extensao ?: 'jpg');
            $destino = $this->uploadDir . DIRECTORY_SEPARATOR . $nomeUnico;

            if (!move_uploaded_file($tmpName, $destino)) {
                throw new \RuntimeException('Falha ao mover arquivo de imagem.');
            }

            $fotosSalvas[] = $nomeUnico;
        }

        if (empty($fotosSalvas)) {
            throw new \RuntimeException('Nenhuma foto válida enviada.');
        }

        return $fotosSalvas;
    }

    public function listarMeus()
    {
        $anuncios = $this->model->listarPorUsuario((int)$_SESSION['usuario']['id']);
        $this->json(['success' => true, 'anuncios' => $this->normalizarAnuncios($anuncios)]);
    }

    public function excluir()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $idAnuncio = isset($input['id']) ? (int)$input['id'] : 0;

        if ($idAnuncio <= 0) {
            $this->json(['success' => false, 'message' => 'ID de anúncio inválido.']);
        }

        $fotos = $this->model->buscarFotos($idAnuncio);
        $excluido = $this->model->excluir($idAnuncio, (int)$_SESSION['usuario']['id']);

        if (!$excluido) {
            $this->json(['success' => false, 'message' => 'Anúncio não encontrado ou sem permissão.']);
        }

        $this->removerArquivos($fotos);

        $this->json(['success' => true, 'message' => 'Anúncio excluído com sucesso.']);
    }

    private function removerArquivos($fotos)
    {
        foreach ($fotos as $nomeFoto) {
            $arquivo = $this->uploadDir . DIRECTORY_SEPARATOR . $nomeFoto;
            if (file_exists($arquivo)) {
                unlink($arquivo);
            }
        }
    }

    public function json($data)
    {
        echo json_encode($data);
        exit;
    }
}
