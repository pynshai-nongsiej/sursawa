-- Create artists table
CREATE TABLE IF NOT EXISTS artists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    bio TEXT,
    profile_image VARCHAR(255) DEFAULT NULL,
    social_links JSON DEFAULT NULL,
    featured TINYINT(1) DEFAULT 0,
    verified TINYINT(1) DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create artist_chat_rooms table
CREATE TABLE IF NOT EXISTS artist_chat_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    artist_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    premium_only TINYINT(1) DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create artist_chat_messages table
CREATE TABLE IF NOT EXISTS artist_chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    user_id INT,
    artist_id INT,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (room_id) REFERENCES artist_chat_rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create subscription_plans table
CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    duration_days INT NOT NULL,
    features JSON,
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create user_subscriptions table
CREATE TABLE IF NOT EXISTS user_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    payment_id VARCHAR(100),
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    auto_renew TINYINT(1) DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create payment_transactions table
CREATE TABLE IF NOT EXISTS payment_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subscription_id INT,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'INR',
    payment_method VARCHAR(50),
    transaction_id VARCHAR(100),
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES user_subscriptions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample subscription plans
INSERT INTO subscription_plans (name, description, price, duration_days, features, created_at) VALUES
('Basic Premium', 'Access to all premium chat rooms and exclusive content', 99.00, 30, '["Premium chat access", "Ad-free experience", "Exclusive content"]', NOW()),
('Premium Plus', 'Everything in Basic Premium plus direct artist messaging', 199.00, 30, '["Premium chat access", "Ad-free experience", "Exclusive content", "Direct artist messaging", "Priority support"]', NOW()),
('Annual Premium', 'Full year of premium access at a discounted rate', 999.00, 365, '["Premium chat access", "Ad-free experience", "Exclusive content", "Direct artist messaging", "Priority support", "Early access to new releases"]', NOW());

-- Insert sample artists
INSERT INTO artists (name, email, password, bio, featured, verified, created_at) VALUES
('Tipriti Kharbangar', 'tipriti@soulmate.com', '$2y$10$Ej/0zJfF8fGQtRjZVJ3ZPu9tQdwKbH3uLJj5O6qVvs2mWpI0Nq2Vy', 'Lead vocalist of Soulmate, one of the finest blues rock bands from Shillong, Meghalaya.', 1, 1, NOW()),
('Lou Majaw', 'lou@majaw.com', '$2y$10$Ej/0zJfF8fGQtRjZVJ3ZPu9tQdwKbH3uLJj5O6qVvs2mWpI0Nq2Vy', 'Known as the "Bob Dylan of India", Lou Majaw is a legendary figure in the Shillong music scene.', 1, 1, NOW()),
('Khasi Bloodz', 'info@khasibloodz.com', '$2y$10$Ej/0zJfF8fGQtRjZVJ3ZPu9tQdwKbH3uLJj5O6qVvs2mWpI0Nq2Vy', 'Pioneer hip-hop group from Shillong, rapping in Khasi and bringing local stories to the forefront.', 1, 1, NOW()),
('Summersalt', 'contact@summersalt.in', '$2y$10$Ej/0zJfF8fGQtRjZVJ3ZPu9tQdwKbH3uLJj5O6qVvs2mWpI0Nq2Vy', 'A folk-fusion band that blends traditional Khasi music with contemporary sounds.', 0, 1, NOW()),
('Dewdrops', 'dewdrops@music.com', '$2y$10$Ej/0zJfF8fGQtRjZVJ3ZPu9tQdwKbH3uLJj5O6qVvs2mWpI0Nq2Vy', 'A popular Khasi band known for their melodic compositions and heartfelt lyrics.', 0, 1, NOW());

-- Insert sample artist chat rooms
INSERT INTO artist_chat_rooms (artist_id, name, description, premium_only, created_at) VALUES
(1, 'Tipriti Fan Club', 'Chat with Tipriti and other fans about music, performances, and more', 0, NOW()),
(1, 'Tipriti VIP Lounge', 'Exclusive chat room for premium members with direct access to Tipriti', 1, NOW()),
(2, 'Lou Majaw Community', 'Discuss Lou\'s music and legacy with other fans', 0, NOW()),
(2, 'Lou\'s Backstage', 'Premium chat for behind-the-scenes content and direct interaction with Lou', 1, NOW()),
(3, 'Khasi Bloodz Nation', 'Connect with Khasi Bloodz and hip-hop enthusiasts', 0, NOW()),
(3, 'KB Studio Sessions', 'Premium access to studio updates and exclusive content', 1, NOW()),
(4, 'Summersalt Circle', 'Chat about Summersalt\'s music and upcoming events', 0, NOW()),
(5, 'Dewdrops Community', 'Connect with other Dewdrops fans and discuss their music', 0, NOW());
