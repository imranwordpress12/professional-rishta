<?php

namespace App\Services;

use App\Models\RegistrationSequence;
use Illuminate\Support\Facades\DB;

class RegistrationNumberService
{
    public const SEQUENCE_NAME = 'member_registration';

    /**
     * Allocate the next sequential, never-reused registration number (PR1, PR2, ...).
     * Must run inside a transaction with row-level locking.
     */
    public function allocate(): string
    {
        return DB::transaction(function (): string {
            $sequence = RegistrationSequence::query()
                ->where('name', self::SEQUENCE_NAME)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                RegistrationSequence::query()->insertOrIgnore([
                    'name' => self::SEQUENCE_NAME,
                    'last_number' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $sequence = RegistrationSequence::query()
                    ->where('name', self::SEQUENCE_NAME)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $nextNumber = $sequence->last_number + 1;
            $sequence->update(['last_number' => $nextNumber]);

            return 'PR'.$nextNumber;
        });
    }
}
