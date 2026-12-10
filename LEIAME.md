# PhoneTech Pro em Laravel (11 ou superior, PHP 8.2+, MySQL 8)

1. `composer create-project laravel/laravel phonetech`
2. Copie as pastas deste zip para dentro de `phonetech`, substituindo os arquivos.
3. Crie o banco: `CREATE DATABASE phonetech CHARACTER SET utf8mb4;`
4. No `.env`: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=phonetech`, `DB_USERNAME=...`, `DB_PASSWORD=...`
5. `php artisan migrate --seed`
6. `php artisan serve` e abra http://localhost:8000
