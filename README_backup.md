# Nébula Care – vaccination module (CarnetVaccination -> Vaccination)

1. phpMyAdmin > Import `database.sql` (creates the `vaccin` database with demo data, safe to re-import).
2. Put this folder in `C:\xampp\htdocs\` and open `http://localhost/vaccin2/index.php`
   (or `php -S localhost:8000` inside the folder).
3. Switch space with the Médecin / Patient / Admin buttons at the top.

MVC: `models/` (attributes, constructor, getters/setters) - `controllers/` (logic + validation) - `views/` (interface) - `index.php` (router).
`patient` table = the User of your login project (not one of the 2 main entities).
