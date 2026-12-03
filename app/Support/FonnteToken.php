<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class FonnteToken
{
    public static function current(): ?string
    {
        $encrypted = DB::table('pmb_settings')->where('name', 'fonnte_token')->value('value');

        return $encrypted === null ? config('services.fonnte.token') : Crypt::decryptString($encrypted);
    }

    public static function store(string $token): void
    {
        DB::table('pmb_settings')->upsert([
            ['name' => 'fonnte_token', 'value' => Crypt::encryptString($token)],
        ], ['name'], ['value']);
    }
}
