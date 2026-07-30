<?php

namespace Models;

use Config\Conexao;
use PDO;

require_once __DIR__ . '/../config/Conexao.php';

class InteresseModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexao::getInstance();
    }

    public function salvarInteresse($dados)
    {
        $sql = 'INSERT INTO Interesse (Nome, Telefone, Mensagem, DataHora, IdAnuncio) VALUES (:nome, :telefone, :mensagem, NOW(), :idanuncio)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nome', $dados['nome'], PDO::PARAM_STR);
        $stmt->bindValue(':telefone', $dados['telefone'], PDO::PARAM_STR);
        $stmt->bindValue(':mensagem', $dados['mensagem'], PDO::PARAM_STR);
        $stmt->bindValue(':idanuncio', $dados['idanuncio'], PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->pdo->lastInsertId();
    }

    public function listarPorAnunciante($idUsuario)
    {
        $sql = 'SELECT i.Id, i.Nome, i.Telefone, i.Mensagem, i.DataHora, i.IdAnuncio, a.Marca, a.Modelo FROM Interesse i INNER JOIN Anuncio a ON a.Id = i.IdAnuncio WHERE a.IdAnunciante = :idusuario ORDER BY i.DataHora DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idusuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function pertenceAoUsuario($idInteresse, $idUsuario)
    {
        $sql = 'SELECT COUNT(*) FROM Interesse i INNER JOIN Anuncio a ON a.Id = i.IdAnuncio WHERE i.Id = :id AND a.IdAnunciante = :idusuario';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $idInteresse, PDO::PARAM_INT);
        $stmt->bindValue(':idusuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$stmt->fetchColumn() > 0;
    }

    public function excluir($idInteresse)
    {
        $sql = 'DELETE FROM Interesse WHERE Id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $idInteresse, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
