<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Login now lists people by name. The shared "Cashier" account isn't a
 * person, so it is switched off (it can be switched back on from Staff).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('email', 'cashier@sajianbaginda.com')->update(['is_active' => false]);
    }

    public function down(): void
    {
        DB::table('users')->where('email', 'cashier@sajianbaginda.com')->update(['is_active' => true]);
    }
};
