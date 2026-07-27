# Venduxe

Venduxe is a luxury minimalist ecommerce web application built with PHP and MySQL. It features user authentication, a product catalog, cart management, and role-based access control (RBAC) for admins and customers.

## Tech Stack
- **Backend**: PHP 8+ (Vanilla)
- **Database**: MySQL (mysqli with prepared statements)
- **Frontend**: HTML5, Vanilla CSS, Vanilla JavaScript

## Prerequisites
- PHP 8.0+
- MySQL Server (e.g., via XAMPP/MAMP/LAMP)

## Setup Instructions

1. **Clone the repository**:
   ```bash
   git clone https://github.com/ihatephatcat/venduxe.git
   ```

2. **Database Setup**:
   - Create a MySQL database named `luxury_apparel_db`.

3. **Configuration**:
   - Copy `config/db_connect.example.php` to `config/db_connect.php`.
   - Update the database credentials in `config/db_connect.php` to match your local environment.

4. **Run the Application**:
   - Serve the project from your local web server (e.g., `http://localhost/venduxe`).
   - (Optional) Check the `setup/` folder for database seed scripts to populate initial products and an admin account.
