# Christmas party attendance and raffle (Laravel 11+)

1. composer create-project laravel/laravel party && cd party
2. composer require barryvdh/laravel-dompdf simplesoftwareio/simple-qrcode
3. Copy these folders into the project, replacing routes/web.php and routes/console.php.
4. Set the MySQL details in .env, then: php artisan migrate
5. php artisan party:user you@company.com admin   (use "staff" for staff and HR)
6. php artisan serve

Employee CSV columns: EmployeeID,Department,Name,Position,Branch. The importer also accepts the supplied misspelling `EmoloyeeID` and older `employee_no,name,branch` files.
The phone camera needs HTTPS (localhost is the only exception). PIN, name search and check-in work without the camera.

Staff and admins configure Gift and Grand raffle number pools independently by quantity. Gift draws run first; the Grand round opens automatically when all Gift numbers are claimed or no Gift-eligible checked-in employees remain. An employee may win once in each raffle, so a Gift winner remains eligible for Grand. Each draw selects an attending employee first; that employee then spins for an available number to complete the round. Raffle slots are number-only.

The raffle page includes a password-confirmed reset for attendance and both sets of raffle results. The reset keeps employees and number pools by default, with optional checkboxes to delete employees and their linked records, the Gift pool, or the Grand pool. The employee page exports attendance, ticket, and separate Gift/Grand win results as an Excel `.xlsx` workbook.

Staff and admins can edit employee records and manage the raffle numbers. Deletion requires the current account password. Normal employee deletion is blocked when tickets, check-ins, or raffle records are linked; double-click the same Delete button to force-delete the employee and those records. A linked raffle number is then available again. Numbers assigned in a draw cannot be deleted. The employee roster shows separate Gift and Grand raffle statuses.

## Build a cPanel deployment folder

Run this from the project root:

```sh
php artisan deploy:cpanel
```

The command creates `storage/app/cpanel-public_html`. Upload the contents of
that folder to the subdomain's `public_html` directory. The Laravel application
is placed in a protected `laravel` subdirectory; the generated root entry point
and `.htaccess` files route requests while denying direct access to application
files.

The package excludes the local `.env`, local database, development dependencies,
and test files. It installs production Composer dependencies and includes
`CPANEL-INSTALL.txt` with setup steps. Review that file before uploading. If the
generated folder already exists, use `php artisan deploy:cpanel --force` to
replace that generated folder. Run the package command again after application
updates so the upload contains the latest migration and dependencies.

Login account of this website:

Account	      Email	          Password
Admin	admin@party.test	Admin@Party2026
Staff	staff@party.test	Staff@Party2026