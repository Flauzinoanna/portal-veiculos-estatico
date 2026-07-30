<?php

namespace Models;

use Config\Conexao;
use PDO;
use PDOException;

require_once __DIR__ . '/../config/Conexao.php';

class AnuncianteModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexao::getInstance();
    }

    public function criarAnunciante($dados)
    {
        $sql = 'INSERT INTO Anunciante (Nome, CPF, Email, SenhaHash, Telefone) VALUES (:nome, :cpf, :email, :senha, :telefone)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nome', $dados['nome'], PDO::PARAM_STR);
        $stmt->bindValue(':cpf', $dados['cpf'], PDO::PARAM_STR);
        $stmt->bindValue(':email', $dados['email'], PDO::PARAM_STR);
        $stmt->bindValue(':senha', $dados['senhaHash'], PDO::PARAM_STR);
        $stmt->bindValue(':telefone', $dados['telefone'] ?? null, PDO::PARAM_STR);
        $stmt->execute();

        return (int)$this->pdo->lastInsertId();
    }

    public function buscarPorEmail($email)
    {
        $sql = 'SELECT Id, Nome, CPF, Email, SenhaHash, Telefone FROM Anunciante WHERE Email = :email LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        $resultado = $stmt->fetch();
        return $resultado === false ? null : $resultado;
    }
}
