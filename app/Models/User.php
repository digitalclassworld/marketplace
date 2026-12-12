<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'avatar',
        'phone',
        'profession',
        'city',
        'state',
        'interests',
        'password',
        'encrypted_password',
        'role',
        'is_blocked',
        'email_verified_at',
        'phone_verified_at',
    ];

    /**
     * Get the user's avatar URL.
     */
    public function getAvatarUrlAttribute(): string
    {
        $raw = trim((string) ($this->avatar ?? ''));
        if ($raw === '' && $this->relationLoaded('seller')) {
            $detailLogo = trim((string) ($this->seller?->businessDetail?->logo ?? ''));
            if ($detailLogo !== '' && !str_contains($detailLogo, 'camera_placeholder')) {
                $raw = $detailLogo;
            }
        }

        if ($raw !== '') {
            if (str_starts_with($raw, 'data:image/')) {
                return $raw;
            }
            $avatar = preg_replace('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?\//', '/', $raw);
            if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
                return $avatar;
            }
            return '/' . ltrim($avatar, '/');
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=0066ff&color=fff&size=128&bold=true';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'encrypted_password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
        ];
    }

    protected static bool $credentialColumnsChecked = false;

    /**
     * Ensure admin credential & block columns exist on the users table cleanly (idempotent).
     */
    public static function ensureAdminCredentialColumnsExist(): void
    {
        if (static::$credentialColumnsChecked) {
            return;
        }
        static::$credentialColumnsChecked = true;

        try {
            if (!Schema::hasTable('users')) {
                return;
            }
            $needsEncPwd = !Schema::hasColumn('users', 'encrypted_password');
            $needsBlocked = !Schema::hasColumn('users', 'is_blocked');
            if ($needsEncPwd || $needsBlocked) {
                Schema::table('users', function (Blueprint $table) use ($needsEncPwd, $needsBlocked) {
                    if ($needsEncPwd) {
                        $table->text('encrypted_password')->nullable()->after('password');
                    }
                    if ($needsBlocked) {
                        $table->boolean('is_blocked')->default(false)->after('role');
                    }
                });
            }
        } catch (\Throwable $e) {
            // Silently ignore if schema changes are disallowed in current runtime
        }
    }

    /**
     * Encrypt and store a copy of the password strictly for Super Admin credential viewing.
     */
    public static function encryptPasswordForAdmin(?string $plainPassword): ?string
    {
        static::ensureAdminCredentialColumnsExist();

        if ($plainPassword === null || $plainPassword === '') {
            return null;
        }

        try {
            return Crypt::encryptString($plainPassword);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Decrypt the stored password copy for authorized Super Admin inspection views.
     */
    public function getAdminVisiblePassword(): ?string
    {
        if (empty($this->encrypted_password)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->encrypted_password);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Resolve and persist encrypted_password when a legacy/seeded account uses
     * plaintext or a known platform default hash. Arbitrary one-way bcrypt
     * hashes cannot be reversed mathematically and still return null until
     * auto-captured on login or reset by an administrator.
     */
    public function resolveOrBackfillAdminVisiblePassword(): ?string
    {
        static::ensureAdminCredentialColumnsExist();

        $existing = $this->getAdminVisiblePassword();
        if ($existing !== null && $existing !== '') {
            return $existing;
        }

        $storedHash = (string) ($this->password ?? '');
        if ($storedHash === '') {
            return null;
        }

        $matched = null;
        $isBcryptOrArgon = str_starts_with($storedHash, '$2') || str_starts_with($storedHash, '$argon2');
        $isMd5 = strlen($storedHash) === 32 && ctype_xdigit($storedHash);

        if (!$isBcryptOrArgon && !$isMd5) {
            $matched = $storedHash;
        } else {
            $email = trim((string) ($this->email ?? ''));
            $emailLocal = str_contains($email, '@') ? strstr($email, '@', true) : '';
            $phoneRaw = trim((string) ($this->phone ?? ''));
            $phoneDigits = preg_replace('/\D+/', '', $phoneRaw);

            $candidates = array_values(array_unique(array_filter([
                'Admin@123',
                'Seller@123',
                'Institute@123',
                'Password@123',
                'Customer@123',
                'Digital@123',
                'User@123',
                '123456',
                '12345678',
                'password',
                'password123',
                'digitalclass',
                $phoneRaw,
                $phoneDigits,
                $email,
                $emailLocal,
            ], fn ($v) => is_string($v) && $v !== '')));

            foreach ($candidates as $candidate) {
                if ($isMd5) {
                    if (md5($candidate) === strtolower($storedHash)) {
                        $matched = $candidate;
                        break;
                    }
                } elseif (\Illuminate\Support\Facades\Hash::check($candidate, $storedHash)) {
                    $matched = $candidate;
                    break;
                }
            }
        }

        if ($matched !== null && $matched !== '') {
            try {
                $this->forceFill([
                    'encrypted_password' => static::encryptPasswordForAdmin($matched),
                ])->saveQuietly();
            } catch (\Throwable $e) {
                // Non-fatal persistence failure; still return matched password
            }
            return $matched;
        }

        return null;
    }

    /**
     * Get the seller profile associated with the user.
     */
    public function seller(): HasOne
    {
        return $this->hasOne(Seller::class, 'user_id');
    }

    public function adminNotes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserAdminNote::class, 'user_id');
    }

    /**
     * Role checking helpers
     */
    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->role === 'superadmin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Get a clean, displayable label for customer profession/type.
     */
    public function getProfessionLabelAttribute(): string
    {
        if (empty($this->profession)) {
            return 'Customer';
        }

        $raw = trim($this->profession);

        if (str_starts_with($raw, 'Student')) {
            return 'Student';
        }
        if (str_starts_with($raw, 'Parent')) {
            return 'Parent';
        }
        if (str_starts_with($raw, 'Teacher') || str_starts_with($raw, 'Educator')) {
            return 'Teacher';
        }
        if (str_starts_with($raw, 'Business')) {
            return 'Business Owner';
        }
        if (str_starts_with($raw, 'Working')) {
            return 'Working Professional';
        }
        if (str_starts_with($raw, 'Job')) {
            return 'Job Seeker';
        }
        if (str_starts_with($raw, 'Retailer')) {
            return 'Retailer';
        }
        if (str_starts_with($raw, 'Freelancer')) {
            return 'Freelancer';
        }
        if (str_starts_with($raw, 'Institute')) {
            return 'Institute';
        }

        if (str_contains($raw, '/')) {
            $parts = explode('/', $raw);
            return trim($parts[0]);
        }

        return $raw;
    }

    public function enrollments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CourseEnrollment::class, 'user_id');
    }

    public function progress(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentCourseProgress::class, 'user_id');
    }

    public function lectureNotes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentLectureNote::class, 'user_id');
    }

    public function isEnrolledIn(int $courseId, string $type = 'elearn'): bool
    {
        return $this->enrollments()
            ->where('course_id', $courseId)
            ->where('course_type', $type)
            ->exists();
    }
}
