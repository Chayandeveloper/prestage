<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use App\Models\ConnectionRequest;
use App\Models\Conversation;
use App\Models\CustomerPlan;
use App\Models\Event;
use App\Models\Message;
use App\Models\Notification;
use App\Models\PlanAttendance;
use App\Models\PlanJoinRequest;
use App\Models\PlanReport;
use App\Models\User;
use App\Models\UserBlock;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public const MAX_ACTIVE_PLANS_PER_USER = 5;
    public const EXPIRE_GRACE_HOURS = 12;

    /**
     * Build a safe, anonymous public user summary (no email, phone, photo, or exact location).
     */
    private function publicUserSummary(?User $user, bool $includeProfileDetails = false): ?array
    {
        if (!$user) {
            return null;
        }

        $displayName = $user->name ?: ($user->anonymous_handle ?: ('Guest_' . strtoupper(substr(md5('sl_' . $user->id), 0, 5))));

        $data = [
            'id' => $user->id,
            '_id' => (string) $user->id,
            'name' => $displayName,
            'username' => $displayName,
            'isVerified' => (bool) $user->is_email_verified,
            'completedMeetupsCount' => (int) ($user->completed_meetups_count ?? 0),
        ];

        if ($includeProfileDetails) {
            $data['ageRange'] = $user->age_range;
            $data['gender'] = $user->gender;
            $data['interests'] = $user->interests ?? [];
        }

        return $data;
    }

    /**
     * Check whether two users have blocked each other in either direction.
     */
    private function isBlocked(int $userA, int $userB): bool
    {
        return UserBlock::where(function ($q) use ($userA, $userB) {
            $q->where('blocker_id', $userA)->where('blocked_id', $userB);
        })->orWhere(function ($q) use ($userA, $userB) {
            $q->where('blocker_id', $userB)->where('blocked_id', $userA);
        })->exists();
    }

    /**
     * Collect all user IDs blocked by or blocking the given user.
     */
    private function getBlockedUserIds(int $userId): array
    {
        $iBlocked = UserBlock::where('blocker_id', $userId)->pluck('blocked_id')->all();
        $blockedMe = UserBlock::where('blocked_id', $userId)->pluck('blocker_id')->all();
        return array_values(array_unique(array_merge($iBlocked, $blockedMe)));
    }

    /**
     * Safely create a notification using the existing notifications table.
     */
    private function notifyUser(int $userId, string $title, string $message, string $link = '/dashboard/audience/plans', string $type = 'general'): void
    {
        try {
            Notification::create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'read' => false,
                'link' => $link,
            ]);
        } catch (\Throwable $e) {
            // Never let notification failure break core atomic plan actions
        }
    }

    /**
     * Lazily expire unresolved past plans (lightweight single update query).
     */
    private function expireOverduePlans(): void
    {
        $cutoff = Carbon::now('UTC')->subHours(self::EXPIRE_GRACE_HOURS);
        $overdueIds = CustomerPlan::whereIn('status', ['open', 'full'])
            ->where('scheduled_at', '<', $cutoff)
            ->pluck('id');

        if ($overdueIds->isNotEmpty()) {
            CustomerPlan::whereIn('id', $overdueIds)->update(['status' => 'expired']);
            PlanJoinRequest::whereIn('plan_id', $overdueIds)
                ->whereIn('status', ['pending', 'waitlisted'])
                ->update(['status' => 'expired']);
        }
    }

    /**
     * Reject personal contact info, residential keywords, image/video data URLs, and inappropriate commercial spam.
     */
    private function validateSafeText(string $text, string $fieldLabel): ?string
    {
        if (preg_match('/data:(image|video)\//i', $text)) {
            return "{$fieldLabel} cannot contain image or video attachments.";
        }
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text)) {
            return "{$fieldLabel} cannot contain email addresses.";
        }
        if (preg_match('/(\+?\d[\d\s\-]{8,}\d)/', $text)) {
            return "{$fieldLabel} cannot contain phone numbers or personal contact info.";
        }
        if (preg_match('/\b(paid\s+companion|escort|sugar\s+daddy|sugar\s+baby|onlyfans|whatsapp\s+me|telegram\s+me|dm\s+for\s+rates)\b/i', $text)) {
            return "{$fieldLabel} contains disallowed commercial or inappropriate content.";
        }
        return null;
    }

    private function validatePublicVenue(string $text): ?string
    {
        if (preg_match('/\b(my\s+home|my\s+house|my\s+flat|my\s+apartment|my\s+room|private\s+residence|flat\s*no|house\s*no|door\s*no|apt\s*#?)\b/i', $text)) {
            return 'Meetup locations must be public places, not private residential addresses.';
        }
        return null;
    }

    /**
     * Format a CustomerPlan for API responses.
     */
    private function formatPlan(CustomerPlan $plan, int $viewerId, ?PlanJoinRequest $viewerRequest = null, bool $includeAcceptedParticipants = false): array
    {
        $acceptedCount = (int) ($plan->accepted_count ?? $plan->acceptedRequests()->count());
        $remainingSlots = max(0, (int) $plan->max_guests - $acceptedCount);
        $isCreator = (int) $plan->creator_id === $viewerId;
        $isAccepted = $viewerRequest && $viewerRequest->status === 'accepted';

        $data = [
            'id' => $plan->id,
            '_id' => (string) $plan->id,
            'title' => $plan->title,
            'description' => $plan->description,
            'category' => $plan->category,
            'city' => $plan->city,
            'venueName' => $plan->venue_name,
            'publicVenueAddress' => $plan->public_venue_address,
            'scheduledAt' => $plan->scheduled_at?->toIso8601String(),
            'timezone' => $plan->timezone ?? 'Asia/Kolkata',
            'meetupType' => $plan->meetup_type,
            'maxGuests' => (int) $plan->max_guests,
            'acceptedCount' => $acceptedCount,
            'remainingSlots' => $remainingSlots,
            'genderPreference' => $plan->gender_preference,
            'estimatedBudgetMin' => $plan->estimated_budget_min,
            'estimatedBudgetMax' => $plan->estimated_budget_max,
            'additionalInstructions' => $plan->additional_instructions,
            'linkedEventId' => $plan->linked_event_id,
            'linkedEvent' => $plan->relationLoaded('linkedEvent') && $plan->linkedEvent ? [
                'id' => $plan->linkedEvent->id,
                'title' => $plan->linkedEvent->title,
                'date' => $plan->linkedEvent->date,
            ] : null,
            'status' => $plan->status,
            'conversationId' => ($isCreator || $isAccepted) ? $plan->conversation_id : null,
            'requiresReconfirmation' => (bool) $plan->requires_reconfirmation,
            'detailsUpdatedAt' => $plan->details_updated_at?->toIso8601String(),
            'cancelledAt' => $plan->cancelled_at?->toIso8601String(),
            'completedAt' => $plan->completed_at?->toIso8601String(),
            'createdAt' => $plan->created_at?->toIso8601String(),
            'creator' => $this->publicUserSummary($plan->creator),
            'isCreator' => $isCreator,
            'myRequest' => $viewerRequest ? [
                'id' => $viewerRequest->id,
                'status' => $viewerRequest->status,
                'introductoryMessage' => $viewerRequest->introductory_message,
                'requestedAt' => $viewerRequest->requested_at?->toIso8601String(),
                'reconfirmedAt' => $viewerRequest->reconfirmed_at?->toIso8601String(),
            ] : null,
            'canOpenChat' => ($isCreator || $isAccepted) && !empty($plan->conversation_id),
        ];

        if ($includeAcceptedParticipants && ($isCreator || $isAccepted)) {
            $accepted = $plan->acceptedRequests()->with('requester:id,name,anonymous_handle,is_email_verified,completed_meetups_count,age_range,gender,interests')->get();
            $data['acceptedParticipants'] = $accepted->map(function ($req) {
                return [
                    'requestId' => $req->id,
                    'acceptedAt' => $req->accepted_at?->toIso8601String(),
                    'reconfirmedAt' => $req->reconfirmed_at?->toIso8601String(),
                    'user' => $this->publicUserSummary($req->requester, true),
                ];
            })->values();
        }

        if ($isCreator) {
            $data['pendingRequestsCount'] = (int) ($plan->pending_requests_count ?? $plan->requests()->where('status', 'pending')->count());
            $data['waitlistedRequestsCount'] = (int) ($plan->waitlisted_requests_count ?? $plan->requests()->where('status', 'waitlisted')->count());
        }

        return $data;
    }

    /**
     * GET /plans — Server-side paginated discovery feed.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $this->expireOverduePlans();

        $blockedIds = $this->getBlockedUserIds($user->id);
        $now = Carbon::now('UTC');

        $query = CustomerPlan::query()
            ->whereIn('status', ['open', 'full'])
            ->where('scheduled_at', '>=', $now)
            ->when(!empty($blockedIds), fn ($q) => $q->whereNotIn('creator_id', $blockedIds))
            ->where(function ($q) use ($user) {
                // Creator always sees their own plan; others only see plans matching their gender preference
                $q->where('creator_id', $user->id)
                    ->orWhere('gender_preference', 'anyone');
                if ($user->gender === 'male') {
                    $q->orWhere('gender_preference', 'men');
                } elseif ($user->gender === 'female') {
                    $q->orWhere('gender_preference', 'women');
                }
            })
            ->with([
                'creator:id,name,anonymous_handle,is_email_verified,completed_meetups_count',
                'linkedEvent:id,title,date',
            ])
            ->withCount([
                'requests as accepted_count' => fn ($q) => $q->where('status', 'accepted'),
                'requests as pending_requests_count' => fn ($q) => $q->where('status', 'pending'),
                'requests as waitlisted_requests_count' => fn ($q) => $q->where('status', 'waitlisted'),
            ]);

        // City filter
        $city = trim((string) $request->query('city', ''));
        if ($city !== '' && strtolower($city) !== 'all' && strtolower($city) !== 'all cities') {
            $query->where('city', 'like', "%{$city}%");
        }

        // Category filter
        $category = trim((string) $request->query('category', ''));
        if ($category !== '' && strtolower($category) !== 'all') {
            $query->where('category', $category);
        }

        // Meetup type filter
        $meetupType = trim((string) $request->query('meetup_type', ''));
        if (in_array($meetupType, ['one_to_one', 'group'], true)) {
            $query->where('meetup_type', $meetupType);
        }

        // Budget range filter
        if ($request->filled('budget_max')) {
            $budgetMax = (int) $request->query('budget_max');
            $query->where(function ($q) use ($budgetMax) {
                $q->whereNull('estimated_budget_min')
                    ->orWhere('estimated_budget_min', '<=', $budgetMax);
            });
        }
        if ($request->filled('budget_min')) {
            $budgetMin = (int) $request->query('budget_min');
            $query->where(function ($q) use ($budgetMin) {
                $q->whereNull('estimated_budget_max')
                    ->orWhere('estimated_budget_max', '>=', $budgetMin);
            });
        }

        // Date filter
        $dateFilter = strtolower(trim((string) $request->query('date_filter', 'upcoming')));
        $localNow = Carbon::now('Asia/Kolkata');
        if ($dateFilter === 'today') {
            $query->whereBetween('scheduled_at', [
                $localNow->copy()->startOfDay()->utc(),
                $localNow->copy()->endOfDay()->utc(),
            ]);
        } elseif ($dateFilter === 'tomorrow') {
            $query->whereBetween('scheduled_at', [
                $localNow->copy()->addDay()->startOfDay()->utc(),
                $localNow->copy()->addDay()->endOfDay()->utc(),
            ]);
        } elseif ($dateFilter === 'weekend') {
            $saturday = $localNow->copy()->next(Carbon::SATURDAY);
            if ($localNow->isSaturday()) {
                $saturday = $localNow->copy();
            } elseif ($localNow->isSunday()) {
                $saturday = $localNow->copy()->subDay();
            }
            $sundayEnd = $saturday->copy()->addDay()->endOfDay();
            $query->whereBetween('scheduled_at', [
                $saturday->copy()->startOfDay()->utc(),
                $sundayEnd->utc(),
            ]);
        }

        // Available slots only
        if ($request->boolean('available_only')) {
            $query->where('status', 'open');
        }

        // Search
        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('venue_name', 'like', "%{$search}%");
            });
        }

        // Prioritize open plans with slots, soonest first
        $query->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END ASC")
            ->orderBy('scheduled_at', 'asc');

        $perPage = min(max((int) $request->query('per_page', 12), 1), 30);
        $paginator = $query->paginate($perPage);

        $planIds = $paginator->getCollection()->pluck('id')->all();
        $myRequests = empty($planIds)
            ? collect()
            : PlanJoinRequest::whereIn('plan_id', $planIds)
                ->where('requester_id', $user->id)
                ->get()
                ->keyBy('plan_id');

        $items = $paginator->getCollection()->map(function ($plan) use ($user, $myRequests) {
            $isCreator = (int) $plan->creator_id === (int) $user->id;
            $formatted = $this->formatPlan($plan, $user->id, $myRequests->get($plan->id), $isCreator);
            if ($isCreator) {
                $pending = $plan->requests()
                    ->whereIn('status', ['pending', 'waitlisted'])
                    ->with('requester:id,name,anonymous_handle,is_email_verified,completed_meetups_count')
                    ->orderBy('requested_at', 'asc')
                    ->limit(5)
                    ->get();
                $formatted['pendingRequests'] = $pending->map(fn ($r) => [
                    'id' => $r->id,
                    'status' => $r->status,
                    'user' => $this->publicUserSummary($r->requester),
                ])->values();
            }
            return $formatted;
        })->values();

        return response()->json([
            'data' => $items,
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'categories' => CustomerPlan::CATEGORIES,
        ]);
    }

    /**
     * POST /plans — Create a new activity plan.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'customer' && $user->role !== 'admin') {
            return response()->json(['message' => 'Only customer accounts can create outing plans.'], 403);
        }
        if (!$user->is_email_verified && $user->role !== 'admin') {
            return response()->json(['message' => 'Please verify your account before creating a plan.'], 403);
        }
        if ($user->posting_suspended) {
            return response()->json(['message' => 'Your plan posting privileges are currently suspended.'], 403);
        }

        // Rate limit: 10 plans per hour
        $rateKey = 'plan_create:' . $user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            return response()->json(['message' => 'Too many plans created recently. Please try again later.'], 429);
        }

        $validated = $request->validate([
            'title' => 'required|string|min:4|max:140',
            'category' => ['required', 'string', Rule::in(CustomerPlan::CATEGORIES)],
            'description' => 'required|string|min:10|max:1500',
            'city' => 'required|string|min:2|max:80',
            'venueName' => 'required|string|min:2|max:140',
            'publicVenueAddress' => 'required|string|min:4|max:255',
            'scheduledAt' => 'required|date',
            'timezone' => 'nullable|string|max:64',
            'meetupType' => ['required', Rule::in(['one_to_one', 'group'])],
            'maxGuests' => 'required|integer|min:1|max:10',
            'genderPreference' => ['nullable', Rule::in(['anyone', 'men', 'women'])],
            'estimatedBudgetMin' => 'nullable|integer|min:0|max:100000',
            'estimatedBudgetMax' => 'nullable|integer|min:0|max:100000',
            'additionalInstructions' => 'nullable|string|max:800',
            'linkedEventId' => 'nullable|integer|exists:events,id',
        ]);

        // Safety checks
        foreach (['title' => 'Title', 'description' => 'Description', 'additionalInstructions' => 'Additional instructions', 'venueName' => 'Venue name', 'publicVenueAddress' => 'Venue address'] as $field => $label) {
            if (!empty($validated[$field])) {
                if ($err = $this->validateSafeText($validated[$field], $label)) {
                    return response()->json(['message' => $err], 422);
                }
            }
        }
        if ($err = $this->validatePublicVenue($validated['venueName'] . ' ' . $validated['publicVenueAddress'])) {
            return response()->json(['message' => $err], 422);
        }

        $scheduledAt = Carbon::parse($validated['scheduledAt'])->utc();
        if ($scheduledAt->isPast()) {
            return response()->json(['message' => 'Meeting date and time must be in the future.'], 422);
        }

        $meetupType = $validated['meetupType'];
        $maxGuests = $meetupType === 'one_to_one' ? 1 : min(10, max(1, (int) $validated['maxGuests']));

        if (isset($validated['estimatedBudgetMin'], $validated['estimatedBudgetMax'])
            && $validated['estimatedBudgetMax'] < $validated['estimatedBudgetMin']) {
            return response()->json(['message' => 'Maximum budget cannot be lower than minimum budget.'], 422);
        }

        $activeCount = CustomerPlan::where('creator_id', $user->id)
            ->whereIn('status', ['open', 'full'])
            ->count();

        if ($activeCount >= self::MAX_ACTIVE_PLANS_PER_USER) {
            return response()->json([
                'message' => 'You can have at most ' . self::MAX_ACTIVE_PLANS_PER_USER . ' active plans at a time.'
            ], 422);
        }

        $plan = CustomerPlan::create([
            'creator_id' => $user->id,
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'description' => trim($validated['description']),
            'city' => trim($validated['city']),
            'venue_name' => trim($validated['venueName']),
            'public_venue_address' => trim($validated['publicVenueAddress']),
            'scheduled_at' => $scheduledAt,
            'timezone' => $validated['timezone'] ?? 'Asia/Kolkata',
            'meetup_type' => $meetupType,
            'max_guests' => $maxGuests,
            'gender_preference' => $validated['genderPreference'] ?? 'anyone',
            'estimated_budget_min' => $validated['estimatedBudgetMin'] ?? null,
            'estimated_budget_max' => $validated['estimatedBudgetMax'] ?? null,
            'additional_instructions' => isset($validated['additionalInstructions']) ? trim($validated['additionalInstructions']) : null,
            'linked_event_id' => $validated['linkedEventId'] ?? null,
            'status' => 'open',
        ]);

        RateLimiter::hit($rateKey, 3600);
        $plan->load(['creator:id,name,anonymous_handle,is_email_verified,completed_meetups_count', 'linkedEvent:id,title,date']);

        return response()->json($this->formatPlan($plan, $user->id, null, false), 201);
    }

    /**
     * GET /plans/my-plans — Creator's plans with tabs.
     */
    public function myPlans(Request $request)
    {
        $user = $request->user();
        $this->expireOverduePlans();

        $tab = strtolower(trim((string) $request->query('tab', 'upcoming')));
        $query = CustomerPlan::where('creator_id', $user->id)
            ->with(['creator:id,name,anonymous_handle,is_email_verified,completed_meetups_count', 'linkedEvent:id,title,date'])
            ->withCount([
                'requests as accepted_count' => fn ($q) => $q->where('status', 'accepted'),
                'requests as pending_requests_count' => fn ($q) => $q->where('status', 'pending'),
                'requests as waitlisted_requests_count' => fn ($q) => $q->where('status', 'waitlisted'),
            ]);

        if ($tab === 'upcoming') {
            $query->where('status', 'open');
        } elseif ($tab === 'full') {
            $query->where('status', 'full');
        } elseif ($tab === 'completed') {
            $query->where('status', 'completed');
        } elseif ($tab === 'cancelled') {
            $query->whereIn('status', ['cancelled', 'moderated']);
        } elseif ($tab === 'expired') {
            $query->where('status', 'expired');
        }

        $plans = $query->orderBy('scheduled_at', 'desc')->get();
        $data = $plans->map(fn ($p) => $this->formatPlan($p, $user->id, null, true))->values();

        return response()->json(['data' => $data]);
    }

    /**
     * GET /plans/my-requests — Customer's submitted join requests.
     */
    public function myRequests(Request $request)
    {
        $user = $request->user();
        $this->expireOverduePlans();

        $requests = PlanJoinRequest::where('requester_id', $user->id)
            ->with([
                'plan' => function ($q) {
                    $q->with('creator:id,name,anonymous_handle,is_email_verified,completed_meetups_count')
                        ->withCount(['requests as accepted_count' => fn ($r) => $r->where('status', 'accepted')]);
                }
            ])
            ->orderBy('requested_at', 'desc')
            ->get();

        $data = $requests->filter(fn ($r) => $r->plan !== null)->map(function ($req) use ($user) {
            return [
                'id' => $req->id,
                'status' => $req->status,
                'introductoryMessage' => $req->introductory_message,
                'requestedAt' => $req->requested_at?->toIso8601String(),
                'respondedAt' => $req->responded_at?->toIso8601String(),
                'acceptedAt' => $req->accepted_at?->toIso8601String(),
                'reconfirmedAt' => $req->reconfirmed_at?->toIso8601String(),
                'plan' => $this->formatPlan($req->plan, $user->id, $req, $req->status === 'accepted'),
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    /**
     * GET /plans/joined — Plans where current user is an accepted participant.
     */
    public function joined(Request $request)
    {
        $user = $request->user();
        $this->expireOverduePlans();

        $requests = PlanJoinRequest::where('requester_id', $user->id)
            ->where('status', 'accepted')
            ->with([
                'plan' => function ($q) {
                    $q->with(['creator:id,name,anonymous_handle,is_email_verified,completed_meetups_count', 'linkedEvent:id,title,date'])
                        ->withCount(['requests as accepted_count' => fn ($r) => $r->where('status', 'accepted')]);
                }
            ])
            ->orderBy('accepted_at', 'desc')
            ->get();

        $planIds = $requests->pluck('plan_id')->all();
        $myAttendances = empty($planIds)
            ? collect()
            : PlanAttendance::whereIn('plan_id', $planIds)->where('user_id', $user->id)->get()->keyBy('plan_id');

        $data = $requests->filter(fn ($r) => $r->plan !== null)->map(function ($req) use ($user, $myAttendances) {
            $item = $this->formatPlan($req->plan, $user->id, $req, true);
            $att = $myAttendances->get($req->plan_id);
            $item['myAttendance'] = $att ? [
                'status' => $att->attendance_status,
                'confirmedAt' => $att->confirmed_at?->toIso8601String(),
            ] : null;
            return $item;
        })->values();

        return response()->json(['data' => $data]);
    }

    /**
     * GET /plans/{id} — Single plan details.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $this->expireOverduePlans();

        $plan = CustomerPlan::with([
            'creator:id,name,anonymous_handle,is_email_verified,completed_meetups_count',
            'linkedEvent:id,title,date',
        ])->withCount([
            'requests as accepted_count' => fn ($q) => $q->where('status', 'accepted'),
        ])->find($id);

        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }

        if ($plan->status === 'moderated' && (int) $plan->creator_id !== (int) $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'This plan is no longer available.'], 404);
        }

        if ($this->isBlocked($user->id, $plan->creator_id) && $user->role !== 'admin') {
            return response()->json(['message' => 'Plan not available.'], 403);
        }

        if ((int) $plan->creator_id !== (int) $user->id && $user->role !== 'admin') {
            if ($plan->gender_preference === 'men' && $user->gender !== 'male') {
                return response()->json(['message' => 'This plan is listed for men only.'], 403);
            }
            if ($plan->gender_preference === 'women' && $user->gender !== 'female') {
                return response()->json(['message' => 'This plan is listed for women only.'], 403);
            }
        }

        $viewerRequest = PlanJoinRequest::where('plan_id', $plan->id)
            ->where('requester_id', $user->id)
            ->first();

        $data = $this->formatPlan($plan, $user->id, $viewerRequest, true);
        $myAtt = PlanAttendance::where('plan_id', $plan->id)->where('user_id', $user->id)->first();
        $data['myAttendance'] = $myAtt ? [
            'status' => $myAtt->attendance_status,
            'confirmedAt' => $myAtt->confirmed_at?->toIso8601String(),
        ] : null;

        return response()->json($data);
    }

    /**
     * PATCH /plans/{id} — Creator edits eligible fields.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $plan = CustomerPlan::find($id);

        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }
        if ((int) $plan->creator_id !== (int) $user->id) {
            return response()->json(['message' => 'Only the plan creator can edit this plan.'], 403);
        }
        if (!in_array($plan->status, ['open', 'full'], true)) {
            return response()->json(['message' => 'Only open or full plans can be edited.'], 422);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|min:4|max:140',
            'description' => 'sometimes|string|min:10|max:1500',
            'venueName' => 'sometimes|string|min:2|max:140',
            'publicVenueAddress' => 'sometimes|string|min:4|max:255',
            'scheduledAt' => 'sometimes|date',
            'maxGuests' => 'sometimes|integer|min:1|max:10',
            'estimatedBudgetMin' => 'nullable|integer|min:0|max:100000',
            'estimatedBudgetMax' => 'nullable|integer|min:0|max:100000',
            'additionalInstructions' => 'nullable|string|max:800',
        ]);

        foreach (['title' => 'Title', 'description' => 'Description', 'additionalInstructions' => 'Additional instructions', 'venueName' => 'Venue name', 'publicVenueAddress' => 'Venue address'] as $field => $label) {
            if (!empty($validated[$field])) {
                if ($err = $this->validateSafeText($validated[$field], $label)) {
                    return response()->json(['message' => $err], 422);
                }
            }
        }
        if (isset($validated['venueName']) || isset($validated['publicVenueAddress'])) {
            $check = ($validated['venueName'] ?? $plan->venue_name) . ' ' . ($validated['publicVenueAddress'] ?? $plan->public_venue_address);
            if ($err = $this->validatePublicVenue($check)) {
                return response()->json(['message' => $err], 422);
            }
        }

        $acceptedCount = $plan->acceptedRequests()->count();

        if (isset($validated['maxGuests'])) {
            $newMax = $plan->meetup_type === 'one_to_one' ? 1 : (int) $validated['maxGuests'];
            if ($newMax < $acceptedCount) {
                return response()->json([
                    'message' => "Cannot reduce capacity below {$acceptedCount} accepted participant(s)."
                ], 422);
            }
            $plan->max_guests = $newMax;
            $plan->status = $acceptedCount >= $newMax ? 'full' : 'open';
        }

        $majorChange = false;
        if (isset($validated['scheduledAt'])) {
            $newTime = Carbon::parse($validated['scheduledAt'])->utc();
            if ($newTime->isPast()) {
                return response()->json(['message' => 'Meeting date and time must be in the future.'], 422);
            }
            if (!$plan->scheduled_at || !$plan->scheduled_at->eq($newTime)) {
                $plan->scheduled_at = $newTime;
                $majorChange = true;
            }
        }
        if (isset($validated['venueName']) && trim($validated['venueName']) !== $plan->venue_name) {
            $plan->venue_name = trim($validated['venueName']);
            $majorChange = true;
        }
        if (isset($validated['publicVenueAddress']) && trim($validated['publicVenueAddress']) !== $plan->public_venue_address) {
            $plan->public_venue_address = trim($validated['publicVenueAddress']);
            $majorChange = true;
        }

        if (isset($validated['title'])) $plan->title = trim($validated['title']);
        if (isset($validated['description'])) $plan->description = trim($validated['description']);
        if (array_key_exists('estimatedBudgetMin', $validated)) $plan->estimated_budget_min = $validated['estimatedBudgetMin'];
        if (array_key_exists('estimatedBudgetMax', $validated)) $plan->estimated_budget_max = $validated['estimatedBudgetMax'];
        if (array_key_exists('additionalInstructions', $validated)) $plan->additional_instructions = $validated['additionalInstructions'];

        if ($majorChange && $acceptedCount > 0) {
            $plan->requires_reconfirmation = true;
            $plan->details_updated_at = now();
            PlanJoinRequest::where('plan_id', $plan->id)
                ->where('status', 'accepted')
                ->update(['reconfirmed_at' => null]);

            $acceptedUserIds = PlanJoinRequest::where('plan_id', $plan->id)
                ->where('status', 'accepted')
                ->pluck('requester_id');

            foreach ($acceptedUserIds as $uid) {
                $this->notifyUser(
                    (int) $uid,
                    'Meeting details updated',
                    "The plan \"{$plan->title}\" updated its time or venue. Please reconfirm your attendance.",
                    '/dashboard/audience/plans'
                );
            }
        }

        $plan->save();
        $plan->load(['creator:id,name,anonymous_handle,is_email_verified,completed_meetups_count', 'linkedEvent:id,title,date']);

        return response()->json($this->formatPlan($plan, $user->id, null, true));
    }

    /**
     * POST /plans/{id}/reconfirm — Accepted participant reconfirms after detail change.
     */
    public function reconfirm(Request $request, $id)
    {
        $user = $request->user();
        $req = PlanJoinRequest::where('plan_id', $id)
            ->where('requester_id', $user->id)
            ->where('status', 'accepted')
            ->first();

        if (!$req) {
            return response()->json(['message' => 'Accepted participation record not found.'], 404);
        }

        $req->reconfirmed_at = now();
        $req->save();

        return response()->json(['message' => 'Attendance reconfirmed.', 'reconfirmedAt' => $req->reconfirmed_at->toIso8601String()]);
    }

    /**
     * POST /plans/{id}/cancel — Creator cancels the plan.
     */
    public function cancel(Request $request, $id)
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $id) {
            $plan = CustomerPlan::where('id', $id)->lockForUpdate()->first();
            if (!$plan) {
                return response()->json(['message' => 'Plan not found.'], 404);
            }
            if ((int) $plan->creator_id !== (int) $user->id) {
                return response()->json(['message' => 'Only the plan creator can cancel this plan.'], 403);
            }
            if (!in_array($plan->status, ['open', 'full'], true)) {
                return response()->json(['message' => 'Plan cannot be cancelled in its current state.'], 422);
            }

            $plan->status = 'cancelled';
            $plan->cancelled_at = now();
            $plan->save();

            $affectedUserIds = PlanJoinRequest::where('plan_id', $plan->id)
                ->whereIn('status', ['pending', 'accepted', 'waitlisted'])
                ->pluck('requester_id');

            PlanJoinRequest::where('plan_id', $plan->id)
                ->whereIn('status', ['pending', 'accepted', 'waitlisted'])
                ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            foreach ($affectedUserIds as $uid) {
                $this->notifyUser(
                    (int) $uid,
                    'Plan cancelled',
                    "The plan \"{$plan->title}\" has been cancelled by the host.",
                    '/dashboard/audience/plans'
                );
            }

            return response()->json(['message' => 'Plan cancelled successfully.', 'status' => 'cancelled']);
        });
    }

    /**
     * POST /plans/{id}/complete — Creator marks plan completed after scheduled time.
     */
    public function complete(Request $request, $id)
    {
        $user = $request->user();
        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }
        if ((int) $plan->creator_id !== (int) $user->id) {
            return response()->json(['message' => 'Only the plan creator can mark this plan completed.'], 403);
        }
        if (!in_array($plan->status, ['open', 'full'], true)) {
            return response()->json(['message' => 'Plan cannot be marked completed.'], 422);
        }
        if ($plan->scheduled_at && $plan->scheduled_at->isFuture()) {
            return response()->json(['message' => 'You can only mark a plan completed after its scheduled time.'], 422);
        }

        $plan->status = 'completed';
        $plan->completed_at = now();
        $plan->save();

        $acceptedUserIds = PlanJoinRequest::where('plan_id', $plan->id)
            ->where('status', 'accepted')
            ->pluck('requester_id');

        foreach ($acceptedUserIds as $uid) {
            $this->notifyUser(
                (int) $uid,
                'Confirm your meetup',
                "How did \"{$plan->title}\" go? Please confirm your attendance.",
                '/dashboard/audience/plans'
            );
        }

        return response()->json(['message' => 'Plan marked as completed. Please confirm attendance.', 'status' => 'completed']);
    }

    /**
     * POST /plans/{id}/requests — Submit a join request.
     */
    public function requestToJoin(Request $request, $id)
    {
        $user = $request->user();

        if (!$user->is_email_verified && $user->role !== 'admin') {
            return response()->json(['message' => 'Please verify your account before requesting to join meetups.'], 403);
        }
        if ($user->posting_suspended) {
            return response()->json(['message' => 'Your account is currently restricted from joining plans.'], 403);
        }

        $rateKey = 'plan_join:' . $user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            return response()->json(['message' => 'Too many join requests sent. Please try again later.'], 429);
        }

        $validated = $request->validate([
            'introductoryMessage' => 'nullable|string|max:300',
        ]);

        if (!empty($validated['introductoryMessage'])) {
            if ($err = $this->validateSafeText($validated['introductoryMessage'], 'Introductory message')) {
                return response()->json(['message' => $err], 422);
            }
        }

        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }
        if ($plan->status !== 'open') {
            return response()->json(['message' => 'This plan is not currently accepting join requests.'], 422);
        }
        if ($plan->scheduled_at && $plan->scheduled_at->isPast()) {
            return response()->json(['message' => 'This plan has already passed.'], 422);
        }
        if ((int) $plan->creator_id === (int) $user->id) {
            return response()->json(['message' => 'You cannot request to join your own plan.'], 422);
        }
        if ($this->isBlocked($user->id, $plan->creator_id)) {
            return response()->json(['message' => 'You cannot request to join this plan.'], 403);
        }

        // Gender preference check (strictly enforced for men/women-only plans)
        if ($plan->gender_preference === 'men' && $user->gender !== 'male') {
            return response()->json(['message' => 'This plan is listed for men only.'], 422);
        }
        if ($plan->gender_preference === 'women' && $user->gender !== 'female') {
            return response()->json(['message' => 'This plan is listed for women only.'], 422);
        }

        $existing = PlanJoinRequest::where('plan_id', $plan->id)
            ->where('requester_id', $user->id)
            ->first();

        if ($existing) {
            if ($existing->status === 'withdrawn') {
                $existing->status = 'pending';
                $existing->introductory_message = $validated['introductoryMessage'] ?? null;
                $existing->requested_at = now();
                $existing->responded_at = null;
                $existing->save();
                RateLimiter::hit($rateKey, 3600);
                $this->notifyUser($plan->creator_id, 'New join request', "Someone requested to join \"{$plan->title}\".", '/dashboard/audience/plans');
                return response()->json($existing, 201);
            }
            return response()->json(['message' => 'You have already submitted a request for this plan.'], 422);
        }

        $joinRequest = PlanJoinRequest::create([
            'plan_id' => $plan->id,
            'requester_id' => $user->id,
            'introductory_message' => isset($validated['introductoryMessage']) ? trim($validated['introductoryMessage']) : null,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        RateLimiter::hit($rateKey, 3600);
        $this->notifyUser(
            $plan->creator_id,
            'New join request',
            "A verified member requested to join \"{$plan->title}\".",
            '/dashboard/audience/plans'
        );

        return response()->json($joinRequest, 201);
    }

    /**
     * GET /plans/{id}/requests — Creator views all requests for a plan.
     */
    public function listRequests(Request $request, $id)
    {
        $user = $request->user();
        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }
        if ((int) $plan->creator_id !== (int) $user->id) {
            return response()->json(['message' => 'Only the plan creator can manage requests.'], 403);
        }

        $requests = PlanJoinRequest::where('plan_id', $plan->id)
            ->with('requester:id,name,anonymous_handle,is_email_verified,completed_meetups_count,age_range,gender,interests')
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'accepted' THEN 1 WHEN 'waitlisted' THEN 2 ELSE 3 END ASC")
            ->orderBy('requested_at', 'asc')
            ->get();

        $data = $requests->map(function ($req) {
            return [
                'id' => $req->id,
                'status' => $req->status,
                'introductoryMessage' => $req->introductory_message,
                'requestedAt' => $req->requested_at?->toIso8601String(),
                'respondedAt' => $req->responded_at?->toIso8601String(),
                'acceptedAt' => $req->accepted_at?->toIso8601String(),
                'reconfirmedAt' => $req->reconfirmed_at?->toIso8601String(),
                'requester' => $this->publicUserSummary($req->requester, true),
            ];
        })->values();

        return response()->json([
            'planId' => $plan->id,
            'planStatus' => $plan->status,
            'maxGuests' => (int) $plan->max_guests,
            'acceptedCount' => $requests->where('status', 'accepted')->count(),
            'data' => $data,
        ]);
    }

    /**
     * POST /plans/{id}/requests/{requestId}/accept — Atomic, idempotent acceptance with overbooking protection.
     */
    public function acceptRequest(Request $request, $id, $requestId)
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $id, $requestId) {
            $plan = CustomerPlan::where('id', $id)->lockForUpdate()->first();
            if (!$plan) {
                return response()->json(['message' => 'Plan not found.'], 404);
            }
            if ((int) $plan->creator_id !== (int) $user->id) {
                return response()->json(['message' => 'Only the plan creator can accept requests.'], 403);
            }
            if (!in_array($plan->status, ['open', 'full'], true)) {
                return response()->json(['message' => 'This plan is no longer accepting participants.'], 422);
            }

            $joinReq = PlanJoinRequest::where('id', $requestId)
                ->where('plan_id', $plan->id)
                ->lockForUpdate()
                ->first();

            if (!$joinReq) {
                return response()->json(['message' => 'Join request not found.'], 404);
            }

            // Idempotent: already accepted
            if ($joinReq->status === 'accepted') {
                return response()->json([
                    'message' => 'Request is already accepted.',
                    'status' => 'accepted',
                    'planStatus' => $plan->status,
                    'conversationId' => $plan->conversation_id,
                ]);
            }

            if (!in_array($joinReq->status, ['pending', 'waitlisted'], true)) {
                return response()->json(['message' => 'Only pending or waitlisted requests can be accepted.'], 422);
            }

            $acceptedCount = PlanJoinRequest::where('plan_id', $plan->id)
                ->where('status', 'accepted')
                ->lockForUpdate()
                ->count();

            if ($acceptedCount >= (int) $plan->max_guests) {
                return response()->json(['message' => 'Plan is already full. Cannot accept more guests.'], 422);
            }

            // Accept request
            $joinReq->status = 'accepted';
            $joinReq->accepted_at = now();
            $joinReq->responded_at = now();
            $joinReq->reconfirmed_at = now();
            $joinReq->save();

            // Create or reuse plan conversation
            if (!$plan->conversation_id) {
                $conversationType = $plan->meetup_type === 'one_to_one' ? 'direct' : 'group';
                $conv = Conversation::create([
                    'conversation_type' => $conversationType,
                    'last_message' => "Plan chat created for: {$plan->title}",
                    'last_message_at' => now(),
                ]);
                $plan->conversation_id = $conv->id;
                $plan->save();

                $conv->participants()->syncWithoutDetaching([$plan->creator_id, $joinReq->requester_id]);
            } else {
                $conv = Conversation::find($plan->conversation_id);
                if ($conv) {
                    $conv->participants()->syncWithoutDetaching([$plan->creator_id, $joinReq->requester_id]);
                }
            }

            $newAcceptedCount = $acceptedCount + 1;
            $becameFull = $newAcceptedCount >= (int) $plan->max_guests;

            if ($becameFull) {
                $plan->status = 'full';
                $plan->save();

                // Automatically move remaining pending requests to waitlist
                $waitlistedIds = PlanJoinRequest::where('plan_id', $plan->id)
                    ->where('status', 'pending')
                    ->pluck('requester_id');

                if ($waitlistedIds->isNotEmpty()) {
                    PlanJoinRequest::where('plan_id', $plan->id)
                        ->where('status', 'pending')
                        ->update(['status' => 'waitlisted', 'responded_at' => now()]);

                    foreach ($waitlistedIds as $wid) {
                        $this->notifyUser(
                            (int) $wid,
                            'Added to waiting list',
                            "\"{$plan->title}\" is now full. Your request has been moved to the waiting list.",
                            '/dashboard/audience/plans'
                        );
                    }
                }

                $this->notifyUser(
                    $plan->creator_id,
                    'Plan filled!',
                    "All guest slots for \"{$plan->title}\" are now filled.",
                    '/dashboard/audience/plans'
                );
            }

            $this->notifyUser(
                $joinReq->requester_id,
                'Request accepted!',
                "You've been accepted to join \"{$plan->title}\". Open the plan chat to coordinate.",
                '/dashboard/audience/plans'
            );

            return response()->json([
                'message' => 'Request accepted successfully.',
                'status' => 'accepted',
                'planStatus' => $plan->status,
                'acceptedCount' => $newAcceptedCount,
                'remainingSlots' => max(0, (int) $plan->max_guests - $newAcceptedCount),
                'conversationId' => $plan->conversation_id,
            ]);
        });
    }

    /**
     * POST /plans/{id}/requests/{requestId}/decline
     */
    public function declineRequest(Request $request, $id, $requestId)
    {
        $user = $request->user();
        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }
        if ((int) $plan->creator_id !== (int) $user->id) {
            return response()->json(['message' => 'Only the plan creator can decline requests.'], 403);
        }

        $joinReq = PlanJoinRequest::where('id', $requestId)->where('plan_id', $plan->id)->first();
        if (!$joinReq) {
            return response()->json(['message' => 'Join request not found.'], 404);
        }
        if (!in_array($joinReq->status, ['pending', 'waitlisted'], true)) {
            return response()->json(['message' => 'Request cannot be declined in its current state.'], 422);
        }

        $joinReq->status = 'declined';
        $joinReq->responded_at = now();
        $joinReq->save();

        $this->notifyUser($joinReq->requester_id, 'Request update', "Your request to join \"{$plan->title}\" was declined.", '/dashboard/audience/plans');

        return response()->json(['message' => 'Request declined.', 'status' => 'declined']);
    }

    /**
     * POST /plans/{id}/requests/{requestId}/waitlist
     */
    public function waitlistRequest(Request $request, $id, $requestId)
    {
        $user = $request->user();
        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }
        if ((int) $plan->creator_id !== (int) $user->id) {
            return response()->json(['message' => 'Only the plan creator can waitlist requests.'], 403);
        }

        $joinReq = PlanJoinRequest::where('id', $requestId)->where('plan_id', $plan->id)->first();
        if (!$joinReq) {
            return response()->json(['message' => 'Join request not found.'], 404);
        }
        if ($joinReq->status !== 'pending') {
            return response()->json(['message' => 'Only pending requests can be waitlisted.'], 422);
        }

        $joinReq->status = 'waitlisted';
        $joinReq->responded_at = now();
        $joinReq->save();

        $this->notifyUser($joinReq->requester_id, 'Added to waiting list', "Your request to join \"{$plan->title}\" has been waitlisted.", '/dashboard/audience/plans');

        return response()->json(['message' => 'Request moved to waitlist.', 'status' => 'waitlisted']);
    }

    /**
     * POST /plans/{id}/requests/{requestId}/withdraw
     */
    public function withdrawRequest(Request $request, $id, $requestId)
    {
        $user = $request->user();
        $joinReq = PlanJoinRequest::where('id', $requestId)
            ->where('plan_id', $id)
            ->where('requester_id', $user->id)
            ->first();

        if (!$joinReq) {
            return response()->json(['message' => 'Join request not found.'], 404);
        }
        if (!in_array($joinReq->status, ['pending', 'waitlisted'], true)) {
            return response()->json(['message' => 'Only pending or waitlisted requests can be withdrawn.'], 422);
        }

        $joinReq->status = 'withdrawn';
        $joinReq->cancelled_at = now();
        $joinReq->save();

        return response()->json(['message' => 'Request withdrawn.', 'status' => 'withdrawn']);
    }

    /**
     * POST /plans/{id}/leave — Accepted participant cancels participation.
     */
    public function leave(Request $request, $id)
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $id) {
            $plan = CustomerPlan::where('id', $id)->lockForUpdate()->first();
            if (!$plan) {
                return response()->json(['message' => 'Plan not found.'], 404);
            }

            $joinReq = PlanJoinRequest::where('plan_id', $plan->id)
                ->where('requester_id', $user->id)
                ->where('status', 'accepted')
                ->lockForUpdate()
                ->first();

            if (!$joinReq) {
                return response()->json(['message' => 'You are not an accepted participant of this plan.'], 404);
            }

            $joinReq->status = 'cancelled';
            $joinReq->cancelled_at = now();
            $joinReq->save();

            // Remove participant from future plan chat access
            if ($plan->conversation_id) {
                DB::table('conversation_user')
                    ->where('conversation_id', $plan->conversation_id)
                    ->where('user_id', $user->id)
                    ->delete();
            }

            // Reopen if plan was full and scheduled time has not passed (do NOT auto-accept anyone else)
            if ($plan->status === 'full' && (!$plan->scheduled_at || $plan->scheduled_at->isFuture())) {
                $plan->status = 'open';
                $plan->save();
            }

            $this->notifyUser(
                $plan->creator_id,
                'Participant cancelled',
                "A participant cancelled their spot for \"{$plan->title}\". A slot is now available.",
                '/dashboard/audience/plans'
            );

            return response()->json([
                'message' => 'You have left the plan. Your slot has been released.',
                'planStatus' => $plan->status,
            ]);
        });
    }

    /**
     * POST /plans/{id}/attendance — Individual attendance confirmation with corroborated count update.
     */
    public function confirmAttendance(Request $request, $id)
    {
        $user = $request->user();
        $validated = $request->validate([
            'attendanceStatus' => ['required', Rule::in(['met', 'could_not_attend', 'did_not_happen', 'reported_issue'])],
            'notes' => 'nullable|string|max:500',
        ]);

        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }

        $isCreator = (int) $plan->creator_id === (int) $user->id;
        $isAccepted = PlanJoinRequest::where('plan_id', $plan->id)
            ->where('requester_id', $user->id)
            ->where('status', 'accepted')
            ->exists();

        if (!$isCreator && !$isAccepted) {
            return response()->json(['message' => 'Only plan participants can confirm attendance.'], 403);
        }

        if ($plan->scheduled_at && $plan->scheduled_at->isFuture()) {
            return response()->json(['message' => 'Attendance can only be confirmed after the scheduled meetup time.'], 422);
        }

        $attendance = PlanAttendance::updateOrCreate(
            ['plan_id' => $plan->id, 'user_id' => $user->id],
            [
                'attendance_status' => $validated['attendanceStatus'],
                'notes' => $validated['notes'] ?? null,
                'confirmed_at' => now(),
            ]
        );

        // Corroboration check: only increment completed_meetups_count if >= 2 participants marked 'met' and no dispute exists
        $hasDispute = PlanAttendance::where('plan_id', $plan->id)
            ->whereIn('attendance_status', ['did_not_happen', 'reported_issue'])
            ->exists();

        if (!$hasDispute) {
            $metUserIds = PlanAttendance::where('plan_id', $plan->id)
                ->where('attendance_status', 'met')
                ->pluck('user_id')
                ->unique()
                ->values();

            if ($metUserIds->count() >= 2) {
                // Recompute accurate corroborated counts for those users safely
                foreach ($metUserIds as $uid) {
                    $corroboratedCount = DB::table('plan_attendances as pa')
                        ->where('pa.user_id', $uid)
                        ->where('pa.attendance_status', 'met')
                        ->whereExists(function ($q) use ($uid) {
                            $q->select(DB::raw(1))
                                ->from('plan_attendances as other')
                                ->whereColumn('other.plan_id', 'pa.plan_id')
                                ->where('other.user_id', '!=', $uid)
                                ->where('other.attendance_status', 'met');
                        })
                        ->whereNotExists(function ($q) {
                            $q->select(DB::raw(1))
                                ->from('plan_attendances as dispute')
                                ->whereColumn('dispute.plan_id', 'pa.plan_id')
                                ->whereIn('dispute.attendance_status', ['did_not_happen', 'reported_issue']);
                        })
                        ->count();

                    User::where('id', $uid)->update(['completed_meetups_count' => $corroboratedCount]);
                }
            }
        }

        return response()->json([
            'message' => 'Attendance recorded.',
            'attendance' => $attendance,
        ]);
    }

    /**
     * POST /plans/{id}/connect — Optional mutual-consent connection request after a completed meetup.
     */
    public function connectParticipant(Request $request, $id)
    {
        $user = $request->user();
        $validated = $request->validate([
            'targetUserId' => 'required|integer|exists:users,id',
            'message' => 'nullable|string|max:300',
        ]);
        $targetId = (int) $validated['targetUserId'];

        if ($targetId === (int) $user->id) {
            return response()->json(['message' => 'Cannot connect with yourself.'], 422);
        }
        if ($this->isBlocked($user->id, $targetId)) {
            return response()->json(['message' => 'Cannot send connection request to this user.'], 403);
        }

        $plan = CustomerPlan::find($id);
        if (!$plan || $plan->status !== 'completed') {
            return response()->json(['message' => 'Connections can only be sent after a completed meetup.'], 422);
        }

        $participants = PlanJoinRequest::where('plan_id', $plan->id)
            ->where('status', 'accepted')
            ->pluck('requester_id')
            ->push($plan->creator_id)
            ->map(fn ($x) => (int) $x)
            ->unique();

        if (!$participants->contains((int) $user->id) || !$participants->contains($targetId)) {
            return response()->json(['message' => 'Both users must be participants of this completed meetup.'], 403);
        }

        $alreadyConnected = Connection::where(function ($q) use ($user, $targetId) {
            $q->where('user1_id', $user->id)->where('user2_id', $targetId);
        })->orWhere(function ($q) use ($user, $targetId) {
            $q->where('user1_id', $targetId)->where('user2_id', $user->id);
        })->exists();

        if ($alreadyConnected) {
            return response()->json(['message' => 'You are already connected with this member.'], 200);
        }

        $existing = ConnectionRequest::where('requester_id', $user->id)
            ->where('recipient_id', $targetId)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Connection request already sent.', 'status' => $existing->status], 200);
        }

        $connReq = ConnectionRequest::create([
            'requester_id' => $user->id,
            'recipient_id' => $targetId,
            'status' => 'pending',
            'message' => $validated['message'] ?? "We met at \"{$plan->title}\"!",
        ]);

        $this->notifyUser($targetId, 'Connection request', "Someone from \"{$plan->title}\" would like to connect.", '/dashboard/audience/connection-requests');

        return response()->json(['message' => 'Connection request sent.', 'request' => $connReq], 201);
    }

    /**
     * GET /plans/{id}/messages — Text-only plan chat (reusing existing conversations & messages tables).
     */
    public function getPlanMessages(Request $request, $id)
    {
        $user = $request->user();
        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }

        $isCreator = (int) $plan->creator_id === (int) $user->id;
        $isAccepted = PlanJoinRequest::where('plan_id', $plan->id)
            ->where('requester_id', $user->id)
            ->where('status', 'accepted')
            ->exists();

        if (!$isCreator && !$isAccepted) {
            return response()->json(['message' => 'Only the host and accepted participants can access this chat.'], 403);
        }

        if (!$plan->conversation_id) {
            return response()->json([
                'planBanner' => [
                    'id' => $plan->id,
                    'title' => $plan->title,
                    'venueName' => $plan->venue_name,
                    'publicVenueAddress' => $plan->public_venue_address,
                    'city' => $plan->city,
                    'scheduledAt' => $plan->scheduled_at?->toIso8601String(),
                    'meetupType' => $plan->meetup_type,
                    'status' => $plan->status,
                ],
                'messages' => [],
            ]);
        }

        $messages = Message::where('conversation_id', $plan->conversation_id)
            ->select('id', 'conversation_id', 'sender_id', 'content', 'message_type', 'created_at')
            ->with('sender:id,name,anonymous_handle,is_email_verified,completed_meetups_count')
            ->orderBy('created_at', 'asc')
            ->limit(150)
            ->get()
            ->map(function ($msg) use ($user) {
                return [
                    'id' => $msg->id,
                    'content' => $msg->content,
                    'messageType' => 'text',
                    'createdAt' => is_string($msg->created_at) ? $msg->created_at : $msg->created_at?->toIso8601String(),
                    'isOwn' => (int) $msg->sender_id === (int) $user->id,
                    'sender' => $this->publicUserSummary($msg->sender),
                ];
            })->values();

        return response()->json([
            'planBanner' => [
                'id' => $plan->id,
                'title' => $plan->title,
                'venueName' => $plan->venue_name,
                'publicVenueAddress' => $plan->public_venue_address,
                'city' => $plan->city,
                'scheduledAt' => $plan->scheduled_at?->toIso8601String(),
                'meetupType' => $plan->meetup_type,
                'status' => $plan->status,
            ],
            'messages' => $messages,
        ]);
    }

    /**
     * POST /plans/{id}/messages — Send text-only message to plan chat.
     */
    public function sendPlanMessage(Request $request, $id)
    {
        $user = $request->user();
        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }

        $isCreator = (int) $plan->creator_id === (int) $user->id;
        $isAccepted = PlanJoinRequest::where('plan_id', $plan->id)
            ->where('requester_id', $user->id)
            ->where('status', 'accepted')
            ->exists();

        if (!$isCreator && !$isAccepted) {
            return response()->json(['message' => 'Only the host and accepted participants can send messages here.'], 403);
        }

        if (!$plan->conversation_id) {
            return response()->json(['message' => 'Plan chat unlocks once at least one participant is accepted.'], 422);
        }

        $rateKey = 'plan_chat:' . $user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 40)) {
            return response()->json(['message' => 'Sending messages too quickly. Please wait a moment.'], 429);
        }

        $content = trim((string) ($request->input('content') ?? ''));
        if ($content === '') {
            return response()->json(['message' => 'Message text is required.'], 422);
        }
        if (mb_strlen($content) > 2000) {
            return response()->json(['message' => 'Message must be 2000 characters or fewer.'], 422);
        }
        if (preg_match('/data:(image|video)\//i', $content) || str_contains($content, '|||CAPTION|||')) {
            return response()->json(['message' => 'Only text messages are allowed in plan chat.'], 422);
        }

        // Ensure current member is present in conversation_user
        $isMember = DB::table('conversation_user')
            ->where('conversation_id', $plan->conversation_id)
            ->where('user_id', $user->id)
            ->exists();
        if (!$isMember) {
            return response()->json(['message' => 'You no longer have access to this conversation.'], 403);
        }

        $message = Message::create([
            'conversation_id' => $plan->conversation_id,
            'sender_id' => $user->id,
            'content' => $content,
            'message_type' => 'text',
            'status' => 'sent',
        ]);

        Conversation::where('id', $plan->conversation_id)->update([
            'last_message' => mb_substr($content, 0, 150),
            'last_message_at' => now(),
            'last_message_sender_id' => $user->id,
        ]);

        DB::table('conversation_user')
            ->where('conversation_id', $plan->conversation_id)
            ->where('user_id', '!=', $user->id)
            ->increment('unread_count');

        RateLimiter::hit($rateKey, 60);

        return response()->json([
            'id' => $message->id,
            'content' => $message->content,
            'messageType' => 'text',
            'createdAt' => is_string($message->created_at) ? $message->created_at : $message->created_at?->toIso8601String(),
            'isOwn' => true,
            'sender' => $this->publicUserSummary($user),
        ], 201);
    }

    /**
     * POST /plans/{id}/report
     */
    public function report(Request $request, $id)
    {
        $user = $request->user();
        $plan = CustomerPlan::find($id);
        if (!$plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:80',
            'description' => 'nullable|string|max:1000',
            'reportedUserId' => 'nullable|integer|exists:users,id',
        ]);

        $report = PlanReport::create([
            'plan_id' => $plan->id,
            'reported_by' => $user->id,
            'reported_user_id' => $validated['reportedUserId'] ?? $plan->creator_id,
            'reason' => trim($validated['reason']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Report submitted for moderation review.', 'report' => $report], 201);
    }

    /**
     * POST /plans/block/{userId}
     */
    public function blockUser(Request $request, $userId)
    {
        $user = $request->user();
        $targetId = (int) $userId;
        if ($targetId === (int) $user->id) {
            return response()->json(['message' => 'You cannot block yourself.'], 422);
        }

        UserBlock::firstOrCreate([
            'blocker_id' => $user->id,
            'blocked_id' => $targetId,
        ]);

        return response()->json(['message' => 'User blocked. You will no longer see their plans or requests.']);
    }

    /**
     * GET /plans/events/options — Lightweight list of upcoming StageLink events for optional linking.
     */
    public function linkableEvents(Request $request)
    {
        $events = Event::where('status', 'upcoming')
            ->select('id', 'title', 'date', 'time', 'category')
            ->orderBy('date', 'asc')
            ->limit(25)
            ->get();

        return response()->json(['data' => $events]);
    }
}
