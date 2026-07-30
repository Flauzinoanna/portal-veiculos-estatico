<?php

namespace Models;

use Config\Conexao;
use PDO;
use PDOException;

require_once __DIR__ . '/../config/Conexao.php';

class AnuncioModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexao::getInstance();
    }

    public function criarAnuncio($dados)
    {
        $sql = 'INSERT INTO Anuncio (Marca, Modelo, Ano, Cor, Quilometragem, Descricao, Valor, DataHora, Estado, Cidade, IdAnunciante) VALUES (:marca, :modelo, :ano, :cor, :quilometragem, :descricao, :valor, NOW(), :estado, :cidade, :idanunciante)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':marca', $dados['marca'], PDO::PARAM_STR);
        $stmt->bindValue(':modelo', $dados['modelo'], PDO::PARAM_STR);
        $stmt->bindValue(':ano', $dados['ano'], PDO::PARAM_INT);
        $stmt->bindValue(':cor', $dados['cor'], PDO::PARAM_STR);
        $stmt->bindValue(':quilometragem', $dados['quilometragem'], PDO::PARAM_INT);
        $stmt->bindValue(':descricao', $dados['descricao'], PDO::PARAM_STR);
        $stmt->bindValue(':valor', $dados['valor']);
        $stmt->bindValue(':estado', $dados['estado'], PDO::PARAM_STR);
        $stmt->bindValue(':cidade', $dados['cidade'], PDO::PARAM_STR);
        $stmt->bindValue(':idanunciante', $dados['idanunciante'], PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->pdo->lastInsertId();
    }

    public function salvarFotos($idAnuncio, $fotos)
    {
        $sql = 'INSERT INTO Foto (IdAnuncio, NomeArqFoto) VALUES (:idanuncio, :nomefoto)';
        $stmt = $this->pdo->prepare($sql);

        foreach ($fotos as $nomeFoto) {
            $stmt->bindValue(':idanuncio', $idAnuncio, PDO::PARAM_INT);
            $stmt->bindValue(':nomefoto', $nomeFoto, PDO::PARAM_STR);
            $stmt->execute();
        }
    }

    public function listarPorUsuario($idUsuario)
    {
        $sql = 'SELECT a.Id, a.Marca, a.Modelo, a.Ano, a.Valor, (SELECT NomeArqFoto FROM Foto f WHERE f.IdAnuncio = a.Id ORDER BY f.Id LIMIT 1) AS NomeArqFoto FROM Anuncio a WHERE a.IdAnunciante = :idusuario ORDER BY a.DataHora DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idusuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function buscarPorId($idAnuncio)
    {
        $sql = 'SELECT a.Id, a.Marca, a.Modelo, a.Ano, a.Cor, a.Quilometragem, a.Descricao, a.Valor, a.Estado, a.Cidade, a.IdAnunciante FROM Anuncio a WHERE a.Id = :id LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $idAnuncio, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado === false ? null : $resultado;
    }

    public function listarMarcas()
    {
        $sql = 'SELECT DISTINCT Marca FROM Anuncio ORDER BY Marca ASC';
        $stmt = $this->pdo->query($sql);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Marca');
    }

    public function listarModelos($marca)
    {
        $sql = 'SELECT DISTINCT Modelo FROM Anuncio WHERE Marca = :marca ORDER BY Modelo ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':marca', $marca, PDO::PARAM_STR);
        $stmt->execute();
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Modelo');
    }

    public function listarCidades($marca, $modelo)
    {
        $sql = 'SELECT DISTINCT Cidade FROM Anuncio WHERE Marca = :marca AND Modelo = :modelo ORDER BY Cidade ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':marca', $marca, PDO::PARAM_STR);
        $stmt->bindValue(':modelo', $modelo, PDO::PARAM_STR);
        $stmt->execute();
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Cidade');
    }

    public function buscarPublico($marca = '', $modelo = '', $cidade = '')
    {
        $sql = 'SELECT a.Id, a.Marca, a.Modelo, a.Ano, a.Quilometragem, a.Estado, a.Cidade, a.Valor, (SELECT NomeArqFoto FROM Foto f WHERE f.IdAnuncio = a.Id ORDER BY f.Id LIMIT 1) AS NomeArqFoto FROM Anuncio a WHERE 1=1';

        $params = [];

        if ($marca !== '') {
            $sql .= ' AND a.Marca = :marca';
            $params[':marca'] = $marca;
        }

        if ($modelo !== '') {
            $sql .= ' AND a.Modelo = :modelo';
            $params[':modelo'] = $modelo;
        }

        if ($cidade !== '') {
            $sql .= ' AND a.Cidade = :cidade';
            $params[':cidade'] = $cidade;
        }

        $sql .= ' ORDER BY a.Id DESC LIMIT 20';
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function buscarPorIdComFotos($idAnuncio)
    {
        $sql = 'SELECT a.Id, a.Marca, a.Modelo, a.Ano, a.Quilometragem, a.Descricao, a.Valor, a.Estado, a.Cidade, a.DataHora, a.IdAnunciante
                FROM Anuncio a
                WHERE a.Id = :id
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $idAnuncio, PDO::PARAM_INT);
        $stmt->execute();

        $anuncio = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($anuncio === false) {
            return null;
        }

        $sql2 = 'SELECT NomeArqFoto FROM Foto WHERE IdAnuncio = :id ORDER BY Id';
        $stmt2 = $this->pdo->prepare($sql2);
        $stmt2->bindValue(':id', $idAnuncio, PDO::PARAM_INT);
        $stmt2->execute();
        $fotos = $stmt2->fetchAll(PDO::FETCH_COLUMN);

        $anuncio['fotos'] = $fotos ?: [];
        return $anuncio;
    }

    public function beginTransaction()
    {
        $this->pdo->beginTransaction();
    }

    public function commit()
    {
        $this->pdo->commit();
    }

    public function rollBack()
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function buscarFotos($idAnuncio)
    {
        $sql = 'SELECT NomeArqFoto FROM Foto WHERE IdAnuncio = :idanuncio';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idanuncio', $idAnuncio, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function excluir($idAnuncio, $idUsuario)
    {
        $sql = 'DELETE FROM Anuncio WHERE Id = :id AND IdAnunciante = :idusuario';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $idAnuncio, PDO::PARAM_INT);
        $stmt->bindValue(':idusuario', $idUsuario, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
