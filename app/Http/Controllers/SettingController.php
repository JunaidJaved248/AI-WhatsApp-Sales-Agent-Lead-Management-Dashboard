<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::first();
        $teamMembers = User::orderBy('created_at', 'asc')->get();

        $webhookUrl = url('/api/v1/whatsapp/webhook');

        return Inertia::render('Settings/Index', [
            'settings' => $settings,
            'teamMembers' => $teamMembers,
            'webhookUrl' => $webhookUrl,
        ]);
    }

    /**
     * Save WhatsApp Cloud API & Company Settings
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'industry' => 'nullable|string|max:255',
            'timezone' => 'required|string',
            'currency' => 'required|string',
            'currency_symbol' => 'required|string',
            'whatsapp_phone_number_id' => 'nullable|string',
            'whatsapp_business_account_id' => 'nullable|string',
            'whatsapp_access_token' => 'nullable|string',
            'whatsapp_verify_token' => 'required|string',
            'whatsapp_phone_display' => 'nullable|string',
            'ai_provider' => 'required|string',
            'ai_api_key' => 'nullable|string',
            'ai_model' => 'required|string',
        ]);

        $settings = Setting::first();
        if ($settings) {
            $settings->update($validated);
        }

        return redirect()->back()->with('success', 'Settings saved successfully!');
    }

    /**
     * Add a new team member / sales rep
     */
    public function storeTeamMember(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,manager,agent',
            'password' => 'required|string|min:6',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        User::create($validated);

        return redirect()->back()->with('success', 'New sales agent added to the team!');
    }
}
