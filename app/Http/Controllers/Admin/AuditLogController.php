<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\View\View;

/**
 * Audit trail — ADMIN ONLY (§5.5 Journalisation).
 */
class AuditLogController extends Controller
{
    public function index(): View
    {
        return view('admin.audit', [
            'logs' => AuditLog::with('user')->latest()->paginate(30),
        ]);
    }
}
