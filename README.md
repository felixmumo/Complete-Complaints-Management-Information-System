# CommunityWatch — Anonymous Complaint Reporting System

A complete PHP + MySQL project: an HTML/PHP form that lets anyone report a
complaint anonymously with their location picked automatically from a map,
and an admin dashboard to review complaints, update status, and **refer**
a complaint to another person/department by entering their email address.

## What's included

```
complaint-system/
├── database/
│   └── schema.sql          <- import this into MySQL / phpMyAdmin
├── includes/
│   ├── config.php          <- EDIT: your DB host/user/password
│   ├── db.php               <- PDO connection helper
│   └── functions.php        <- tracking-code generator, helpers
├── assets/
│   ├── css/style.css
│   └── js/map.js            <- Leaflet map + geolocation logic
├── admin/
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php        <- stats, list of all complaints, activity feed
│   ├── complaint.php        <- single complaint: status update + refer
│   ├── actions.php          <- backend handler for status/refer actions
│   └── change_password.php
├── index.php                 <- public complaint form (map auto-locates user)
├── submit.php                 <- stores the complaint (no identifying data)
├── success.php                <- shows the anonymous tracking code
└── track.php                  <- public: check status by tracking code
```

## 1. How anonymity works

- The form **never asks for a name, email, or phone number**.
- No IP address, browser fingerprint, or session identifier tied to the
  user is stored in the `complaints` table.
- After submitting, the user is given a random **tracking code**
  (e.g. `CMP-7F3K9Q`) which is the *only* way to look up their complaint
  again. Losing it means the complaint can no longer be tied to them by
  anyone — including the admins.
- The map only captures *where the issue is*, not who reported it.

## 2. Requirements

- PHP 8.0+ with the `pdo_mysql` extension enabled
- MySQL 5.7+ / MariaDB 10.3+
- A local server stack such as **XAMPP**, **WAMP**, **MAMP**, or `php -S`
- Internet access in the browser (the map tiles and geolocation lookup use
  the free OpenStreetMap / Leaflet / Nominatim services — no API key needed)

## 3. Setup — step by step

### a) Import the database

1. Open **phpMyAdmin** (usually `http://localhost/phpmyadmin`).
2. Click **Import**, choose `database/schema.sql`, and run it.
   - This creates the `complaint_system` database with three tables:
     `complaints`, `complaint_actions`, and `admins`.
   - It also seeds a default admin login:
     - **Username:** `admin`
     - **Password:** `Admin@123`
   - You can also run it from a terminal:
     ```
     mysql -u root -p < database/schema.sql
     ```

### b) Configure the database connection

Edit `includes/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'complaint_system');
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password
```

### c) Place the project in your server's web root

- **XAMPP:** copy the whole `complaint-system` folder into `htdocs/`
- **WAMP:** copy into `www/`
- Or run PHP's built-in server from inside the project folder for quick testing:
  ```
  php -S localhost:8000
  ```

### d) Open it in your browser

- Public complaint form: `http://localhost/complaint-system/`
- Track a complaint: `http://localhost/complaint-system/track.php`
- Admin login: `http://localhost/complaint-system/admin/login.php`

### e) Log in and change the default password

Log in with `admin` / `Admin@123`, then immediately go to
**Change Password** in the admin nav bar and set your own password.

## 4. Viewing everything directly in phpMyAdmin

Once the schema is imported you can browse the raw data any time:

- `complaint_system.complaints` — every report, its category, description,
  coordinates, address label, and current status.
- `complaint_system.complaint_actions` — the full audit trail: every status
  change and every referral (with the recipient's email), timestamped.
- `complaint_system.admins` — admin login accounts.

## 5. How referrals work

On a complaint's detail page (`admin/complaint.php`), the **"Refer This
Complaint"** section asks the admin to type in the email address of the
person or department the complaint is being referred to. On submit:

1. The complaint's status is automatically set to **Referred**.
2. A row is added to `complaint_actions` recording the referral, the
   recipient's email, any note, and which admin performed it.
3. The system attempts to email the recipient automatically via PHP's
   `mail()` function with the complaint details (tracking code, category,
   description, location, and any note) — **not** any reporter identity,
   since none is stored.

### Note on real email delivery

Most local dev stacks (XAMPP/WAMP/MAMP) don't ship with a configured mail
server, so PHP's built-in `mail()` may not actually deliver anything even
though the referral is correctly recorded in the database. For real email
delivery in production or local testing, swap the `mail()` call in
`admin/actions.php` for [PHPMailer](https://github.com/PHPMailer/PHPMailer)
configured with SMTP credentials (Gmail, SendGrid, Mailtrap, etc.) — the
rest of the referral logic (status update + audit log) will keep working
unchanged.

## 6. How the map / auto-location works

- `assets/js/map.js` uses the browser's `navigator.geolocation` API to
  request the user's current position and drop a pin there automatically
  (with the user's permission — browsers always prompt for this).
- The user can drag the pin or click elsewhere on the map to correct it.
- A reverse-geocoding call to Nominatim (OpenStreetMap) fills in a
  human-readable address label alongside the raw latitude/longitude.
- If the user denies location access or geolocation isn't available, they
  can still click anywhere on the map to set the location manually.

## 7. Security notes

- All database queries use PDO prepared statements (no SQL injection).
- Admin passwords are stored with bcrypt (`password_hash` / `password_verify`).
- All user-supplied output is escaped with `htmlspecialchars()` before
  being rendered.
- Change the default admin password before using this anywhere beyond
  local testing, and consider adding HTTPS + rate limiting on `submit.php`
  if you deploy this publicly.

## 8. Customizing

- Complaint categories: edit the `<option>` list in `index.php`.
- Status values: defined as a MySQL `ENUM` in `database/schema.sql`
  (`pending`, `in_progress`, `referred`, `resolved`, `closed`) and mirrored
  in `includes/functions.php` (`status_label()`, `status_badge_class()`).
- Branding/colors: `assets/css/style.css` (CSS variables at the top).
