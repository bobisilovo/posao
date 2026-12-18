<?php

use App\Support\Transliteration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (DB::table('users')->select(['id', 'first_name', 'last_name', 'address', 'email'])->get() as $user) {
            $updates = [];

            foreach (['first_name', 'last_name', 'address'] as $field) {
                $value = $user->{$field};

                if (is_string($value)) {
                    $canonical = Transliteration::canonical($value);

                    if ($canonical !== $value) {
                        $updates[$field] = $canonical;
                    }
                }
            }

            if (is_string($user->email)) {
                $email = Str::lower(trim($user->email));

                if ($email !== $user->email) {
                    $updates['email'] = $email;
                }
            }

            if ($updates !== []) {
                DB::table('users')->where('id', $user->id)->update($updates);
            }
        }

        foreach (DB::table('institutions')->select(['id', 'name', 'address', 'email'])->get() as $institution) {
            $updates = [];

            foreach (['name', 'address'] as $field) {
                $value = $institution->{$field};

                if (is_string($value)) {
                    $canonical = Transliteration::canonical($value);

                    if ($canonical !== $value) {
                        $updates[$field] = $canonical;
                    }
                }
            }

            if (is_string($institution->email)) {
                $email = Str::lower(trim($institution->email));

                if ($email !== $institution->email) {
                    $updates['email'] = $email;
                }
            }

            if ($updates !== []) {
                DB::table('institutions')->where('id', $institution->id)->update($updates);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * Original mixed-script data cannot be restored after normalization.
     */
    public function down(): void
    {
        //
    }
};
