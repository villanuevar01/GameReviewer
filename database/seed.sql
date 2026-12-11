USE GameReviewer;

-- DEVELOPERS
INSERT INTO Developers (DeveloperName, Country)
SELECT 'Rockstar Games', 'USA'
WHERE NOT EXISTS (
    SELECT 1 FROM Developers WHERE DeveloperName = 'Rockstar Games'
);

INSERT INTO Developers (DeveloperName, Country)
SELECT 'Santa Monica Studio', 'USA'
WHERE NOT EXISTS (
    SELECT 1 FROM Developers WHERE DeveloperName = 'Santa Monica Studio'
);

INSERT INTO Developers (DeveloperName, Country)
SELECT 'Tarsier Studios', 'Sweden'
WHERE NOT EXISTS (
    SELECT 1 FROM Developers WHERE DeveloperName = 'Tarsier Studios'
);

-- CATEGORIES
INSERT IGNORE INTO Categories (CategoryName)
VALUES ('Action-Adventure'), ('Horror');

-- GAMES
INSERT INTO Games
(Title, Description, Price, ReleaseDate, DeveloperID, CategoryID)
SELECT
    'Red Dead Redemption 2',
    'Open-world western action-adventure game',
    59.99,
    '2018-10-26',
    (SELECT DeveloperID FROM Developers WHERE DeveloperName = 'Rockstar Games' LIMIT 1),
    (SELECT CategoryID FROM Categories WHERE CategoryName = 'Action-Adventure')
WHERE NOT EXISTS (
    SELECT 1 FROM Games WHERE Title = 'Red Dead Redemption 2'
);

INSERT INTO Games
(Title, Description, Price, ReleaseDate, DeveloperID, CategoryID)
SELECT
    'God of War',
    'Action-adventure game based on Norse mythology',
    39.99,
    '2018-04-20',
    (SELECT DeveloperID FROM Developers WHERE DeveloperName = 'Santa Monica Studio' LIMIT 1),
    (SELECT CategoryID FROM Categories WHERE CategoryName = 'Action-Adventure')
WHERE NOT EXISTS (
    SELECT 1 FROM Games WHERE Title = 'God of War'
);

INSERT INTO Games
(Title, Description, Price, ReleaseDate, DeveloperID, CategoryID)
SELECT
    'Little Nightmares II',
    'Puzzle-platform horror adventure game',
    29.99,
    '2021-02-11',
    (SELECT DeveloperID FROM Developers WHERE DeveloperName = 'Tarsier Studios' LIMIT 1),
    (SELECT CategoryID FROM Categories WHERE CategoryName = 'Horror')
WHERE NOT EXISTS (
    SELECT 1 FROM Games WHERE Title = 'Little Nightmares II'
);


-- GameReviewer: 97 additional catalog entries (100 games total if the original 3 are present)
-- Compatible with the existing schema: Games, Developers, Categories.
-- Prices are illustrative demo prices, NOT current store prices.
-- ReleaseDate intentionally NULL to avoid supplying unverified exact release dates.
-- Safe to run repeatedly: existing game titles are skipped.
-- IMPORTANT: This does not delete, truncate, or recreate tables.


CREATE TEMPORARY TABLE IF NOT EXISTS SeedCatalog100 (
  Title VARCHAR(100) NOT NULL PRIMARY KEY,
  DeveloperName VARCHAR(100) NOT NULL,
  CategoryName VARCHAR(50) NOT NULL,
  Price DECIMAL(8,2) NOT NULL
);

TRUNCATE TABLE SeedCatalog100;

INSERT INTO SeedCatalog100 (Title, DeveloperName, CategoryName, Price) VALUES
('Minecraft', 'Mojang Studios', 'Sandbox', 29.99),
('Grand Theft Auto V', 'Rockstar North', 'Action-Adventure', 29.99),
('Elden Ring', 'FromSoftware', 'Action RPG', 59.99),
('Fortnite', 'Epic Games', 'Battle Royale', 0.00),
('The Last of Us Part I', 'Naughty Dog', 'Action-Adventure', 59.99),
('The Last of Us Part II', 'Naughty Dog', 'Action-Adventure', 39.99),
('Cyberpunk 2077', 'CD Projekt Red', 'Action RPG', 59.99),
('The Witcher 3: Wild Hunt', 'CD Projekt Red', 'Action RPG', 39.99),
('Hogwarts Legacy', 'Avalanche Software', 'Action RPG', 59.99),
('Baldur''s Gate 3', 'Larian Studios', 'RPG', 59.99),
('Starfield', 'Bethesda Game Studios', 'RPG', 69.99),
('The Elder Scrolls V: Skyrim', 'Bethesda Game Studios', 'RPG', 39.99),
('Fallout 4', 'Bethesda Game Studios', 'RPG', 39.99),
('Fallout: New Vegas', 'Obsidian Entertainment', 'RPG', 19.99),
('Doom Eternal', 'id Software', 'Shooter', 39.99),
('Doom (2016)', 'id Software', 'Shooter', 19.99),
('Halo Infinite', '343 Industries', 'Shooter', 0.00),
('Halo: The Master Chief Collection', '343 Industries', 'Shooter', 39.99),
('Gears 5', 'The Coalition', 'Shooter', 39.99),
('Forza Horizon 5', 'Playground Games', 'Racing', 59.99),
('Forza Motorsport (2023)', 'Turn 10 Studios', 'Racing', 69.99),
('Gran Turismo 7', 'Polyphony Digital', 'Racing', 69.99),
('Mario Kart 8 Deluxe', 'Nintendo EPD', 'Racing', 59.99),
('Super Mario Odyssey', 'Nintendo EPD', 'Platformer', 59.99),
('Super Mario Bros. Wonder', 'Nintendo EPD', 'Platformer', 59.99),
('The Legend of Zelda: Breath of the Wild', 'Nintendo EPD', 'Action-Adventure', 59.99),
('The Legend of Zelda: Tears of the Kingdom', 'Nintendo EPD', 'Action-Adventure', 69.99),
('The Legend of Zelda: Link''s Awakening', 'Grezzo', 'Action-Adventure', 59.99),
('Animal Crossing: New Horizons', 'Nintendo EPD', 'Simulation', 59.99),
('Splatoon 3', 'Nintendo EPD', 'Shooter', 59.99),
('Super Smash Bros. Ultimate', 'Bandai Namco Studios', 'Fighting', 59.99),
('Pokemon Scarlet', 'Game Freak', 'RPG', 59.99),
('Pokemon Legends: Arceus', 'Game Freak', 'RPG', 59.99),
('Metroid Dread', 'MercurySteam', 'Action-Adventure', 59.99),
('Pikmin 4', 'Nintendo EPD', 'Strategy', 59.99),
('Kirby and the Forgotten Land', 'HAL Laboratory', 'Platformer', 59.99),
('Luigi''s Mansion 3', 'Next Level Games', 'Action-Adventure', 59.99),
('Resident Evil 2 (2019)', 'Capcom', 'Horror', 39.99),
('Resident Evil 4 (2023)', 'Capcom', 'Horror', 59.99),
('Resident Evil Village', 'Capcom', 'Horror', 39.99),
('Resident Evil 7: Biohazard', 'Capcom', 'Horror', 19.99),
('Monster Hunter: World', 'Capcom', 'Action RPG', 29.99),
('Monster Hunter Rise', 'Capcom', 'Action RPG', 39.99),
('Street Fighter 6', 'Capcom', 'Fighting', 59.99),
('Devil May Cry 5', 'Capcom', 'Action', 29.99),
('Final Fantasy VII Remake', 'Square Enix', 'RPG', 39.99),
('Final Fantasy XVI', 'Square Enix', 'Action RPG', 49.99),
('Kingdom Hearts III', 'Square Enix', 'Action RPG', 39.99),
('NieR: Automata', 'PlatinumGames', 'Action RPG', 39.99),
('Dragon Quest XI S', 'Square Enix', 'RPG', 39.99),
('Persona 5 Royal', 'P-Studio', 'RPG', 59.99),
('Persona 3 Reload', 'P-Studio', 'RPG', 69.99),
('Like a Dragon: Infinite Wealth', 'Ryu Ga Gotoku Studio', 'RPG', 69.99),
('Yakuza 0', 'Ryu Ga Gotoku Studio', 'Action-Adventure', 19.99),
('Sekiro: Shadows Die Twice', 'FromSoftware', 'Action-Adventure', 59.99),
('Dark Souls III', 'FromSoftware', 'Action RPG', 59.99),
('Armored Core VI: Fires of Rubicon', 'FromSoftware', 'Action', 59.99),
('Bloodborne', 'FromSoftware', 'Action RPG', 19.99),
('Ghost of Tsushima', 'Sucker Punch Productions', 'Action-Adventure', 59.99),
('inFAMOUS Second Son', 'Sucker Punch Productions', 'Action-Adventure', 19.99),
('Marvel''s Spider-Man Remastered', 'Insomniac Games', 'Action-Adventure', 59.99),
('Marvel''s Spider-Man: Miles Morales', 'Insomniac Games', 'Action-Adventure', 49.99),
('Marvel''s Spider-Man 2', 'Insomniac Games', 'Action-Adventure', 69.99),
('Ratchet & Clank: Rift Apart', 'Insomniac Games', 'Platformer', 69.99),
('Horizon Zero Dawn', 'Guerrilla Games', 'Action RPG', 39.99),
('Horizon Forbidden West', 'Guerrilla Games', 'Action RPG', 59.99),
('Death Stranding', 'Kojima Productions', 'Action-Adventure', 39.99),
('Control', 'Remedy Entertainment', 'Action-Adventure', 29.99),
('Alan Wake 2', 'Remedy Entertainment', 'Horror', 59.99),
('Quantum Break', 'Remedy Entertainment', 'Action-Adventure', 39.99),
('Assassin''s Creed Origins', 'Ubisoft Montreal', 'Action RPG', 39.99),
('Assassin''s Creed Odyssey', 'Ubisoft Quebec', 'Action RPG', 59.99),
('Assassin''s Creed Valhalla', 'Ubisoft Montreal', 'Action RPG', 59.99),
('Far Cry 5', 'Ubisoft Montreal', 'Shooter', 59.99),
('Far Cry 6', 'Ubisoft Toronto', 'Shooter', 59.99),
('Watch Dogs 2', 'Ubisoft Montreal', 'Action-Adventure', 49.99),
('Rainbow Six Siege', 'Ubisoft Montreal', 'Shooter', 19.99),
('Prince of Persia: The Lost Crown', 'Ubisoft Montpellier', 'Platformer', 49.99),
('It Takes Two', 'Hazelight Studios', 'Platformer', 39.99),
('A Way Out', 'Hazelight Studios', 'Action-Adventure', 29.99),
('Overcooked! 2', 'Ghost Town Games', 'Simulation', 24.99),
('Stardew Valley', 'ConcernedApe', 'Simulation', 14.99),
('Terraria', 'Re-Logic', 'Sandbox', 9.99),
('Hollow Knight', 'Team Cherry', 'Platformer', 14.99),
('Celeste', 'Maddy Makes Games', 'Platformer', 19.99),
('Hades', 'Supergiant Games', 'Roguelike', 24.99),
('Dead Cells', 'Motion Twin', 'Roguelike', 24.99),
('Slay the Spire', 'Mega Crit', 'Strategy', 24.99),
('Among Us', 'Innersloth', 'Party', 4.99),
('Fall Guys', 'Mediatonic', 'Party', 0.00),
('Rocket League', 'Psyonix', 'Sports', 0.00),
('EA Sports FC 24', 'EA Vancouver', 'Sports', 69.99),
('NBA 2K24', 'Visual Concepts', 'Sports', 69.99),
('Mortal Kombat 1 (2023)', 'NetherRealm Studios', 'Fighting', 69.99),
('Tekken 8', 'Bandai Namco Studios', 'Fighting', 69.99),
('Cuphead', 'Studio MDHR', 'Platformer', 19.99),
('Ori and the Will of the Wisps', 'Moon Studios', 'Platformer', 29.99);

-- Add only missing developers (schema does not require a unique developer name).
INSERT INTO Developers (DeveloperName)
SELECT DISTINCT s.DeveloperName
FROM SeedCatalog100 AS s
WHERE NOT EXISTS (
    SELECT 1 FROM Developers AS d WHERE d.DeveloperName = s.DeveloperName
);

-- CategoryName is unique in the provided schema.
INSERT INTO Categories (CategoryName)
SELECT DISTINCT s.CategoryName
FROM SeedCatalog100 AS s
WHERE NOT EXISTS (
    SELECT 1 FROM Categories AS c WHERE c.CategoryName = s.CategoryName
);

-- The MIN() selection also works if older seed files created duplicate developers.
-- Skip all titles already in Games, preserving their IDs, reviews, and purchases.
INSERT INTO Games (Title, Description, Price, ReleaseDate, DeveloperID, CategoryID)
SELECT s.Title,
       CONCAT(s.CategoryName, ' game developed by ', s.DeveloperName, '.'),
       s.Price,
       NULL,
       (SELECT MIN(d.DeveloperID) FROM Developers AS d WHERE d.DeveloperName = s.DeveloperName),
       (SELECT MIN(c.CategoryID) FROM Categories AS c WHERE c.CategoryName = s.CategoryName)
FROM SeedCatalog100 AS s
WHERE NOT EXISTS (
    SELECT 1 FROM Games AS g WHERE g.Title = s.Title
);


DROP TEMPORARY TABLE IF EXISTS SeedCatalog100;
