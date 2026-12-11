<?php

namespace App\Http\Controllers\School;

use App\Domain\Shared\Models\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->action, fn ($q, $a) => $q->where('action', 'like', "$a%"))
            ->latest('created_at')->paginate(40)->withQueryString();
        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('school.audit', compact('logs', 'actions'));
    }
}
