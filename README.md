# Qcheck — Hosting-ready PHP + MySQL prototype

This package is prepared for a PHP + MySQL shared host (for example, a free hosting account).
It is not published yet. You must create your own hosting account and database.

## Before uploading
1. Create a PHP hosting account and a website/subdomain.
2. Create a MySQL database in the hosting control panel.
3. Open the database manager/phpMyAdmin supplied by the host.
4. Select the newly created, empty database and import `database.sql`.
   - The SQL file creates the Qcheck tables and demo sample records.
   - Do not import it into a database containing data you need; it drops/recreates Qcheck tables.
5. Edit `config.php` and replace:
   - `YOUR_MYSQL_HOST`
   - `YOUR_DATABASE_NAME`
   - `YOUR_DATABASE_USERNAME`
   - `YOUR_DATABASE_PASSWORD`
   - `https://YOUR-SITE-DOMAIN` with the exact public website URL (no trailing slash).
6. Upload the project files and the `assets` folder into the website's document root (`htdocs`, `public_html`, or the folder named by your host).
7. Visit `https://YOUR-SITE-DOMAIN/setup.php` once to configure the demo passwords.
8. Immediately delete `setup.php` from the hosting file manager.
9. Open `https://YOUR-SITE-DOMAIN/` and test the public vendor page and QR utility.

## Demo accounts
- Admin: `admin` / `Admin123!`
- Vendor: `vendor` / `Vendor123!`

Change demo passwords before sharing the prototype publicly.

## QR code
The QR utility generates public links using `APP_URL` in `config.php`.
After setting `APP_URL` to the real public website address, open `/qr` and generate/download the QR codes again. Old QR images may still contain the localhost address, so regenerate them.

## Important prototype notes
- Use fake/sample information only. Do not upload real personal, customer, or sensitive records to free prototype hosting.
- Demo records are not official permits or government verification.
- Keep `config.php` private; never post its database password publicly or commit real credentials to a public repository.
- Use HTTPS if your host provides it.
- This is a school prototype, not a production-ready food-safety verification service.
