# BioCraft Studio

**Online Bio-data Creation, Customization, and Management System**  
Built for College Web Development Lab (**24CSL54**) using **PHP 8+**, **MySQL (PDO)**, **HTML5**, **CSS3**, **JavaScript (ES6)**, **jQuery**, and **Dompdf**.

---

## Features

- **Authentication & User Isolation**: Secure registration and login with `password_hash()` / `password_verify()`, PHP session guards (`auth_check.php`), CSRF token protection, `last_login` tracking, password change support, and strict `user_id` scoping on all database queries.
- **User Dashboard (`dashboard.php`)**: Displays welcome greeting, last login timestamp, total registered users, active template metadata, a weighted **Bio-data Completeness Meter**, and quick actions.
- **Split-Screen Studio Builder (`builder.php`)**:
  - Tabbed editor: Personal Details, Dynamic Education Rows + **CGPA-to-Percentage Calculator** (VTU `(CGPA - 0.75) * 10`, Standard 10x, CBSE 9.5x, Custom), Skills & Hobbies, Dynamic Projects & Achievements, and Visual Customization.
  - Real-time A4 preview via jQuery with instant `FileReader` photo preview before upload and real-time completeness meter updates.
  - 3 CSS Templates (`Classic Formal`, `Modern Two-Column`, `Minimalist Print`), 4 Font Styles, Font Size Slider (`11px–16px`), Font & Background Color Pickers, 4 Heading Styles, and Text Alignment.
- **Dual Validation & Secure Uploads (`save_biodata.php`)**: Client-side jQuery checks plus server-side PHP validation including `finfo` MIME verification (`jpg`, `jpeg`, `png`, `webp`, `<= 2MB`) and unique filenames (`uniqid() . '_' . user_id`).
- **Print & PDF Export (`preview.php`, `download_pdf.php`)**: Dedicated print view (`@media print` hides UI chrome) and Dompdf A4 PDF download (`BioData_<Name>.pdf`) with Base64-embedded user photos.

---

## Folder Structure

```text
biocraft-studio/
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   └── templates.css
│   └── js/
│       └── builder.js
├── config/
│   └── db.php
├── includes/
│   ├── biodata_renderer.php
│   ├── helpers.php
│   ├── navbar.php
│   └── session.php
├── uploads/
│   ├── .gitkeep
│   ├── .htaccess
│   └── SECURITY_NOTE.txt
├── auth_check.php
├── builder.php
├── change_password.php
├── composer.json
├── dashboard.php
├── database.sql
├── download_pdf.php
├── index.php
├── login.php
├── logout.php
├── preview.php
├── register.php
├── save_biodata.php
└── README.md
```

---

## XAMPP Setup Instructions (Step-by-Step)

1. **Place the Project in XAMPP `htdocs`**
   Copy or clone this project folder into your XAMPP `htdocs` directory as:
   ```text
   C:\xampp\htdocs\biocraft-studio\
   ```

2. **Start Apache & MySQL**
   Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

3. **Import the Database (`database.sql`)**
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **Import** in the top navigation bar.
   - Choose `database.sql` from `C:\xampp\htdocs\biocraft-studio\database.sql` and click **Go**.
   - This creates the `biocraft_studio` database and the `users`, `biodata`, and `biodata_styles` tables.

4. **Verify Database Credentials (`config/db.php`)**
   Default XAMPP credentials are already configured (`127.0.0.1`, user `root`, empty password). Update `config/db.php` only if your MySQL root user has a custom password.

5. **Verify PHP GD Extension (Recommended for Dompdf Images)**
   In `C:\xampp\php\php.ini`, ensure `extension=gd` and `extension=fileinfo` are uncommented (no leading `;`). Restart Apache if you edit `php.ini`.

6. **Install Dompdf for Server-Side PDF Downloads**
   Open a terminal inside `C:\xampp\htdocs\biocraft-studio\` and run:
   ```bash
   composer require dompdf/dompdf
   ```
   *(Or `composer install` using the included `composer.json`.)*

   **Standalone Fallback (without Composer):**
   - Download the packaged `dompdf` release ZIP from the official Dompdf GitHub Releases page.
   - Extract it into `C:\xampp\htdocs\biocraft-studio\dompdf\` so that `dompdf/autoload.inc.php` exists.
   - `download_pdf.php` automatically detects either `vendor/autoload.php` or `dompdf/autoload.inc.php`.

7. **Run the Application**
   Open your browser and visit:
   ```text
   http://localhost/biocraft-studio/
   ```
   Register a new user account, sign in, build your bio-data in the Studio, preview/print, and download your A4 PDF.

---

## GitHub Push Checklist

- [x] `.gitignore` excludes `/vendor/`, `/dompdf/`, `.vercel`, and user-uploaded images in `/uploads/` while keeping `.gitkeep`, `.htaccess`, and `SECURITY_NOTE.txt`.
- [x] `config/db.php` uses environment variables in production and contains no hardcoded passwords.
- [x] `database.sql` exports clean table definitions (`users`, `biodata`, `biodata_styles`, `sessions`) without dummy test accounts.
- Create an empty repository on GitHub (e.g. `biocraft-studio`), then run:
  ```bash
  git remote add origin https://github.com/<your-username>/biocraft-studio.git
  git push -u origin main
  ```

---

## Deploying to Vercel (with Cloud MySQL)

This project includes `vercel.json` (`vercel-php@0.7.4`) and `api/index.php` so it can be deployed directly to Vercel alongside any free cloud MySQL database (such as **Aiven for MySQL**, **TiDB Cloud**, or **Railway**):

1. **Create a Cloud MySQL Database** and import `database.sql` into it.
2. **Import your GitHub repo into Vercel** (or run `vercel login` then `vercel --prod` in this folder).
3. **Add Environment Variables** in Vercel Project Settings -> Environment Variables:
   - `DB_HOST` — your cloud MySQL host
   - `DB_PORT` — your cloud MySQL port (usually `3306` or provider-assigned)
   - `DB_NAME` — `biocraft_studio` (or your cloud DB name)
   - `DB_USER` — your cloud MySQL username
   - `DB_PASS` — your cloud MySQL password
   - `DB_SSL` — `true` (if your cloud MySQL requires TLS/SSL)
4. **Redeploy** on Vercel. Vercel automatically installs `dompdf/dompdf` from `composer.json`, persists sessions in the MySQL `sessions` table, and stores uploaded photos cleanly without needing writable local disk.
