<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Lead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\LeadActivity;
use App\Models\Appointment;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $settings = Setting::first();
        $totalLeads = Lead::count();
        $hotLeads = Lead::where('temperature', 'HOT')->count();
        $qualifiedLeads = Lead::whereIn('status', ['QUALIFIED', 'DEMO_BOOKED', 'PROPOSAL_SENT', 'WON'])->count();
        $aiQualificationRate = $totalLeads > 0 ? round(($qualifiedLeads / $totalLeads) * 100, 1) : 0;
        
        $totalDealValue = Lead::sum('deal_value');
        $totalAppointments = Appointment::where('status', 'scheduled')->count();
        $humanTakeovers = Lead::where('ai_enabled', false)->count();

        // Pipeline Stages breakdown
        $pipelineStages = [
            ['stage' => 'NEW', 'label' => 'New Inbound', 'count' => Lead::where('status', 'NEW')->count(), 'color' => '#3b82f6'],
            ['stage' => 'AI_ENGAGED', 'label' => 'AI Engaged', 'count' => Lead::where('status', 'AI_ENGAGED')->count(), 'color' => '#8b5cf6'],
            ['stage' => 'QUALIFIED', 'label' => 'Qualified', 'count' => Lead::where('status', 'QUALIFIED')->count(), 'color' => '#10b981'],
            ['stage' => 'DEMO_BOOKED', 'label' => 'Demo Booked', 'count' => Lead::where('status', 'DEMO_BOOKED')->count(), 'color' => '#f59e0b'],
            ['stage' => 'PROPOSAL_SENT', 'label' => 'Proposal Sent', 'count' => Lead::where('status', 'PROPOSAL_SENT')->count(), 'color' => '#ec4899'],
            ['stage' => 'WON', 'label' => 'Deals Won', 'count' => Lead::where('status', 'WON')->count(), 'color' => '#14b8a6'],
        ];

        // Temperature distribution
        $temperatures = [
            'hot' => Lead::where('temperature', 'HOT')->count(),
            'warm' => Lead::where('temperature', 'WARM')->count(),
            'cold' => Lead::where('temperature', 'COLD')->count(),
        ];

        // Recent High Value / Hot Leads
        $recentLeads = Lead::with('assignedUser')
            ->orderBy('last_message_at', 'desc')
            ->take(6)
            ->get();

        // Recent Audit Activities
        $recentActivities = LeadActivity::with('lead')
            ->latest()
            ->take(8)
            ->get();

        // Upcoming Demo Appointments
        $upcomingAppointments = Appointment::with('lead')
            ->where('start_time', '>=', now())
            ->orderBy('start_time', 'asc')
            ->take(4)
            ->get();

        return Inertia::render('Dashboard', [
            'kpis' => [
                'total_leads' => $totalLeads,
                'hot_leads' => $hotLeads,
                'qualification_rate' => $aiQualificationRate,
                'total_deal_value' => $totalDealValue,
                'scheduled_demos' => $totalAppointments,
                'human_takeovers' => $humanTakeovers,
                'avg_response_time' => '1.8s',
                'currency_symbol' => $settings->currency_symbol ?? '$',
            ],
            'pipeline_stages' => $pipelineStages,
            'temperatures' => $temperatures,
            'recent_leads' => $recentLeads,
            'recent_activities' => $recentActivities,
            'upcoming_appointments' => $upcomingAppointments,
        ]);
    }
}
