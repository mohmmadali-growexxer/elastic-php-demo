-- Demo schema for products used by the PHP + Elasticsearch demo

CREATE TABLE IF NOT EXISTS products (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  category VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  in_stock TINYINT(1) NOT NULL DEFAULT 1
);

INSERT INTO products (name, category, price, in_stock) VALUES
  ('Apple iPhone', 'Electronics', 799.00, 1),
  ('Samsung TV', 'Electronics', 1199.00, 1),
  ('Office Chair', 'Furniture', 149.99, 1),
  ('Desk Lamp', 'Furniture', 29.99, 1),
  ('Running Shoes', 'Sports', 89.50, 0)
ON DUPLICATE KEY UPDATE name = VALUES(name);


