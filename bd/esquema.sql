DROP TABLE IF EXISTS avaliacoes;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS ementa;
DROP TABLE IF EXISTS restaurantes;
DROP TABLE IF EXISTS utilizadores;

CREATE TABLE utilizadores (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    tipo TEXT NOT NULL DEFAULT 'cliente',
    restaurante_id INTEGER DEFAULT NULL
);

CREATE TABLE restaurantes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    localizacao TEXT NOT NULL,
    morada TEXT NOT NULL,
    tipo_cozinha TEXT NOT NULL,
    preco_medio REAL NOT NULL,
    horario TEXT NOT NULL,
    descricao TEXT NOT NULL,
    desconto INTEGER DEFAULT 0,
    imagem TEXT NOT NULL,
    ativo INTEGER DEFAULT 0
);

CREATE TABLE ementa (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    restaurante_id INTEGER NOT NULL,
    prato TEXT NOT NULL,
    descricao TEXT,
    preco REAL NOT NULL
);

CREATE TABLE reservas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilizador_id INTEGER NOT NULL,
    restaurante_id INTEGER NOT NULL DEFAULT 4,
    nome_cliente TEXT NOT NULL,
    email_cliente TEXT NOT NULL,
    telefone TEXT NOT NULL,
    data_reserva TEXT NOT NULL,
    hora_reserva TEXT NOT NULL,
    pessoas INTEGER NOT NULL,
    observacoes TEXT,
    estado TEXT NOT NULL DEFAULT 'Pendente'
);

CREATE TABLE avaliacoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    restaurante_id INTEGER NOT NULL DEFAULT 4,
    autor TEXT NOT NULL,
    nota INTEGER NOT NULL,
    comentario TEXT NOT NULL,
    data_texto TEXT NOT NULL
);

INSERT INTO utilizadores (nome, email, password, tipo, restaurante_id) VALUES
('Administrador', 'admin@boabucha.pt', 'admin123', 'admin', NULL),
('Admin Solar do Bacalhau', 'solar@boabucha.pt', 'solar123', 'restaurante', 1),
('Admin Italia', 'italia@boabucha.pt', 'italia123', 'restaurante', 2),
('Admin A Taberna', 'taberna@boabucha.pt', 'taberna123', 'restaurante', 4),
('João Silva', 'cliente@boabucha.pt', '123456', 'cliente', NULL);

INSERT INTO restaurantes (nome, localizacao, morada, tipo_cozinha, preco_medio, horario, descricao, desconto, imagem, ativo) VALUES
('Solar do Bacalhau', 'Coimbra', 'Rua da Sota 10 e 12, Coimbra', 'Tradicional Portuguesa', 22.00, 'Ter–Dom · 12:00–23:00', 'Especialidades de bacalhau e cozinha tradicional portuguesa.', 0, 'uploads/bacalhau.jpg', 0),
('Italia', 'Coimbra', 'Parque Dr Manuel Braga S/N, Coimbra', 'Italiana', 18.00, 'Seg–Sáb · 12h00–15h30 e 19h00–22:00', 'Pizzas em forno de lenha e massas frescas artesanais.', 0, 'uploads/italiano.jpg', 0),
('O Telheiro', 'Figueira da Foz', 'Avenida Marginal, Figueira da Foz', 'Grelhados', 25.00, 'Qua–Dom · 12:00–23:30', 'Carnes maturadas na brasa junto ao mar.', 0, 'uploads/grelhados.jpg', 0),
('A Taberna', 'Coimbra', 'R. Combatentes da Grande Guerra 86, 3030-181 Coimbra', 'Petiscos & Tapas', 15.00, 'Ter–Sáb · 17:00–00:00', 'Espaço acolhedor no coração de Coimbra com petiscos tradicionais portugueses, tábuas para partilhar e vinhos selecionados.', 20, 'uploads/petiscos.jpg', 1);

INSERT INTO ementa (restaurante_id, prato, descricao, preco) VALUES
(4, 'Camarão Salteado com Alho', 'Camarão salteado em azeite, alho laminado e coentros frescos.', 9.50),
(4, 'Patiscos de Bacalhau da Casa', '6 unidades crocantes servidas com molho tártaro.', 6.50),
(4, 'Bruschetta de Ervilhas e Hortelã', 'Pão rústico torrado com pasta de ervilhas frescas e queijo.', 5.50),
(4, 'Tábua Mista A Taberna (2 pax)', 'Seleção de queijos curados, enchidos tradicionais e compota.', 14.00),
(1, 'Bacalhau à Brás', 'Bacalhau desfiado com batata palha fina, ovo e azeitonas pretas.', 16.50),
(1, 'Bacalhau com Broa', 'Lombo de bacalhau no forno com crosta de broa e batata a murro.', 19.50),
(1, 'Pataniscas de Bacalhau', 'Servidas com arroz de feijão malandrinho.', 14.00),
(1, 'Pastel de Bacalhau (2 un)', 'Crocantes por fora e cremosos por dentro.', 4.50),
(2, 'Pizza Margherita', 'Molho de tomate San Marzano, mozzarella fior di latte e manjericão.', 11.50),
(2, 'Pizza Diavola', 'Mozzarella, salame picante italiano e orégãos.', 14.00),
(2, 'Tagliatelle alla Carbonara', 'Massa fresca, guanciale crocante, ovo e queijo pecorino.', 15.00),
(2, 'Tiramisù da Casa', 'Sobremesa tradicional italiana com mascarpone e café expresso.', 6.00);

INSERT INTO avaliacoes (restaurante_id, autor, nota, comentario, data_texto) VALUES
(4, 'Mariana Costa', 5, 'Ambiente muito agradável e os petiscos são ótimos para partilhar com amigos.', 'Ontem'),
(4, 'Pedro Alves', 4, 'Bom atendimento e desconto aplicado sem qualquer problema.', 'Há 3 dias'),
(1, 'Rui Ferreira', 5, 'O melhor bacalhau com broa de Coimbra. Serviço muito simpático.', 'Há 2 dias'),
(1, 'Inês Martins', 4, 'Doses bem servidas e ambiente tradicional acolhedor.', 'Há 1 semana'),
(2, 'Sofia Lopes', 5, 'Massa da pizza fininha e crocante, sabe mesmo a Itália.', 'Ontem'),
(2, 'Tiago Mendes', 4, 'Carbonara autêntica e ótimo tiramisù para acabar a refeição.', 'Há 4 dias');