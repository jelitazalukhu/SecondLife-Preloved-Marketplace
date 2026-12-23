SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone='+00:00';
START TRANSACTION;
INSERT INTO categories(id,name) VALUES (1,'Pakaian'),(2,'Sepatu'),(3,'Tas dan Aksesori'),(4,'Elektronik'),(5,'Buku'),(6,'Perlengkapan Kos'),(7,'Lainnya');
INSERT INTO handover_methods(id,code,name) VALUES (1,'cod','COD'),(2,'pickup','Ambil langsung'),(3,'shipping','Pengiriman mandiri');
COMMIT;
