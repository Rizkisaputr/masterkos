<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
class ActivityLogController extends Controller
{
    public function index(Request $request) { return Inertia::render('Settings/ActivityLogs',['logs'=>ActivityLog::with('user:id,name')->latest()->paginate(20)]); }
    public function destroy(int $id) { ActivityLog::findOrFail($id)->delete(); return back()->with('success','Activity log berhasil dihapus.'); }
}
