-- Skyline Techworks Database Schema
-- Tech Agency Management System

CREATE DATABASE IF NOT EXISTS skyline_techworks;
USE skyline_techworks;

-- Users table for authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'team_member', 'client') NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Team members table (extends users for team-specific data)
CREATE TABLE team_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    position VARCHAR(100),
    department VARCHAR(50),
    hire_date DATE,
    salary DECIMAL(10,2),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Clients table
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(100) NOT NULL,
    contact_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(10),
    country VARCHAR(50) DEFAULT 'USA',
    assigned_team_member_id INT,
    status ENUM('active', 'inactive', 'prospect') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_team_member_id) REFERENCES team_members(id) ON DELETE SET NULL
);

-- Projects table (enhanced)
CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    project_name VARCHAR(200) NOT NULL,
    description TEXT,
    project_type ENUM('web_development', 'graphic_design', 'it_support', 'digital_training') NOT NULL,
    status ENUM('planning', 'in_progress', 'completed', 'on_hold', 'cancelled') DEFAULT 'planning',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    budget DECIMAL(12,2),
    earnings DECIMAL(12,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

-- Invoices table
CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    project_id INT,
    invoice_number VARCHAR(100) UNIQUE NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('paid', 'pending', 'overdue', 'cancelled') DEFAULT 'pending',
    due_date DATE NOT NULL,
    issued_date DATE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    status ENUM('read', 'unread') DEFAULT 'unread',
    type ENUM('project_assigned', 'invoice_created', 'payment_received', 'project_completed', 'general') DEFAULT 'general',
    related_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Activities/Logs table
CREATE TABLE activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Settings table
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin user
INSERT INTO users (username, email, password, role, first_name, last_name, phone) VALUES
('admin', 'admin@skyline-techworks.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Admin', 'User', '+1-555-0001');

-- Insert example team members
INSERT INTO users (username, email, password, role, first_name, last_name, phone) VALUES
('john.smith', 'john.smith@skyline-techworks.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'team_member', 'John', 'Smith', '+1-555-0002'),
('sarah.johnson', 'sarah.johnson@skyline-techworks.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'team_member', 'Sarah', 'Johnson', '+1-555-0003'),
('mike.davis', 'mike.davis@skyline-techworks.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'team_member', 'Mike', 'Davis', '+1-555-0004');

-- Insert team member details
INSERT INTO team_members (user_id, position, department, hire_date, salary) VALUES
(2, 'Senior Developer', 'Development', '2022-01-15', 75000.00),
(3, 'Project Manager', 'Management', '2021-06-01', 85000.00),
(4, 'UI/UX Designer', 'Design', '2022-03-10', 65000.00);

-- Insert example clients
INSERT INTO users (username, email, password, role, first_name, last_name, phone) VALUES
('client1', 'contact@techcorp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', 'Robert', 'Wilson', '+1-555-1001'),
('client2', 'info@innovate-solutions.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', 'Lisa', 'Brown', '+1-555-1002');

INSERT INTO clients (company_name, contact_name, email, phone, address, city, state, zip_code, assigned_team_member_id, status) VALUES
('TechCorp Solutions', 'Robert Wilson', 'contact@techcorp.com', '+1-555-1001', '123 Business Ave', 'New York', 'NY', '10001', 1, 'active'),
('Innovate Solutions Inc', 'Lisa Brown', 'info@innovate-solutions.com', '+1-555-1002', '456 Innovation St', 'San Francisco', 'CA', '94105', 2, 'active'),
('Digital Dynamics', 'Michael Chen', 'michael@digitaldynamics.com', '+1-555-1003', '789 Tech Blvd', 'Austin', 'TX', '73301', 1, 'prospect');

-- Insert example projects
INSERT INTO projects (client_id, project_name, description, project_type, status, start_date, end_date, budget, earnings) VALUES
(1, 'E-commerce Platform', 'Complete e-commerce solution with payment integration', 'web_development', 'in_progress', '2024-01-01', '2024-06-30', 500000.00, 350000.00),
(2, 'Mobile App Development', 'iOS and Android mobile application', 'web_development', 'planning', '2024-02-01', '2024-08-31', 750000.00, 0.00),
(1, 'Website Redesign', 'Modern responsive website redesign', 'web_development', 'completed', '2023-10-01', '2023-12-15', 150000.00, 150000.00),
(2, 'Brand Identity Design', 'Complete brand identity package including logo and guidelines', 'graphic_design', 'in_progress', '2024-01-15', '2024-03-15', 250000.00, 100000.00),
(3, 'IT Infrastructure Setup', 'Complete IT infrastructure setup and configuration', 'it_support', 'completed', '2023-11-01', '2023-12-31', 300000.00, 300000.00),
(1, 'Digital Marketing Training', 'Comprehensive digital marketing training program', 'digital_training', 'planning', '2024-03-01', '2024-05-31', 200000.00, 0.00);

-- Insert example invoices
INSERT INTO invoices (client_id, project_id, invoice_number, amount, status, due_date, issued_date, description) VALUES
(1, 1, 'INV-2024-001', 150000.00, 'paid', '2024-02-15', '2024-01-15', 'Initial payment for E-commerce Platform'),
(1, 1, 'INV-2024-002', 200000.00, 'paid', '2024-04-15', '2024-03-15', 'Milestone payment for E-commerce Platform'),
(2, 2, 'INV-2024-003', 250000.00, 'pending', '2024-03-01', '2024-02-01', 'Project kickoff payment for Mobile App'),
(1, 3, 'INV-2023-015', 150000.00, 'paid', '2023-12-31', '2023-12-15', 'Final payment for Website Redesign'),
(2, 4, 'INV-2024-004', 100000.00, 'pending', '2024-02-15', '2024-01-15', 'Initial payment for Brand Identity Design');

-- Insert example notifications
INSERT INTO notifications (user_id, message, type, related_id) VALUES
(2, 'New Web Development project assigned: E-commerce Platform for TechCorp Solutions (Duration: Jan 1 - Jun 30, 2024)', 'project_assigned', 1),
(3, 'New Graphic Design project assigned: Brand Identity Design for Innovate Solutions Inc (Duration: Jan 15 - Mar 15, 2024)', 'project_assigned', 4),
(2, 'Invoice INV-2024-001 has been created for TechCorp Solutions', 'invoice_created', 1),
(3, 'Payment received for Brand Identity Design project', 'payment_received', 4),
(2, 'E-commerce Platform project has been completed', 'project_completed', 1);

-- Insert example activities
INSERT INTO activities (user_id, action, description, table_name, record_id, ip_address) VALUES
(1, 'CREATE', 'Admin created new client: TechCorp Solutions', 'clients', 1, '192.168.1.1'),
(1, 'CREATE', 'Admin created new team member: John Smith', 'team_members', 1, '192.168.1.1'),
(2, 'UPDATE', 'John Smith updated client information for TechCorp Solutions', 'clients', 1, '192.168.1.2'),
(1, 'ASSIGN', 'Admin assigned TechCorp Solutions to John Smith', 'clients', 1, '192.168.1.1');

-- Earnings table
CREATE TABLE earnings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT,
    client_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'KSH',
    payment_type ENUM('invoice', 'payment', 'refund', 'adjustment') NOT NULL,
    payment_method ENUM('cash', 'check', 'bank_transfer', 'credit_card', 'paypal', 'other') DEFAULT 'bank_transfer',
    payment_date DATE NOT NULL,
    description TEXT,
    invoice_number VARCHAR(100),
    status ENUM('pending', 'received', 'overdue', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

-- Monthly targets table
CREATE TABLE monthly_targets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year INT NOT NULL,
    month INT NOT NULL,
    target_amount DECIMAL(12,2) NOT NULL,
    achieved_amount DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_month (year, month)
);

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('company_name', 'Skyline Techworks', 'Company name'),
('company_tagline', 'Innovating Beyond Limits', 'Company tagline'),
('company_email', 'info@skyline-techworks.com', 'Company contact email'),
('company_phone', '+254-700-SKYLINE', 'Company phone number'),
('company_address', 'Westlands Business Centre, Nairobi, Kenya', 'Company address');

-- Insert sample earnings data
INSERT INTO earnings (project_id, client_id, amount, currency, payment_type, payment_method, payment_date, description, invoice_number, status) VALUES
(1, 1, 150000.00, 'KSH', 'payment', 'bank_transfer', '2024-01-15', 'Initial project payment', 'INV-2024-001', 'received'),
(1, 1, 200000.00, 'KSH', 'payment', 'bank_transfer', '2024-02-15', 'Milestone payment', 'INV-2024-002', 'received'),
(2, 2, 250000.00, 'KSH', 'payment', 'credit_card', '2024-02-01', 'Project kickoff payment', 'INV-2024-003', 'received'),
(3, 1, 150000.00, 'KSH', 'payment', 'bank_transfer', '2023-12-15', 'Website redesign completion', 'INV-2023-015', 'received'),
(1, 1, 150000.00, 'KSH', 'invoice', 'bank_transfer', '2024-03-15', 'Final project payment', 'INV-2024-004', 'pending');

-- Insert monthly targets
INSERT INTO monthly_targets (year, month, target_amount, achieved_amount) VALUES
(2024, 1, 500000.00, 150000.00),
(2024, 2, 600000.00, 450000.00),
(2024, 3, 700000.00, 150000.00),
(2024, 4, 800000.00, 0.00);
