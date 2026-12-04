# 🎓 SOP Alumni Management System

A PHP web application for the EARIST–SOP alumni community, designed to maintain graduate profiles, completed training programs, TESDA certification records, and employment information. Administrators review alumni records and visual summaries, while alumni manage their own program history and career updates.

---

## 🌟 Features

### Administrator dashboard

- View total, employed, and unemployed alumni counts.
- Explore charts for program participation, employment ratios, graduation years, and recorded TESDA certification status.
- Filter analytics by program and graduation year.
- Search the alumni registry by name, username, email, or contact number; filter by program, graduation year, employment status, sector, and local/abroad employment.
- View alumni testimonials and uploaded certificate images or PDFs; delete alumni records and associated database program entries.

### Alumni self-service

- Register an account with a required privacy-consent checkbox and sign in through the shared login page.
- View personal details and upload or remove a profile photo (JPG/PNG, up to 2 MB).
- Update employment status, sector (government, private, or freelancer), and location category (local or abroad).
- Add and remove completed programs with graduation years and TESDA certification labels.
- Attach and preview certificate images or PDFs (up to 5 MB).
- Write and update an SOP impact statement or testimonial.

### Account access

- Separate administrator and alumni dashboard access through PHP sessions.
- Bcrypt password hashing and session ID regeneration on successful login.
- CSRF token checks on login and alumni registration.

---

## 📸 Screenshots

### Dashboard

![Administrator analytics dashboard](docs/screenshots/dashboard.png)


### Sign in

![Shared administrator and alumni login](docs/screenshots/login.png)


---

## 🛠️ Tech Stack

![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-003545?style=flat-square&logo=mariadb&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.2-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat-square&logo=javascript&logoColor=black)

| Area | Technologies |
| --- | --- |
| Frontend | HTML, custom CSS, vanilla JavaScript, Bootstrap 5.3.2 |
| Backend | PHP, MySQLi prepared statements, PHP sessions, custom `EnvLoader` |
| Database | MySQL-compatible SQL; supplied dump generated with MariaDB 10.4.32 |
| Libraries | Chart.js, Bootstrap Icons 1.11.3, Google Fonts (Inter) |
| Local tooling | XAMPP/Apache, PHP CLI, phpMyAdmin for database import |

Frontend libraries and fonts load from external CDNs. Chart.js uses an unpinned CDN URL. There are no Composer or npm dependency manifests and no package-install step.

---

## 📂 Project Structure

```text
SOP-Alumni/
├── docs/
│   ├── analysis-notes.md       # Review findings and limitations
│   └── screenshots/           # Reviewed captures and capture guide
├── img/                       # EARIST and SOP logos
├── uploads/                   # Runtime profile photos and certificates (ignored)
├── .env.example               # Database configuration template
├── EnvLoader.php              # Local environment-file loader
├── db.php                     # MySQLi connection and session initialization
├── index.php                  # Redirect to login
├── login.php / logout.php     # Shared authentication entry and sign-out
├── register.php               # Alumni account registration
├── dashboard.php              # Administrator analytics and registry
├── fetch_alumni.php           # HTML rows for live registry filtering
├── alumni_profile.php         # Alumni profile and program management
├── sop_alumni.sql             # Schema and initial administrator hash
└── styles.css                 # Shared visual styling
```

The local workspace also contains `register_admin.php` (ignored by Git), an untracked `seeder.php`, and seed-image assets. They are not required for a fresh clone or the setup below.

---

## 🚀 Installation & Setup

### 1. Prerequisites

- PHP 8.2 with `mysqli` and `mysqlnd` enabled (the code uses `get_result()`), plus session support.
- MariaDB 10.4 or a compatible MySQL server. PHP 8.2.12 and MariaDB 10.4.32 are recorded in the supplied SQL dump; other versions have not been validated here.
- Git and a web browser. XAMPP provides a convenient local Apache/PHP/MariaDB setup.
- Internet access for the CDN styles, icons, charts, and fonts.

### 2. Clone the repository

For XAMPP on Windows, open PowerShell in `C:\xampp\htdocs`:

```powershell
git clone https://github.com/jmprz/SOP-Alumni.git
cd SOP-Alumni
Copy-Item .env.example .env
```

Skip cloning if you already have the project. No Composer or npm installation is needed.

### 3. Create and import a local database

Start **Apache** and **MySQL** from the XAMPP Control Panel. Open `http://localhost/phpmyadmin`, create a new, empty database named `sop_alumni` with `utf8mb4_general_ci` collation, select it, and import `sop_alumni.sql` using the **Import** tab.

The dump creates `admins`, `alumni`, and `alumni_programs`, including a cascading alumni-to-program foreign key. It includes one administrator password hash and no alumni rows. Import only into a new development database.

### 4. Configure the database connection

Edit `.env` with your local database account. Replace the example values below; do not commit this file.

```dotenv
DB_HOST=127.0.0.1
DB_USER=your_local_database_user
DB_PASS=your_local_database_password
DB_NAME=sop_alumni
```

Use a database user with access to this development database. `db.php` reads these four keys through `EnvLoader.php`; existing nonempty process environment values take precedence. Use plain values without surrounding quotes, because this loader does not actually remove quote characters.

Create an empty `uploads/` directory if absent and grant the PHP/Apache process write access. The application creates its profile and certificate subdirectories as needed. In `php.ini`, allow `upload_max_filesize` of at least `5M` and `post_max_size` greater than `5M` (for example `8M`), then restart Apache.

### 5. Set a local administrator password

The imported hash has no documented plaintext password. Generate your own bcrypt hash with PHP; replace the placeholder with a unique development password:

```powershell
C:\xampp\php\php.exe -r "echo password_hash('REPLACE_WITH_A_UNIQUE_LOCAL_PASSWORD', PASSWORD_BCRYPT), PHP_EOL;"
```

In phpMyAdmin, select **only the new development database** and run the following after replacing the hash placeholder with the generated value:

```sql
UPDATE admins
SET username = 'local-admin', password = 'REPLACE_WITH_GENERATED_BCRYPT_HASH'
WHERE id = 1;
```

This replaces the imported development account; `register_admin.php` is not needed. Keep your chosen password and generated hash private.

### 6. Open the application

With Apache and MySQL running, visit `http://localhost/SOP-Alumni/`. The entry page redirects to `login.php`.

- Sign in with `local-admin` and your chosen password to open the administrator dashboard.
- Select **Register** to create a demonstration alumni account. Registration displays its generated initial password; the current application has no password-change or reset interface.

Alternatively, with the database service running, start PHP from the project root:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
```

Then open `http://127.0.0.1:8000/`. Use this server only for local development.

Review the [known security and data-handling concerns](docs/analysis-notes.md) before exposing the application beyond a private local environment. The bundled seeder is optional, writes records and uploads, and must not be run against an existing institutional database.

---

## 📄 License

This project is open-sourced software licensed under the [MIT License](LICENSE).

---
