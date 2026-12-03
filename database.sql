-- RowerGo – baza danych dla XAMPP (MySQL / MariaDB)
-- Import: phpMyAdmin -> zakładka "Import" -> wybierz ten plik -> Wykonaj

CREATE DATABASE IF NOT EXISTS rowergo CHARACTER SET utf8mb4 COLLATE utf8mb4_polish_ci;
USE rowergo;

DROP TABLE IF EXISTS order_items, orders, reservations, clothes, bikes, users;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100)  NOT NULL,
  email         VARCHAR(190)  NOT NULL UNIQUE,
  password_hash VARCHAR(255)  NOT NULL,
  phone         VARCHAR(30)   NULL,
  role          ENUM('klient','admin') NOT NULL DEFAULT 'klient',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bikes (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100)  NOT NULL,
  category     VARCHAR(40)   NOT NULL,
  emoji        VARCHAR(8)    NOT NULL DEFAULT '🚲',
  price_day    DECIMAL(8,2)  NOT NULL CHECK (price_day >= 0),
  available    TINYINT(1)    NOT NULL DEFAULT 1,
  description  VARCHAR(255)  NULL,
  sort_order   INT           NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE clothes (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100)  NOT NULL,
  category     VARCHAR(40)   NOT NULL,
  emoji        VARCHAR(8)    NOT NULL DEFAULT '👕',
  price        DECIMAL(8,2)  NOT NULL CHECK (price >= 0),
  sizes        VARCHAR(100)  NOT NULL DEFAULT 'uniwersalny',  -- rozmiary po przecinku
  description  VARCHAR(255)  NULL,
  sort_order   INT           NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE reservations (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  bike_id     INT UNSIGNED NOT NULL,
  date_from   DATE         NOT NULL,
  date_to     DATE         NOT NULL,
  days        SMALLINT UNSIGNED NOT NULL,
  total       DECIMAL(9,2) NOT NULL,
  cust_name   VARCHAR(100) NOT NULL,
  cust_phone  VARCHAR(30)  NOT NULL,
  status      ENUM('aktywna','anulowana','zakonczona') NOT NULL DEFAULT 'aktywna',
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (date_to > date_from),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (bike_id) REFERENCES bikes(id) ON DELETE RESTRICT,
  INDEX idx_bike_dates (bike_id, date_from, date_to)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  total       DECIMAL(9,2) NOT NULL,
  status      ENUM('nowe','oplacone','wyslane','anulowane') NOT NULL DEFAULT 'nowe',
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    INT UNSIGNED NOT NULL,
  clothing_id INT UNSIGNED NOT NULL,
  size        VARCHAR(20)  NOT NULL,
  qty         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  unit_price  DECIMAL(8,2) NOT NULL,
  FOREIGN KEY (order_id)    REFERENCES orders(id)  ON DELETE CASCADE,
  FOREIGN KEY (clothing_id) REFERENCES clothes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Dane startowe: rowery
INSERT INTO bikes (name, category, emoji, price_day, available, description, sort_order) VALUES
('Miejski Classic','Miejski','🚲', 40,1,'7 przerzutek, kosz',1),
('City Comfort','Miejski','🚲', 45,1,'Wygodne siodło, błotniki',2),
('Trail Pro','Górski','🚵', 70,1,'Amortyzator, 21 biegów',3),
('Rock Master','Górski','🚵', 80,0,'Hamulce tarczowe',4),
('Volt E-City','Elektryczny','⚡',120,1,'Zasięg do 80 km',5),
('Volt E-Trek','Elektryczny','⚡',140,1,'Silnik 250 W',6),
('Kid Mini','Dziecięcy','🧒', 25,1,'Koła 20 cali',7),
('Road Sprint','Szosowy','🏁', 75,0,'Lekka rama aluminiowa',8);

-- Dane startowe: odzież
INSERT INTO clothes (name, category, emoji, price, sizes, description, sort_order) VALUES
('Koszulka rowerowa','Koszulki','👕', 89,'S,M,L,XL','Szybkoschnąca, kieszenie z tyłu',1),
('Koszulka z długim rękawem','Koszulki','👕',109,'S,M,L,XL','Lekka, odblaskowe elementy',2),
('Spodenki z wkładką','Spodenki','🩳',119,'S,M,L,XL','Żelowa wkładka, szelki',3),
('Kurtka przeciwdeszczowa','Kurtki','🧥',229,'S,M,L,XL','Wodoodporna i wiatroszczelna',4),
('Rękawiczki żelowe','Akcesoria','🧤', 49,'S,M,L','Żelowe wkładki, antypoślizg',5),
('Kask rowerowy','Akcesoria','⛑️',159,'S/M,L/XL','Regulowany obwód, wentylacja',6),
('Okulary sportowe','Akcesoria','🕶️', 79,'uniwersalny','Filtr UV400',7),
('Skarpety rowerowe','Akcesoria','🧦', 29,'35-38,39-42,43-46','Oddychający splot',8);
