<?php

namespace App\Http\Controllers;

use App\Enums\AttachmentType;
use App\Models\Submission;
use App\Models\SubmissionAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    /**
     * Batas ukuran per berkas lampiran pengajuan (KB) = 10 MB.
     */
    public const MAX_FILE_KB = 10240;

    /**
     * Batas total satu kali unggah, mengikuti post_max_size PHP (dikurangi ruang untuk isian formulir lain).
     */
    public static function maxRequestBytes(): int
    {
        $value = trim((string) ini_get('post_max_size'));
        $bytes = (int) $value;
        $bytes *= match (strtoupper(substr($value, -1))) {
            'G' => 1024 ** 3,
            'M' => 1024 ** 2,
            'K' => 1024,
            default => 1,
        };

        return $bytes > 0 ? $bytes - 64 * 1024 : PHP_INT_MAX;
    }

    public function store(Request $request, Submission $submission): RedirectResponse
    {
        $this->ensureCanManage($request, $submission);

        $data = $request->validate([
            'type' => ['required', Rule::enum(AttachmentType::class)],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.self::MAX_FILE_KB],
        ], ['files.required' => 'Pilih minimal satu berkas.', 'files.*.max' => 'Ukuran setiap berkas maksimal 10 MB.'], ['files.*' => 'berkas']);

        foreach ($request->file('files') as $file) {
            $submission->attachments()->create([
                'type' => $data['type'],
                'path' => $file->store('lampiran/'.$submission->id),
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }

        return back()->with('success', 'Lampiran berhasil diunggah.');
    }

    public function show(Request $request, SubmissionAttachment $attachment): StreamedResponse
    {
        abort_unless(Submission::query()->visibleTo($request->user())->whereKey($attachment->submission_id)->exists(), 403);

        return Storage::response($attachment->path, $attachment->original_name);
    }

    public function destroy(Request $request, SubmissionAttachment $attachment): RedirectResponse
    {
        $this->ensureCanManage($request, $attachment->submission);

        Storage::delete($attachment->path);
        $attachment->delete();

        return back()->with('success', 'Lampiran dihapus.');
    }

    private function ensureCanManage(Request $request, Submission $submission): void
    {
        $user = $request->user();
        abort_unless($user->canEditSubmission($submission), 403, 'Lampiran hanya dapat diubah saat pengajuan berstatus Draf atau Perlu Revisi.');
    }
}
