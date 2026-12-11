<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('party:user {email} {role=staff}', function (string $email, string $role) {
    if (!in_array($role, ['admin', 'staff'])) return $this->error('Role must be admin or staff.');
    User::forceCreate(['name' => $email, 'email' => $email, 'role' => $role, 'password' => bcrypt($this->secret('Password'))]);
    $this->info('Account created.');
});
