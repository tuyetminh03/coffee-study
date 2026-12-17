CREATE DATABASE IF NOT EXISTS cafe_travinh
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cafe_travinh;

DROP TABLE IF EXISTS cafe_amenities;
DROP TABLE IF EXISTS amenities;
DROP TABLE IF EXISTS cafes;

CREATE TABLE cafes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  area VARCHAR(100) NOT NULL,
  address VARCHAR(255) NOT NULL,
  hours VARCHAR(50) NOT NULL,
  image VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE amenities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cafe_amenities (
  cafe_id INT NOT NULL,
  amenity_id INT NOT NULL,
  PRIMARY KEY (cafe_id, amenity_id),
  CONSTRAINT fk_ca_cafe FOREIGN KEY (cafe_id) REFERENCES cafes(id) ON DELETE CASCADE,
  CONSTRAINT fk_ca_amenity FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO amenities (id, name) VALUES
  (1, 'Nhiều ổ cắm'),
  (2, 'Wi-Fi mạnh'),
  (3, 'Máy lạnh'),
  (4, 'Học nhóm');

INSERT INTO cafes (id, name, area, address, hours, image) VALUES
  (1, 'Highlands Coffee', 'Phường 6', '414 Điện Biên Phủ, Phường 6, Trà Vinh', '08:00 - 21:30', 'assets/images/highlands.jpg'),
  (2, 'Trung Nguyên Legend', 'Phường 7', '24 Nguyễn Thị Minh Khai, Phường 7, Trà Vinh', '06:30 - 22:30', 'assets/images/trung-nguyen.jpg'),
  (3, '3T Coffee', 'Phường 4', '27 Lê Lợi, Phường 4, Trà Vinh', '06:00 - 22:00', 'assets/images/3t-coffee.jpg'),
  (4, 'SEE - Drinks and Daily', 'Phường 1', '45 Ngô Quốc Trị, Khóm 4, Phường 1, Trà Vinh', '06:00 - 22:00', 'assets/images/see-drinks.jpg'),
  (5, 'An Coffee', 'Phường 9', '301 Mậu Thân, Phường 9, TP. Trà Vinh', '06:00 - 22:00', 'assets/images/an-coffee.jpg'),
  (6, 'Bohe.maison', 'Hòa Thuận', '165 Đa Cần, Hòa Thuận, TP. Trà Vinh', '10:00 - 22:00', 'assets/images/bohe-maison.jpg'),
  (7, 'F Cộng Cafe', 'Phường 9', '587 Sơn Thông, Khóm 9, Trà Vinh', '06:30 - 22:00', 'assets/images/f-cong.jpg'),
  (8, 'Mèo Lười Bakery', 'Phường 6', '248 Điện Biên Phủ, Phường 6, Trà Vinh', '07:00 - 22:00', 'assets/images/meo-luoi.jpg'),
  (9, '84 Kafe', 'Phường 5', '9 Nguyễn Thiện Thành, Phường 5, Trà Vinh', '07:00 - 22:00', 'assets/images/84-kafe.jpg'),
  (10, 'OHANA', 'Phường 1', '28 Nguyễn Thái Học, Phường 1, Trà Vinh', '07:00 - 22:00', 'assets/images/ohana.jpg'),
  (11, 'Tĩnh', 'Hòa Thuận', '44A D5, Khóm 2, Hòa Thuận, Trà Vinh', '07:00 - 22:00', 'assets/images/tinh.jpg'),
  (12, 'Mya Coffee', 'Phường 9', '158 Mậu Thân, Phường 9, Trà Vinh', '06:00 - 22:00', 'assets/images/mya-coffee.jpg'),
  (13, 'N2 Coffee', 'Phường 1', '20A Lê Lợi, Phường 1, Trà Vinh', '06:30 - 23:00', 'assets/images/n2-coffee.jpg'),
  (14, 'Peloma', 'Phường 6', '340 Phan Đình Phùng, Phường 6, Trà Vinh', '06:00 - 22:00', 'assets/images/peloma.jpg'),
  (15, 'Trong Chanh Coffee', 'Hòa Thuận', '68 Trần Văn Giàu D5, Hòa Thuận, Trà Vinh', '08:00 - 03:00', 'assets/images/trong-chanh.jpg'),
  (16, 'Cánh Đồng Nhỏ', 'Hòa Thuận', 'Trần Văn Giàu D5, Hòa Thuận, Trà Vinh', '06:00 - 22:00', 'assets/images/canh-dong-nho.jpg'),
  (17, 'REU''S Coffee', 'Trần Phú / Phố Ẩm Thực', 'Đường Trần Phú / Hẻm 288 Phố Ẩm Thực, Trà Vinh', '08:00 - 02:00', 'assets/images/reus-coffee.jpg'),
  (18, 'Cafe TheSun', 'Hòa Thuận', '421 Kho Dầu, Hòa Thuận, Trà Vinh', '07:00 - 22:00', 'assets/images/thesun.jpg'),
  (19, 'VINCIA Coffee', 'Phường 7', '339 Trần Phú, Phường 7, Trà Vinh', '06:00 - 22:00', 'assets/images/vincia.jpg'),
  (20, 'Yên Vũ Cafe', 'Phường 3', '2 Nguyễn Thị Út, Phường 3, Trà Vinh', '06:00 - 22:00', 'assets/images/yen-vu.jpg');

INSERT INTO cafe_amenities (cafe_id, amenity_id) VALUES
  (1, 1), (1, 2), (1, 3), (1, 4),
  (2, 2), (2, 3),
  (3, 1), (3, 2), (3, 4),
  (4, 2), (4, 3),
  (5, 1), (5, 3),
  (6, 2), (6, 4),
  (7, 1), (7, 2), (7, 4),
  (8, 2), (8, 4),
  (9, 1), (9, 2), (9, 3),
  (10, 1), (10, 3),
  (11, 1), (11, 3),
  (12, 2), (12, 4),
  (13, 2), (13, 4),
  (14, 1), (14, 2), (14, 3),
  (15, 2), (15, 4),
  (16, 4),
  (17, 1), (17, 3),
  (18, 2), (18, 4),
  (19, 1), (19, 2), (19, 3),
  (20, 1), (20, 2), (20, 4);