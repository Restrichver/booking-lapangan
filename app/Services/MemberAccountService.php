<?php

namespace App\Services;

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MemberAccountService
{
    /**
     * Return the member profile associated with a web user.
     *
     * Existing unlinked member records are matched by email first. A new
     * regular member profile is created only when no matching record exists.
     */
    public function ensureFor(User $user, ?string $phone = null): Member
    {
        return DB::transaction(function () use ($user, $phone): Member {
            // Lock the parent user row as well. This serializes simultaneous
            // first-login requests before a member row exists.
            $user = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $member = $user->member()->lockForUpdate()->first();

            if ($member) {
                if ($phone && in_array($member->phone, ['', '-'], true)) {
                    $member->phone = $phone;
                    $member->save();
                }

                return $member;
            }

            $email = Str::lower(trim($user->email));
            $member = Member::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->lockForUpdate()
                ->first();

            if ($member) {
                if ($member->user_id && (int) $member->user_id !== (int) $user->id) {
                    throw ValidationException::withMessages([
                        'email' => 'Data member dengan email ini sudah terhubung ke akun lain. Hubungi administrator.',
                    ]);
                }

                $member->user_id = $user->id;
                if ($phone && in_array($member->phone, ['', '-'], true)) {
                    $member->phone = $phone;
                }
                $member->save();

                return $member;
            }

            return $user->member()->create([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $phone ?: '-',
                'membership_type' => 'regular',
                'is_active' => true,
            ]);
        });
    }
}
