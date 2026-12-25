<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerPlan;
use App\Models\PlanAdminLog;
use App\Models\PlanReport;
use App\Models\User;
use Illuminate\Http\Request;

class AdminPlanController extends Controller
{
    private function ensureAdmin(Request $request): ?\Illuminate\Http\JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Admin access required.'], 403);
        }
        return null;
    }

    public function index(Request $request)
    {
        if ($deny = $this->ensureAdmin($request)) return $deny;

        $query = CustomerPlan::with(['creator:id,name,email,anonymous_handle,posting_suspended'])
            ->withCount([
                'requests as accepted_count' => fn ($q) => $q->where('status', 'accepted'),
                'requests as pending_count' => fn ($q) => $q->where('status', 'pending'),
                'reports as reports_count',
            ]);

        if ($request->filled('status') && $request->query('status') !== 'all') {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('city')) {
            $city = trim($request->query('city'));
            $query->where('city', 'like', "%{$city}%");
        }
        if ($request->filled('category') && $request->query('category') !== 'all') {
            $query->where('category', $request->query('category'));
        }
        if ($request->filled('search')) {
            $s = trim($request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('venue_name', 'like', "%{$s}%")
                    ->orWhereHas('creator', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"));
            });
        }

        $plans = $query->orderBy('created_at', 'desc')->paginate(25);
        return response()->json($plans);
    }

    public function reports(Request $request)
    {
        if ($deny = $this->ensureAdmin($request)) return $deny;

        $query = PlanReport::with([
            'plan:id,title,category,city,venue_name,status,creator_id',
            'reporter:id,name,email',
            'reportedUser:id,name,email,posting_suspended',
        ]);

        if ($request->filled('status') && $request->query('status') !== 'all') {
            $query->where('status', $request->query('status'));
        }

        $reports = $query->orderBy('created_at', 'desc')->paginate(25);
        return response()->json($reports);
    }

    public function moderatePlan(Request $request, $id)
    {
        if ($deny = $this->ensureAdmin($request)) return $deny;

        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }

        $action = $request->input('action', 'moderate');
        if ($action === 'restore') {
            $plan->status = 'open';
        } else {
            $plan->status = 'moderated';
        }
        $plan->save();

        PlanAdminLog::create([
            'admin_id' => $request->user()->id,
            'action' => $action === 'restore' ? 'restore_plan' : 'moderate_plan',
            'target_type' => 'customer_plan',
            'target_id' => $plan->id,
            'details' => [
                'title' => $plan->title,
                'reason' => $request->input('reason'),
            ],
        ]);

        return response()->json(['message' => "Plan status updated to {$plan->status}.", 'plan' => $plan]);
    }

    public function resolveReport(Request $request, $reportId)
    {
        if ($deny = $this->ensureAdmin($request)) return $deny;

        $report = PlanReport::find($reportId);
        if (!$report) {
            return response()->json(['message' => 'Report not found.'], 404);
        }

        $status = $request->input('status', 'reviewed');
        if (!in_array($status, ['reviewed', 'action_taken', 'dismissed'], true)) {
            return response()->json(['message' => 'Invalid report status.'], 422);
        }

        $report->status = $status;
        $report->reviewed_by = $request->user()->id;
        $report->reviewed_at = now();
        $report->resolution_note = $request->input('note');
        $report->save();

        PlanAdminLog::create([
            'admin_id' => $request->user()->id,
            'action' => 'resolve_report',
            'target_type' => 'plan_report',
            'target_id' => $report->id,
            'details' => [
                'status' => $status,
                'note' => $request->input('note'),
            ],
        ]);

        return response()->json(['message' => 'Report updated.', 'report' => $report]);
    }

    public function suspendPosting(Request $request, $userId)
    {
        if ($deny = $this->ensureAdmin($request)) return $deny;

        $target = User::find($userId);
        if (!$target) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $suspend = $request->boolean('suspend', !$target->posting_suspended);
        $target->posting_suspended = $suspend;
        $target->save();

        PlanAdminLog::create([
            'admin_id' => $request->user()->id,
            'action' => $suspend ? 'suspend_posting' : 'restore_posting',
            'target_type' => 'user',
            'target_id' => $target->id,
            'details' => ['email' => $target->email],
        ]);

        return response()->json([
            'message' => $suspend ? 'Posting privileges suspended.' : 'Posting privileges restored.',
            'posting_suspended' => $target->posting_suspended,
        ]);
    }

    public function logs(Request $request)
    {
        if ($deny = $this->ensureAdmin($request)) return $deny;

        $logs = PlanAdminLog::with('admin:id,name,email')
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json(['data' => $logs]);
    }
}
