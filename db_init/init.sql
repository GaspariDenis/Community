CREATE TABLE `item` (
    `id` INT PRIMARY KEY,                        -- ID ufficiale in-game (es. 1 per The Sad Onion, 105 per The D6)
    `item_name` VARCHAR(100) NOT NULL,           -- Nome dell'oggetto (es. 'Brimstone')
    `tagline` VARCHAR(255),                      -- Citazione / sottotitolo in-game (es. 'Blood laser barrage')
    `item_type` VARCHAR(20) NOT NULL,            -- 'passive', 'active', oppure 'familiar'
    `quality` INT NOT NULL,                  -- Qualità da 0 a 4 (fondamentale in Repentance)
    `item_description` TEXT NOT NULL,            -- Spiegazione completa dell'effetto
    `image_url` VARCHAR(255) NOT NULL,           -- URL dello sprite/icona
    
    -- Attributi specifici per gli ATTIVI (NULL se passivo)
    `max_charges` INT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `character` (
    `id` INT PRIMARY KEY,                                 -- ID ufficiale in-game (es. 0 per Isaac, 21 per Tainted Isaac)
    `character_name` VARCHAR(100) NOT NULL,               -- Nome del personaggio (es. 'Isaac', 'Tainted Isaac')
    `is_tainted` BOOLEAN NOT NULL DEFAULT FALSE,          -- TRUE se Tainted, FALSE se normale
    `character_description` TEXT NOT NULL,                -- Descrizione delle meccaniche speciali
    `image_url` VARCHAR(255) NOT NULL                     -- URL del ritratto/sprite del personaggio
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `run` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,                  -- ID univoco della run
    `seed` VARCHAR(20) DEFAULT NULL,                      -- Seed opzionale
    `character_id` INT NOT NULL,                          -- Chiave esterna verso character (ogni run ha 1 personaggio)
    
    CONSTRAINT `fk_run_character`
        FOREIGN KEY (`character_id`) REFERENCES `character`(`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `run_item` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,                  -- Permette di aggiungere lo stesso item più volte
    `run_id` INT NOT NULL,                                -- Chiave esterna verso run
    `item_id` INT NOT NULL,                               -- Chiave esterna verso item
    `acquired_order` INT DEFAULT NULL,                    -- Opzionale: ordine in cui l'utente ha preso l'oggetto
    
    CONSTRAINT `fk_run_item_run`
        FOREIGN KEY (`run_id`) REFERENCES `run`(`id`)
        ON DELETE CASCADE,                                -- Se elimini la run, elimina automaticamente i suoi item collegati
    CONSTRAINT `fk_run_item_item`
        FOREIGN KEY (`item_id`) REFERENCES `item`(`id`)
        ON DELETE RESTRICT                                -- Impedisce di cancellare un item dal DB se è usato in una run
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `user` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` CHAR(60) NOT NULL,                       -- Hash della password (bcrypt)
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `post` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `titolo` VARCHAR(256) NOT NULL,
    `body` TEXT NOT NULL,
    `run_id` INT UNIQUE DEFAULT NULL,                            -- NULL se il post non ha una run collegata (relazione 0..1)
    `user_id` INT UNSIGNED NOT NULL,                                 -- Chiave esterna verso user (ogni post ha 1 autore)
    PRIMARY KEY (`id`),
    
    CONSTRAINT `fk_post_run`
        FOREIGN KEY (`run_id`) REFERENCES `run`(`id`)
        ON UPDATE CASCADE,
    CONSTRAINT `fk_post_user`
        FOREIGN KEY (`user_id`) REFERENCES `user`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- ID dell utente sarà il nome. nel cookie metto hash(nome + hash(password))