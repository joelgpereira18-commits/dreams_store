-- Dreams Store - estrutura da base de dados (exemplo, sem dados reais)
CREATE TABLE administradores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100), email VARCHAR(150) UNIQUE,
  password_hash VARCHAR(255), nivel VARCHAR(20) DEFAULT 'admin',
  data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100), email VARCHAR(150) UNIQUE,
  password_hash VARCHAR(255), telefone VARCHAR(30),
  email_verificado TINYINT(1) DEFAULT 0, bloqueado TINYINT(1) DEFAULT 0,
  data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(100), slug VARCHAR(100)
);
CREATE TABLE subcategorias (
  id INT AUTO_INCREMENT PRIMARY KEY, categoria_id INT, nome VARCHAR(100),
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);
CREATE TABLE produtos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(200), descricao TEXT, preco DECIMAL(10,2),
  estoque INT DEFAULT 0, categoria_id INT, subcategoria_id INT,
  ativo TINYINT(1) DEFAULT 1,
  data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  FOREIGN KEY (subcategoria_id) REFERENCES subcategorias(id)
);
CREATE TABLE produto_imagens (
  id INT AUTO_INCREMENT PRIMARY KEY, produto_id INT,
  caminho VARCHAR(255), principal TINYINT(1) DEFAULT 0,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
);
CREATE TABLE enderecos_cliente (
  id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT,
  endereco VARCHAR(255), cidade VARCHAR(100), codigo_postal VARCHAR(20),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
);
CREATE TABLE carrinho (
  id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT, produto_id INT,
  quantidade INT DEFAULT 1,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
);
CREATE TABLE listadesejos (
  id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT, produto_id INT,
  data_adicionado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
);
CREATE TABLE pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT,
  endereco_entrega_id INT, total DECIMAL(10,2),
  estado VARCHAR(30) DEFAULT 'pendente',
  data_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (endereco_entrega_id) REFERENCES enderecos_cliente(id)
);
CREATE TABLE itens_pedido (
  id INT AUTO_INCREMENT PRIMARY KEY, pedido_id INT, produto_id INT,
  quantidade INT, preco_unitario DECIMAL(10,2),
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id) REFERENCES produtos(id)
);
CREATE TABLE vendas (
  id INT AUTO_INCREMENT PRIMARY KEY, pedido_id INT,
  valor DECIMAL(10,2), data_venda TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
);
