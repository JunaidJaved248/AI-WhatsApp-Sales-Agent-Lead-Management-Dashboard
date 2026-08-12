<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Lead;
use App\Models\User;
use App\Models\LeadActivity;
use App\Models\Setting;

class LeadController extends Controller
{
    /**
     * Kanban CRM Pipeline View
     */
    public function kanban(Request $request)
    {
        $settings = Setting::first();
        $stages = [
            ['id' => 'NEW', 'title' => 'New Inbound', 'badgeColor' => 'bg-blue-500/10 text-blue-400 border-blue-500/20'],
            ['id' => 'AI_ENGAGED', 'title' => 'AI Engaged', 'badgeColor' => 'bg-purple-500/10 text-purple-400 border-purple-500/20'],
            ['id' => 'QUALIFIED', 'title' => 'Qualified Hot Leads', 'badgeColor' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'],
            ['id' => 'DEMO_BOOKED', 'title' => 'Demo Booked', 'badgeColor' => 'bg-amber-500/10 text-amber-400 border-amber-500/20'],
            ['id' => 'PROPOSAL_SENT', 'title' => 'Proposal Sent', 'badgeColor' => 'bg-pink-500/10 text-pink-400 border-pink-500/20'],
            ['id' => 'WON', 'title' => 'Deals Won 🏆', 'badgeColor' => 'bg-teal-500/10 text-teal-400 border-teal-500/20'],
            ['id' => 'HUMAN_TAKEOVER', 'title' => 'Human Takeover 👤', 'badgeColor' => 'bg-rose-500/10 text-rose-400 border-rose-500/20'],
        ];

        $leadsQuery = Lead::with(['assignedUser', 'conversation']);

        // Search & Rep filter
        if ($search = $request->query('search')) {
            $leadsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($userId = $request->query('user_id')) {
            $leadsQuery->where('assigned_user_id', $userId);
        }

        $allLeads = $leadsQuery->orderBy('qualification_score', 'desc')->get();

        // Group leads by stage
        $groupedLeads = [];
        foreach ($stages as $stage) {
            $groupedLeads[$stage['id']] = $allLeads->where('status', $stage['id'])->values();
        }

        $salesReps = User::where('is_active', true)->get(['id', 'name', 'email', 'avatar']);

        return Inertia::render('Leads/Kanban', [
            'stages' => $stages,
            'groupedLeads' => $groupedLeads,
            'salesReps' => $salesReps,
            'filters' => $request->only(['search', 'user_id']),
            'currencySymbol' => $settings->currency_symbol ?? '$',
        ]);
    }

    /**
     * Leads List / Table View
     */
    public function index(Request $request)
    {
        $settings = Setting::first();
        $query = Lead::with(['assignedUser', 'conversation']);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($temp = $request->query('temperature')) {
            $query->where('temperature', $temp);
        }

        $leads = $query->orderBy('last_message_at', 'desc')->paginate(15)->withQueryString();
        $salesReps = User::where('is_active', true)->get(['id', 'name', 'email']);

        return Inertia::render('Leads/Index', [
            'leads' => $leads,
            'salesReps' => $salesReps,
            'filters' => $request->only(['search', 'status', 'temperature']),
            'currencySymbol' => $settings->currency_symbol ?? '$',
        ]);
    }

    /**
     * Show Lead Detail Modal / Drawer Data
     */
    public function show(Lead $lead)
    {
        $lead->load(['assignedUser', 'conversation.messages', 'appointments', 'activities.user']);

        return response()->json([
            'success' => true,
            'lead' => $lead,
        ]);
    }

    /**
     * Update Lead Status (e.g. from Drag-and-drop on Kanban)
     */
    public function updateStatus(Request $request, Lead $lead)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:NEW,AI_ENGAGED,QUALIFIED,DEMO_BOOKED,PROPOSAL_SENT,NEGOTIATION,WON,LOST,HUMAN_TAKEOVER',
        ]);

        $oldStatus = $lead->status;
        $newStatus = $validated['status'];

        $lead->update([
            'status' => $newStatus,
            'ai_enabled' => $newStatus !== 'HUMAN_TAKEOVER',
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id ?? null,
            'activity_type' => 'stage_change',
            'title' => "Stage changed: {$oldStatus} → {$newStatus}",
            'description' => "Lead moved in pipeline",
            'metadata' => ['from' => $oldStatus, 'to' => $newStatus],
        ]);

        return response()->json(['success' => true, 'lead' => $lead]);
    }

    /**
     * Update Lead details (score, budget, rep, notes)
     */
    public function update(Request $request, Lead $lead)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'deal_value' => 'nullable|numeric',
            'estimated_budget' => 'nullable|string',
            'timeline' => 'nullable|string',
            'temperature' => 'nullable|in:HOT,WARM,COLD',
            'assigned_user_id' => 'nullable|exists:users,id',
            'pain_points' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $lead->update($validated);

        if (!empty($validated['notes'])) {
            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $request->user()->id ?? null,
                'activity_type' => 'note_added',
                'title' => 'Sales Note Added',
                'description' => $validated['notes'],
            ]);
        }

        return redirect()->back()->with('success', 'Lead profile updated successfully!');
    }

    /**
     * Store a new lead manually
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:50',
            'email' => 'nullable|email',
            'company' => 'nullable|string',
            'deal_value' => 'nullable|numeric',
            'status' => 'required|string',
            'assigned_user_id' => 'nullable|exists:users,id',
        ]);

        $cleanPhone = preg_replace('/[^0-9]/', '', $validated['phone_number']);
        $validated['whatsapp_id'] = $cleanPhone;
        $validated['temperature'] = 'WARM';
        $validated['qualification_score'] = 60;
        $validated['last_message_at'] = now();

        $lead = Lead::create($validated);

        // Create initial conversation
        $conversation = $lead->conversation()->create([
            'channel' => 'whatsapp',
            'status' => 'active',
            'last_message_preview' => 'Lead created manually in CRM',
            'last_sender_type' => 'system',
            'last_message_at' => now(),
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id ?? null,
            'activity_type' => 'score_update',
            'title' => 'Lead Created Manually',
            'description' => "Added by {$request->user()->name}",
        ]);

        return redirect()->back()->with('success', 'New lead added to pipeline!');
    }
}
