<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(): View
    {
        return view('master.audit', ['logs' => AuditLog::with('user')->latest('created_at')->latest('id')->paginate(30)]);
    }
}
