# Sursawa Khasi

Sursawa Khasi is a web platform dedicated to showcasing Khasi lyrics and songs from Meghalaya. "Ioh ia ki lyrics jingrwai Khasi" - Get the lyrics of Khasi songs. The platform connects music lovers with local artists, providing a space to discover lyrics, read news, and interact with the community.

## Features

- **Lyrics Library**: Extensive collection of Khasi song lyrics, searchable by artist, title, or genre.
- **Artist Profiles**: Detailed profiles for artists featuring bios, social links, and their discography.
- **News & Articles**: Stay updated with the latest news from the local music scene.
- **Community Chat**: Real-time chat rooms for users to discuss music and connect.
- **Artist Chat**: Exclusive chat rooms for artists to interact directly with their fans.
- **User Accounts**: comprehensive user system with registration, login, and profile management.
- **Subscriptions**: Tiered subscription model (Free, Premium, Pro) offering exclusive benefits.
- **Admin Dashboard**: Full-featured administration panel to manage users, artists, lyrics, news, and subscriptions.
- **Responsive Design**: Modern, responsive interface built with Tailwind CSS.

## Tech Stack

- **Frontend**: HTML5, CSS3 (Tailwind CSS), JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL / MariaDB

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web Server (Apache or Nginx)

### Setup Steps

1.  **Clone the Repository**
    ```bash
    git clone https://github.com/yourusername/sursawa-khasi.git
    cd sursawa-khasi
    ```

2.  **Configure Database**
    - Create a new MySQL database.
    - Open `db/config.php` and update the database credentials with your local settings:
      ```php
      $db_host = 'localhost';
      $db_name = 'your_database_name';
      $db_user = 'your_username';
      $db_pass = 'your_password';
      ```

3.  **Initialize Database**
    - You can initialize the database by navigating to the setup script in your browser:
      `http://localhost/sursawa-khasi/db/setup_database.php`
    - Alternatively, you can manually import the SQL files located in the `db/` directory.

4.  **Run the Application**
    - If using a local development server like XAMPP/MAMP/WAMP, place the project folder in your web root (`htdocs` or `www`) and access it via browser.
    - Or use PHP's built-in server:
      ```bash
      php -S localhost:8000
      ```
    - Access the site at `http://localhost:8000`.

## Default Credentials

The database setup script creates a default admin account:

- **Username**: `admin`
- **Email**: `admin@sursawakhasi.com`
- **Password**: `admin123`

## Directory Structure

- `admin/` - Admin panel and management scripts.
- `api/` - Backend API endpoints.
- `assets/` - Static assets (images, fonts).
- `components/` - Reusable PHP UI components (headers, footers).
- `css/` & `js/` - Stylesheets and JavaScript files.
- `db/` - Database configuration and setup scripts.
- `includes/` - Common PHP includes.
- `uploads/` - User and artist uploaded content.
