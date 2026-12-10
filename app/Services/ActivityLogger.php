<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\ActivityDescription;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pencatat log audit: setiap menu yang dibuka (READ), data yang ditambah/diubah/dihapus beserta nilai lama
 * dan barunya, serta masuk/keluar aplikasi. Satu instance per request.
 */
class ActivityLogger
{
    /**
     * Pengganti nilai kata sandi pada log perubahan kata sandi.
     */
    public const MASK = '*****';

    /**
     * Kolom yang tidak pernah disimpan ke log (kata sandi dan token).
     *
     * @var array<int, string>
     */
    private const HIDDEN_KEYS = ['password', 'password_confirmation', 'current_password', 'new_password', 'remember_token', '_token', '_method'];

    /**
     * Route yang tidak dicatat: hitung ulang deviasi di formulir (tidak menyimpan apa pun), halaman publik,
     * dan heartbeat sesi idle (keluar otomatis dicatat sendiri oleh IdleSession).
     *
     * @var array<int, string>
     */
    private const IGNORED_ROUTES = ['submissions.evaluate', 'verify.show', 'login', 'session.heartbeat', 'session.expired', 'session.device'];

    private ?Request $request = null;

    private ?string $description = null;

    private bool $modelChangesRecorded = false;

    private bool $modelAuditPaused = false;

    /**
     * Dipanggil middleware di awal request: menyiapkan deskripsi aktivitas untuk perubahan data selama request.
     */
    public function begin(Request $request): void
    {
        $this->request = $request;
        $this->description = ActivityDescription::for($request);
        $this->modelChangesRecorded = false;
        // Perubahan percobaan login/token "ingat saya" tidak dicatat sebagai UPDATE Pengguna; cukup baris LOGIN/LOGOUT.
        $this->modelAuditPaused = in_array($request->route()?->getName(), ['login.store', 'logout'], true);
    }

    /**
     * Dipanggil middleware setelah response dibuat.
     */
    public function finish(Request $request, Response $response, ?User $userBefore): void
    {
        $routeName = $request->route()?->getName();

        if (in_array($routeName, self::IGNORED_ROUTES, true) || $response->getStatusCode() >= 400) {
            return;
        }

        if ($routeName === 'login.store') {
            $this->recordLogin($request);

            return;
        }

        if ($routeName === 'logout') {
            if ($userBefore !== null) {
                $this->record(AuditAction::Logout, user: $userBefore);
            }

            return;
        }

        if ($request->user() === null) {
            return;
        }

        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            $this->record(AuditAction::Read);

            return;
        }

        // Simpan yang gagal validasi tidak dicatat; yang berhasil tetapi tidak mengubah model tercatat (mis. unggah lampiran, setujui).
        if ($request->hasSession() && $request->session()->has('errors')) {
            return;
        }

        if (! $this->modelChangesRecorded) {
            $this->record(AuditAction::forHttpMethod($request->method()), new: $this->sanitize($request->except(self::HIDDEN_KEYS) + $request->allFiles()));
        }
    }

    /**
     * Dipanggil trait RecordsAudit pada setiap tambah/ubah/hapus model.
     *
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function recordModelChange(Model $model, AuditAction $action, ?array $old, ?array $new): void
    {
        if ($this->modelAuditPaused) {
            return;
        }

        // Perubahan kata sandi (bukan pembuatan akun) dicatat tersamar (*****) dan hanya dapat dilihat Administrator.
        $passwordChanged = $action === AuditAction::Update && array_key_exists('password', $new ?? []);
        $old = $this->sanitize($old);
        $new = $this->sanitize($new);

        if ($passwordChanged) {
            $old = ['password' => self::MASK] + ($old ?? []);
            $new = ['password' => self::MASK] + ($new ?? []);
        }

        $this->record(
            $action,
            $this->description ?? $this->systemDescription($model, $action),
            $model,
            $old,
            $new,
            adminOnly: $passwordChanged,
        );
        $this->modelChangesRecorded = true;
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(AuditAction $action, ?string $description = null, ?Model $subject = null, ?array $old = null, ?array $new = null, ?User $user = null, ?string $username = null, bool $adminOnly = false): AuditLog
    {
        $user ??= $this->request?->user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'username' => $username ?? $user?->username,
            'description' => $description ?? $this->description,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
            'method' => $this->request?->method(),
            'url' => $this->request ? Str::limit('/'.ltrim($this->request->path(), '/'), 490) : null,
            'ip_address' => $this->request?->ip(),
            'admin_only' => $adminOnly,
        ]);
    }

    private function recordLogin(Request $request): void
    {
        if ($request->user() !== null) {
            $this->record(AuditAction::Login);

            return;
        }

        $username = Str::limit((string) $request->input('username'), 90, '');
        $reason = $request->hasSession() ? $request->session()->get('errors')?->first() : null;

        $this->record(
            AuditAction::Login,
            Str::limit('Gagal masuk'.($reason ? ': '.$reason : ''), 250),
            user: $username !== '' ? User::where('username', $username)->first() : null,
            username: $username !== '' ? $username : null,
        );
    }

    private function systemDescription(Model $model, AuditAction $action): string
    {
        $verb = match ($action) {
            AuditAction::Create => 'Menambah',
            AuditAction::Delete => 'Menghapus',
            default => 'Mengubah',
        };

        return 'Sistem: '.$verb.' data '.(AuditLog::SUBJECT_LABELS[class_basename($model)] ?? class_basename($model));
    }

    /**
     * Membuang kata sandi/token dan meringkas nilai panjang (gambar tanda tangan, berkas) agar log tetap ringan.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private function sanitize(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $clean = [];

        foreach ($values as $key => $value) {
            if (in_array($key, self::HIDDEN_KEYS, true) || in_array($key, ['created_at', 'updated_at'], true)) {
                continue;
            }

            $clean[$key] = match (true) {
                $key === 'signature_data' && filled($value) => '[gambar tanda tangan]',
                $value instanceof UploadedFile => 'berkas: '.$value->getClientOriginalName(),
                $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
                $value instanceof BackedEnum => $value->value,
                is_array($value) => $this->sanitize($value),
                is_string($value) => Str::limit($value, 300),
                is_scalar($value) || $value === null => $value,
                default => Str::limit((string) json_encode($value, JSON_UNESCAPED_UNICODE), 300),
            };
        }

        return $clean;
    }
}
