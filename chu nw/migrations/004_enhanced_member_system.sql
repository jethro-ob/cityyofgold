-- Enhanced member management tables
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    birth_date DATE,
    join_date DATE DEFAULT CURRENT_DATE,
    status ENUM('active', 'inactive', 'visitor') DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS member_ministries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    ministry_name VARCHAR(100) NOT NULL,
    role VARCHAR(50) DEFAULT 'member',
    start_date DATE DEFAULT CURRENT_DATE,
    end_date DATE NULL,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    UNIQUE KEY unique_member_ministry (member_id, ministry_name)
);

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT,
    event_type VARCHAR(50) NOT NULL,
    event_date DATE NOT NULL,
    service_type ENUM('sunday_service', 'bible_study', 'prayer_meeting', 'special_event') DEFAULT 'sunday_service',
    notes TEXT,
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS communication_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_type ENUM('all', 'ministry', 'individual') NOT NULL,
    recipient_id INT NULL,
    ministry_name VARCHAR(100) NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('email', 'sms', 'notification') NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_by INT,
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    read_status BOOLEAN DEFAULT FALSE,
    related_type VARCHAR(50),
    related_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES members(id) ON DELETE CASCADE
);

-- Analytics tables
CREATE TABLE IF NOT EXISTS analytics_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,
    event_data JSON,
    user_id INT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES members(id) ON DELETE SET NULL
);

-- Indexes for better performance
CREATE INDEX idx_members_email ON members(email);
CREATE INDEX idx_members_status ON members(status);
CREATE INDEX idx_member_ministries_member ON member_ministries(member_id);
CREATE INDEX idx_attendance_member_date ON attendance(member_id, event_date);
CREATE INDEX idx_communication_log_status ON communication_log(status);
CREATE INDEX idx_notifications_user_read ON notifications(user_id, read_status);

-- Insert sample ministries data
INSERT IGNORE INTO member_ministries (member_id, ministry_name) VALUES 
(1, 'Youth Ministry'),
(1, 'Music Ministry');

-- Sample members (if they don't exist)
INSERT IGNORE INTO members (name, email, phone, status) VALUES
('John Doe', 'john@example.com', '+233123456789', 'active'),
('Jane Smith', 'jane@example.com', '+233987654321', 'active'),
('Pastor Samuel', 'pastor@cgim.org', '+233555000111', 'active');