<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:create-super-admin {email} {password} {name=Super Admin}', function (string $email, string $password, string $name) {
    $user = User::updateOrCreate(
        ['email' => $email],
        [
            'shop_id' => null,
            'name' => $name,
            'role' => 'super_admin',
            'password' => $password,
        ]
    );

    $this->info("Super-admin prêt : {$user->email}");
})->purpose('Créer ou mettre à jour le compte super-admin de la plateforme');
