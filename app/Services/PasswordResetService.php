<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    /**
     * Generate and store a hashed password reset token for the user.
     */
    public function issueToken(User $user): string
    {
        $plainToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($plainToken),
                'created_at' => Carbon::now(),
            ]
        );

        if (app()->environment('production')) {
            Log::info('Password reset token issued.', ['user_id' => $user->id]);
        }

        return $plainToken;
    }

    /**
     * Verify a single-use, unexpired password reset token and update the password atomically.
     *
     * @throws ValidationException
     */
    public function consumeAndResetPassword(string $email, string $plainToken, string $newPassword): User
    {
        $expireMinutes = max(1, (int) config('auth.passwords.users.expire', 60));

        /** @var array{status: string, user: ?User} $result */
        $result = DB::transaction(function () use ($email, $plainToken, $newPassword, $expireMinutes): array {
            $user = User::where('email', $email)->lockForUpdate()->firstOrFail();

            $record = DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->lockForUpdate()
                ->first();

            if (!$record) {
                return ['status' => 'missing', 'user' => null];
            }

            $createdAt = $record->created_at ? Carbon::parse((string) $record->created_at) : null;
            if (!$createdAt || $createdAt->copy()->addMinutes($expireMinutes)->isPast()) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();

                return ['status' => 'expired', 'user' => null];
            }

            if (!Hash::check($plainToken, (string) $record->token)) {
                return ['status' => 'invalid', 'user' => null];
            }

            $user->password = Hash::make($newPassword);
            $user->save();

            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->tokens()->delete();

            AuditLogger::log(
                action: 'RESET_PASSWORD',
                model: $user,
                newValues: ['email' => $user->email],
                customUserId: $user->id,
                customRole: $user->role
            );

            return ['status' => 'ok', 'user' => $user];
        });

        if ($result['status'] !== 'ok' || !$result['user'] instanceof User) {
            $messages = [
                'missing' => 'Token reset password tidak valid atau sudah digunakan.',
                'expired' => 'Token reset password sudah kedaluwarsa. Silakan ajukan permintaan reset baru.',
                'invalid' => 'Token reset password tidak valid.',
            ];

            throw ValidationException::withMessages([
                'token' => [$messages[$result['status']] ?? $messages['invalid']],
            ]);
        }

        return $result['user'];
    }
}
