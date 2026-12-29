<?php

namespace App\Http\Services;

use App\Exceptions\ServiceException;
use App\Http\Helpers\SdmwsPasswordHasherHelper;
use App\Models\RsHistoryPassword;
use App\Models\RsLogLogin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use stdClass;

class AuthService
{
    private const MAX_ATTEMPTS = 3;

    private const ATTEMPT_WINDOW_MINUTES = 15;

    private const DEFAULT_USER_RULE = "1111";

    /**
     * Group assigned to newly registered users.
     */
    private const DEFAULT_GROUP_ID = "perawat";

    private const DEFAULT_SIMRS_VERSION = "1.0.0";

    public function __construct(
        private readonly SdmwsPasswordHasherHelper $passwordHasher,
    ) {}

    public function getDokter(array $params)
    {
        $dokterId = $params["dokterId"];
        $query = DB::table("rs.RS_DOKTER AS A")
            ->where("A.DR_ID", "=", $dokterId)
            ->first();

        return ["data" => $query];
    }

    public function getPoliDokter(array $params = []): array
    {
        $query = DB::table("rs.RS_USER AS A")
            ->join(
                "rs.RS_DOKTER AS B",
                DB::raw("LTRIM(RTRIM(B.DR_ID))"),
                "=",
                DB::raw("LTRIM(RTRIM(A.DR_ID))"),
            )
            ->leftJoin(
                "rs.RS_POLIKLINIK AS C",
                DB::raw("LTRIM(RTRIM(C.POLI_ID))"),
                "=",
                DB::raw("LTRIM(RTRIM(A.DEFAULT_POLI))"),
            )
            ->leftJoin(
                "rs.RS_POLIKLINIK AS D",
                DB::raw("LTRIM(RTRIM(D.POLI_ID))"),
                "=",
                DB::raw("LTRIM(RTRIM(B.POLI_ID))"),
            )
            ->select([
                "A.USER_ID as user_id",
                "A.USER_NAME as user_name",
                "A.DR_ID as dr_id",
                "A.DEFAULT_POLI as default_poli",
                "C.NAME as nama_default_poli",
                "B.POLI_ID as dokter_poli_id",
                "D.NAME as nama_dokter_poli",
                "B.AKTIF as aktif",
            ])
            ->whereRaw("NULLIF(LTRIM(RTRIM(A.DEFAULT_POLI)), '') IS NOT NULL")
            ->whereRaw("NULLIF(LTRIM(RTRIM(B.POLI_ID)), '') IS NOT NULL")
            ->whereRaw(
                "LTRIM(RTRIM(A.DEFAULT_POLI)) <> LTRIM(RTRIM(B.POLI_ID))",
            );

        if (!empty($params["userId"])) {
            $query->where("A.USER_ID", $params["userId"]);
        }

        if (isset($params["aktif"]) && $params["aktif"] !== null) {
            $query->where("B.AKTIF", (int) $params["aktif"]);
        }

        $results = $query
            ->orderBy("A.USER_ID")
            ->get()
            ->map(function (object $row): array {
                $defaultPoli = trim((string) $row->default_poli);
                $dokterPoli = trim((string) $row->dokter_poli_id);

                return [
                    "user_id" => trim((string) $row->user_id),
                    "user_name" => trim((string) $row->user_name),
                    "dr_id" => trim((string) $row->dr_id),
                    "default_poli" => $defaultPoli,
                    "nama_default_poli" =>
                        $row->nama_default_poli !== null
                            ? trim((string) $row->nama_default_poli)
                            : null,
                    "dokter_poli_id" => $dokterPoli,
                    "nama_dokter_poli" =>
                        $row->nama_dokter_poli !== null
                            ? trim((string) $row->nama_dokter_poli)
                            : null,
                    "aktif" => (int) $row->aktif,
                    "polis" => [
                        [
                            "poli_id" => $defaultPoli,
                            "nama_poli" =>
                                $row->nama_default_poli !== null
                                    ? trim((string) $row->nama_default_poli)
                                    : null,
                            "source" => "rs_user.default_poli",
                        ],
                        [
                            "poli_id" => $dokterPoli,
                            "nama_poli" =>
                                $row->nama_dokter_poli !== null
                                    ? trim((string) $row->nama_dokter_poli)
                                    : null,
                            "source" => "rs_dokter.poli_id",
                        ],
                    ],
                ];
            })
            ->values()
            ->all();

        return ["data" => $results];
    }

    public function register(
        array $data,
        ?string $ip = null,
        ?string $userAgent = null,
    ): User {
        $passwordHash = $this->passwordHasher->hash($data["password"]);

        return DB::transaction(function () use (
            $data,
            $ip,
            $passwordHash,
        ): User {
            $user = User::create([
                "user_id" => strtoupper(Str::random(20)),
                "user_name" => $data["username"],
                "group_id" => self::DEFAULT_GROUP_ID,
                "password" => $passwordHash,
                "login_status" => "0",
                "lock_status" => "0",
                "change_password" => "0",
                "password_date" => now(),
                "user_rule" => self::DEFAULT_USER_RULE,
                "md5" => null,
            ]);

            RsLogLogin::create([
                "username" => $user->user_id,
                "jam_login" => now(),
                "versi_simrs" => config(
                    "app.version",
                    self::DEFAULT_SIMRS_VERSION,
                ),
                "ip_address" => $ip,
            ]);

            RsHistoryPassword::create([
                "user_id" => $user->user_id,
                "password" => $passwordHash,
                "modidate" => now(),
            ]);

            $user->load("group");
            $data = $user->attributesToArray();
            $data["id"] = $user->user_id;
            $data["username"] = $user->user_name;
            $data["roles"] = $user->group
                ? [
                    [
                        "id" => $user->group->group_id,
                        "name" => $user->group->group_name,
                        "slug" => $user->group->group_id,
                        "description" => $user->group->group_name,
                        "created_at" => null,
                        "updated_at" => null,
                    ],
                ]
                : [];
            $data["group"] = $user->group;

            return $user;
        });
    }

    public function login(
        array $credentials,
        ?string $ip = null,
        ?string $userAgent = null,
    ): User {
        $user = User::query()
            ->where("user_id", $credentials["user_id"])
            ->first();

        if (
            $user &&
            in_array(
                strtolower((string) $user->lock_status),
                ["1", "true", "locked", "y"],
                true,
            )
        ) {
            throw ServiceException::make(
                message: "Akun Anda terkunci karena terlalu banyak percobaan login.",
                statusCode: 423,
                errors: [
                    "user_id" => [
                        "Akun Anda terkunci karena terlalu banyak percobaan login.",
                    ],
                ],
            );
        }

        $attemptKey =
            "login-attempts:" . mb_strtolower($credentials["user_id"]);

        $stored = (string) $user?->password;
        $isBcrypt = preg_match('/^\$2[aby]\$/', $stored) === 1;
        $isMd5 = preg_match('/^[a-f0-9]{32}$/i', $stored) === 1;
        $isSdmws = $stored !== "" && !$isBcrypt && !$isMd5;

        if (!$user) {
            $passwordMatches = false;
        } elseif ($isBcrypt) {
            $passwordMatches = Hash::check($credentials["password"], $stored);
        } elseif ($isSdmws) {
            $passwordMatches = hash_equals(
                $stored,
                $this->passwordHasher->hash($credentials["password"]),
            );
        } else {
            $digest = md5($credentials["password"]);
            $passwordMatches =
                (filled($user->md5) &&
                    hash_equals(
                        mb_strtoupper($user->md5),
                        mb_strtoupper($digest),
                    )) ||
                (filled($stored) &&
                    hash_equals(mb_strtolower($stored), $digest));
        }

        if (!$passwordMatches) {
            if ($user) {
                $attempts = ((int) Cache::get($attemptKey, 0)) + 1;
                Cache::put(
                    $attemptKey,
                    $attempts,
                    now()->addMinutes(self::ATTEMPT_WINDOW_MINUTES),
                );

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $user->forceFill(["lock_status" => "1"])->save();
                    Cache::forget($attemptKey);

                    throw ServiceException::make(
                        message: "Akun Anda terkunci karena terlalu banyak percobaan login.",
                        statusCode: 423,
                        errors: [
                            "user_id" => [
                                "Akun Anda terkunci karena terlalu banyak percobaan login.",
                            ],
                        ],
                    );
                }
            }

            throw ServiceException::make(
                message: "User ID atau password salah.",
                statusCode: 422,
            );
        }

        Cache::forget($attemptKey);

        $attributes = [
            "login_status" => "1",
            "last_login" => now(),
        ];

        // Upgrade md5 / bcrypt hashes to the SDMWS format
        if (!$isSdmws) {
            try {
                $attributes["password"] = $this->passwordHasher->hash(
                    $credentials["password"],
                );
                $attributes["md5"] = null;
            } catch (ServiceException $exception) {
                Log::warning("Unable to upgrade legacy password hash.", [
                    "user_id" => $user->user_id,
                    "error" => $exception->getMessage(),
                ]);
            }
        }

        $user->forceFill($attributes)->save();

        RsLogLogin::create([
            "username" => $user->user_id,
            "jam_login" => now(),
            "versi_simrs" => config("app.version", self::DEFAULT_SIMRS_VERSION),
            "ip_address" => $ip,
        ]);

        $user->load("group");
        $data = $user->attributesToArray();
        $data["id"] = $user->user_id;
        $data["username"] = $user->user_name;
        $data["roles"] = $user->group
            ? [
                [
                    "id" => $user->group->group_id,
                    "name" => $user->group->group_name,
                    "slug" => $user->group->group_id,
                    "description" => $user->group->group_name,
                    "created_at" => null,
                    "updated_at" => null,
                ],
            ]
            : [];
        $data["group"] = $user->group;

        return $user;
    }

    public function changeOwnPassword(array $data): User
    {
        $user = User::query()->where("user_id", $data["user_id"])->first();

        if (!$user) {
            throw ServiceException::make(
                message: "User ID tidak ditemukan.",
                statusCode: 422,
                errors: ["user_id" => ["User ID tidak ditemukan."]],
            );
        }

        $plain = $data["password"];
        $passwordHash = $this->passwordHasher->hash($plain);

        // Compare with the current password
        $stored = (string) $user->password;
        $isBcrypt = preg_match('/^\$2[aby]\$/', $stored) === 1;
        $isMd5 = preg_match('/^[a-f0-9]{32}$/i', $stored) === 1;
        $isSdmws = $stored !== "" && !$isBcrypt && !$isMd5;

        if ($isSdmws) {
            $usedBefore = hash_equals($stored, $passwordHash);
        } elseif ($isBcrypt) {
            $usedBefore = Hash::check($plain, $stored);
        } else {
            $digest = md5($plain);
            $usedBefore =
                (filled($user->md5) &&
                    hash_equals(
                        mb_strtoupper($user->md5),
                        mb_strtoupper($digest),
                    )) ||
                (filled($stored) &&
                    hash_equals(mb_strtolower($stored), $digest));
        }

        // Compare with previous passwords
        if (!$usedBefore) {
            foreach (
                RsHistoryPassword::query()
                    ->where("user_id", $user->user_id)
                    ->get()
                as $history
            ) {
                $old = (string) $history->password;

                if (preg_match('/^\$2[aby]\$/', $old) === 1) {
                    $usedBefore = Hash::check($plain, $old);
                } elseif (preg_match('/^[a-f0-9]{32}$/i', $old) === 1) {
                    $usedBefore = hash_equals(mb_strtolower($old), md5($plain));
                } else {
                    $usedBefore = hash_equals($old, $passwordHash);
                }

                if ($usedBefore) {
                    break;
                }
            }
        }

        if ($usedBefore) {
            throw ServiceException::make(
                message: "Password baru tidak boleh sama dengan password sebelumnya.",
                statusCode: 422,
                errors: [
                    "password" => [
                        "Password baru tidak boleh sama dengan password sebelumnya.",
                    ],
                ],
            );
        }

        DB::transaction(function () use ($user, $passwordHash): void {
            $user
                ->forceFill([
                    "password" => $passwordHash,
                    "md5" => null,
                    "password_date" => now(),
                    "change_password" => "0",
                    "lock_status" => "0",
                ])
                ->save();

            RsHistoryPassword::create([
                "user_id" => $user->user_id,
                "password" => $passwordHash,
                "modidate" => now(),
            ]);
        });

        Cache::forget("login-attempts:" . mb_strtolower($data["user_id"]));

        return $user;
    }

    public function logout(User $user): void
    {
        $user->forceFill(["login_status" => "0"])->save();

        RsLogLogin::query()
            ->where("username", $user->user_id)
            ->whereNull("jam_logout")
            ->latest("jam_login")
            ->first()
            ?->update(["jam_logout" => now()]);
    }

    public function getCurrentUser(Request $request): stdClass
    {
        $user = $request->user();

        if (!$user) {
            throw ServiceException::make(
                message: "Unauthenticated.",
                statusCode: 401,
            );
        }

        $user->loadMissing(["group", "dokter.poliklinik"]);

        $data = new stdClass();

        $data->id = $user->user_id;
        $data->username = $user->user_name;
        $data->default_poli = $user->default_poli;

        $data->groups = $user->group
            ? [
                [
                    "id" => $user->group->group_id,
                    "name" => $user->group->group_name,
                    "description" => $user->group->group_name,
                    "modiby" => $user->group->modiby,
                    "modidate" => $user->group->modidate,
                ],
            ]
            : [];

        $data->dokter = $user->dokter;
        $data->poliklinik = $user->dokter?->poliklinik;

        return $data;
    }
}
