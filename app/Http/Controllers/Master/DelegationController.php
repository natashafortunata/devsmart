<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Delegation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Delegasi persetujuan saat approver cuti atau berhalangan (Surat Edaran 031/PT GHA-DIR/VII/2025).
 */
class DelegationController extends Controller
{
    public function index(): View
    {
        $approvers = User::where('is_active', true)->get()->filter(fn (User $user) => $user->role->isApprover())->sortBy('name')->values();

        return view('master.delegations', [
            'delegations' => Delegation::with(['fromUser', 'toUser'])->latest('starts_on')->paginate(20),
            'approvers' => $approvers,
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
        ], [], ['from_user_id' => 'approver yang berhalangan', 'to_user_id' => 'penerima delegasi', 'starts_on' => 'tanggal mulai', 'ends_on' => 'tanggal selesai']);

        Delegation::create($data + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Delegasi disimpan. Selama periode ini pengajuan diarahkan ke penerima delegasi.');
    }

    public function destroy(Delegation $delegation): RedirectResponse
    {
        $delegation->delete();

        return back()->with('success', 'Delegasi dihapus.');
    }
}
