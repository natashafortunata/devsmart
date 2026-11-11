<?php

namespace App\Http\Controllers;

use App\Enums\AttachmentType;
use App\Enums\Role;
use App\Models\Submission;
use App\Models\SubmissionAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function store(Request $request, Submission $submission): RedirectResponse
    {
        $this->ensureCanManage($request, $submission);

        $data = $request->validate([
            'type' => ['required', Rule::enum(AttachmentType::class)],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ], ['files.required' => 'Pilih minimal satu berkas.'], ['files.*' => 'berkas']);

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
        $allowed = $submission->status->isEditable()
            && (($user->role->isBranchUser() && $user->branch_id === $submission->branch_id)
                || ($user->role === Role::AreaManager && $submission->created_by === $user->id));

        abort_unless($allowed, 403, 'Lampiran hanya dapat diubah saat pengajuan berstatus Draf atau Perlu Revisi.');
    }
}
