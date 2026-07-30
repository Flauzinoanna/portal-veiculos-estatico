USE portal_veiculos;

DELETE FROM Interesse;
DELETE FROM Foto;
DELETE FROM Anuncio;
DELETE FROM Anunciante;

INSERT INTO Anunciante (Id, Nome, CPF, Email, SenhaHash, Telefone) VALUES
  (1, 'Ana Paula Pereira', '455.958.719-11', 'ana.pereira@teste.com', '$2y$12$r/txLFTErbCSTEarf5Bqg.3j4dlVt05rAcNn5B7s4leCKVj33SFKO', '(34) 99111-2233'),
  (2, 'Bruno Costa', '564.086.391-94', 'bruno.costa@teste.com', '$2y$12$r/txLFTErbCSTEarf5Bqg.3j4dlVt05rAcNn5B7s4leCKVj33SFKO', '(31) 98888-4455'),
  (3, 'Carla Mendes', '341.819.605-52', 'carla.mendes@teste.com', '$2y$12$r/txLFTErbCSTEarf5Bqg.3j4dlVt05rAcNn5B7s4leCKVj33SFKO', '(11) 97777-6677');

INSERT INTO Anuncio (Id, Marca, Modelo, Ano, Cor, Quilometragem, Descricao, Valor, Estado, Cidade, IdAnunciante) VALUES
  (1, 'Fiat', 'Uno', 2019, 'Preto', 58000, 'Carro bem conservado, ideal para uso urbano.', 35900.00, 'Minas Gerais', 'Uberlândia', 1),
  (2, 'Volkswagen', 'Gol', 2020, 'Branco', 42000, 'Completo, ótimo consumo e manutenção em dia.', 38900.00, 'Minas Gerais', 'Belo Horizonte', 1),
  (3, 'Chevrolet', 'Onix', 2021, 'Prata', 28000, 'Veículo novo na garagem, com ar-condicionado e direção hidráulica.', 45900.00, 'São Paulo', 'São Paulo', 2),
  (4, 'Toyota', 'Corolla', 2018, 'Azul', 76000, 'Sedan confortável, excelente para rodar no dia a dia.', 68900.00, 'São Paulo', 'Campinas', 2),
  (5, 'Fiat', 'Argo', 2022, 'Vermelho', 18000, 'Único dono, muito bem cuidado e com baixa quilometragem.', 52900.00, 'Minas Gerais', 'Uberaba', 3),
  (6, 'Volkswagen', 'Polo', 2019, 'Cinza', 33000, 'Bom estado geral, muito confortável para viagens curtas e médias.', 47900.00, 'São Paulo', 'Ribeirão Preto', 3);

INSERT INTO Foto (Id, IdAnuncio, NomeArqFoto) VALUES
  (1, 1, 'exemplo1.jpg'),
  (2, 1, 'exemplo2.jpg'),
  (3, 2, 'exemplo3.jpg'),
  (4, 2, 'exemplo4.jpg'),
  (5, 3, 'exemplo5.jpg'),
  (6, 4, 'exemplo6.jpg'),
  (7, 5, 'exemplo7.jpg'),
  (8, 5, 'exemplo8.jpg'),
  (9, 6, 'exemplo9.jpg');

INSERT INTO Interesse (Id, Nome, Telefone, Mensagem, IdAnuncio) VALUES
  (1, 'Maria Silva', '(34) 98877-1122', 'Olá, o Uno ainda está disponível?', 1),
  (2, 'João Almeida', '(19) 97766-5544', 'Estou interessado no Corolla, pode me passar mais detalhes?', 4),
  (3, 'Lucia Fernandes', '(11) 96655-4433', 'Tenho interesse no Onix, é possível agendar uma visita?', 3);
