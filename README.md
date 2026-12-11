# Christmas party attendance and raffle (Laravel 11+)

1. composer create-project laravel/laravel party && cd party
2. composer require barryvdh/laravel-dompdf simplesoftwareio/simple-qrcode
3. Copy these folders into the project, replacing routes/web.php and routes/console.php.
4. Set the MySQL details in .env, then: php artisan migrate
5. php artisan party:user you@company.com admin   (use "staff" for staff and HR)
6. php artisan serve

CSV header: employee_no,name,branch
The phone camera needs HTTPS (localhost is the only exception). PIN, name search and check-in work without the camera.

Admins add prizes from the Raffle page. Each draw selects an attending employee first; the employee then spins for an available prize number and reveals its name. Staff see prize names only after they are revealed.


Login account of this website:

Account	      Email	          Password
Admin	admin@party.test	Admin@Party2026
Staff	staff@party.test	Staff@Party2026