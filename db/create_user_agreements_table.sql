-- Create user_agreements table to track user acceptance of Terms and Privacy Policy
CREATE TABLE IF NOT EXISTS user_agreements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    agreement_type VARCHAR(50) NOT NULL, -- 'terms_and_privacy', 'marketing', etc.
    accepted_at DATETIME NOT NULL,
    ip_address VARCHAR(45), -- IPv6 can be up to 45 chars
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Add index for faster lookups
CREATE INDEX IF NOT EXISTS idx_user_agreements_user_id ON user_agreements(user_id);
CREATE INDEX IF NOT EXISTS idx_user_agreements_type ON user_agreements(agreement_type);
