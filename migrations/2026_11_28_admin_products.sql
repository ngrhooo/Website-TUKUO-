ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'customer';

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  category ENUM('Pakaian','Sepatu') NOT NULL,
  size VARCHAR(40) NOT NULL,
  condition_label VARCHAR(80) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  image VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO products (id,name,category,size,condition_label,description,price,stock,image) VALUES
(1,'Oversized Shirt','Pakaian','M / L','Sangat baik','Kemeja oversized dengan potongan santai yang mudah dipadukan untuk gaya sehari-hari.',85000,1,'aset_foto/OvsSI1.webp'),
(2,'Classic Sneakers','Sepatu','42','Sangat baik','Sneakers bergaya klasik yang cocok untuk melengkapi outfit kasual.',175000,1,'aset_foto/SambaOGPink1.webp'),
(3,'Minimal Jacket','Pakaian','L','Baik','Jaket dengan desain minimalis untuk tampilan kasual dan praktis.',135000,1,'aset_foto/HoodieSI1.webp'),
(4,'Everyday Trainers','Sepatu','40','Sangat baik','Sepatu trainer nyaman untuk aktivitas dan penampilan sehari-hari.',160000,1,'aset_foto/SpzlBlackPink1.webp'),
(5,'Daily Knitwear','Pakaian','M','Baik','Atasan rajut yang memberi tampilan santai dan mudah dipadukan.',95000,1,'aset_foto/CrewneckSI1.webp'),
(6,'Retro Street Shoes','Sepatu','41','Sangat baik','Sepatu bergaya retro untuk sentuhan streetwear pada outfit kamu.',190000,1,'aset_foto/SpzlOrange1.webp');