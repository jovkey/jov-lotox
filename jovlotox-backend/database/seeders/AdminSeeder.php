<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Créer le premier compte super-admin.
 * Commande : php artisan db:seed --class=AdminSeeder
 *
 * ⚠️ Changer le mot de passe immédiatement après la première connexion.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::create([
            'name'        => 'Super Admin',
            'email'       => 'admin@jovlotox.com',
            'password'    => Hash::make('JovlotoX@Admin2026!'), // À CHANGER
            'role'        => 'super_admin',
            'permissions' => null, // super_admin a tout
            'is_active'   => true,
        ]);

        $this->command->info('✅ Super Admin créé : admin@jovlotox.com');
        $this->command->warn('⚠️  Changez le mot de passe dès la première connexion !');
    }
}
