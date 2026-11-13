<?php

namespace App\Http\Controllers\Master;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Delegation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Delegasi saat pejabat cuti atau berhalangan: approver ke approver setara (Surat Edaran 031/PT GHA-DIR/VII/2025),
 * dan Kepala Cabang ke Penaksir, Area Manager, atau Area Operation Manager untuk membuat dan mengajukan pengajuan.
 */
class DelegationController extends Controller
{
    public function index(): View
    {
        $users = User::where('is_active', true)->with('branch')->orderBy('name')->get();

        return view('master.delegations', [
            'delegations' => Delegation::with(['fromUser.branch', 'toUser'])->latest('starts_on')->paginate(20),
            'approvers' => $users->filter(fn (User $user) => $user->isApproverInAnyPosition())->values(),
            'branchHeads' => $users->where('role', Role::KepalaCabang)->values(),
            'standIns' => $users->filter(fn (User $user) => $user->role->canStandInForKepalaCabang())->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_user_id' => ['required', 'exists:users,id'],
            'to_user_id' => ['required', 'exists:users,id', 'different:from_user_id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [], ['from_user_id' => 'pejabat yang berhalangan', 'to_user_id' => 'penerima delegasi', 'starts_on' => 'tanggal mulai', 'ends_on' => 'tanggal selesai']);

        $from = User::with('branch')->findOrFail($data['from_user_id']);
        $to = User::findOrFail($data['to_user_id']);

        if ($from->role === Role::KepalaCabang) {
            if (! $to->role->canStandInForKepalaCabang()) {
                throw ValidationException::withMessages(['to_user_id' => 'Pengganti Kepala Cabang hanya Penaksir, Area Manager, atau Area Operation Manager.']);
            }
            if ($from->branch === null || ! $to->coversBranch($from->branch)) {
                throw ValidationException::withMessages(['to_user_id' => 'Penerima delegasi harus berada di cabang/area yang sama dengan '.($from->branch?->name ?? 'Kepala Cabang').'.']);
            }
        } elseif (! $from->role->isApprover() || ! $to->isApproverInAnyPosition()) {
            throw ValidationException::withMessages(['to_user_id' => 'Delegasi approval hanya antar-approver.']);
        }

        Delegation::create($data + ['created_by' => $request->user()->id]);

        return back()->with('success', $from->role === Role::KepalaCabang
            ? 'Delegasi disimpan. Selama periode ini '.$to->name.' dapat membuat dan mengajukan pengajuan '.$from->branch->name.'.'
            : 'Delegasi disimpan. Selama periode ini pengajuan diarahkan ke penerima delegasi.');
    }

    public function destroy(Delegation $delegation): RedirectResponse
    {
        $delegation->delete();

        return back()->with('success', 'Delegasi dihapus.');
    }
}
