<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center gap-3">
        <span>Settings & WhatsApp API Integration</span>
        <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
          System Configuration
        </span>
      </div>
    </template>

    <div class="max-w-5xl space-y-8">
      <!-- 1. Meta WhatsApp Cloud API Integration -->
      <div class="glass-panel p-6 lg:p-8 rounded-3xl space-y-6">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <div>
            <h2 class="text-base font-bold text-white flex items-center gap-2">
              <span>📱 Meta WhatsApp Cloud API Credentials</span>
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Connect your official Meta WhatsApp Business Account for live two-way messaging</p>
          </div>
          <span class="text-xs px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-bold">
            ✓ Ready for Webhook
          </span>
        </div>

        <!-- Webhook instructions banner -->
        <div class="p-4 rounded-2xl bg-slate-900 border border-emerald-500/30 text-xs space-y-3">
          <p class="font-bold text-emerald-300">🔗 Meta Developer Webhook Configuration Details:</p>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 font-mono text-[11px]">
            <div class="p-2.5 bg-slate-950 rounded-xl border border-slate-800 flex justify-between items-center">
              <div>
                <span class="text-slate-500 block text-[9px] uppercase font-sans">Callback URL</span>
                <span class="text-slate-200 truncate">{{ webhookUrl }}</span>
              </div>
              <button @click="copyText(webhookUrl)" class="text-emerald-400 text-xs hover:underline font-sans ml-2">Copy</button>
            </div>
            <div class="p-2.5 bg-slate-950 rounded-xl border border-slate-800 flex justify-between items-center">
              <div>
                <span class="text-slate-500 block text-[9px] uppercase font-sans">Verify Token</span>
                <span class="text-slate-200 font-bold">{{ settingsForm.whatsapp_verify_token }}</span>
              </div>
              <button @click="copyText(settingsForm.whatsapp_verify_token)" class="text-emerald-400 text-xs hover:underline font-sans ml-2">Copy</button>
            </div>
          </div>
        </div>

        <form @submit.prevent="saveSettings" class="space-y-4 text-xs">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="text-slate-300 block mb-1 font-semibold">WhatsApp Phone Number ID</label>
              <input v-model="settingsForm.whatsapp_phone_number_id" type="text" placeholder="e.g. 109283746501928" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white font-mono" />
            </div>
            <div>
              <label class="text-slate-300 block mb-1 font-semibold">WhatsApp Business Account ID (WABA ID)</label>
              <input v-model="settingsForm.whatsapp_business_account_id" type="text" placeholder="e.g. 192837465019283" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white font-mono" />
            </div>
          </div>

          <div>
            <label class="text-slate-300 block mb-1 font-semibold">Permanent System User Access Token</label>
            <input v-model="settingsForm.whatsapp_access_token" type="password" placeholder="EAAB..." class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white font-mono" />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="text-slate-300 block mb-1 font-semibold">Display Phone Number</label>
              <input v-model="settingsForm.whatsapp_phone_display" type="text" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white font-mono" />
            </div>
            <div>
              <label class="text-slate-300 block mb-1 font-semibold">Company Name</label>
              <input v-model="settingsForm.company_name" required type="text" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white" />
            </div>
          </div>

          <!-- 2. AI Model Provider Setup -->
          <div class="pt-4 border-t border-slate-800 space-y-4">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
              <span>🤖 Multi-LLM Provider Configuration</span>
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="text-slate-300 block mb-1 font-semibold">AI Provider</label>
                <select v-model="settingsForm.ai_provider" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white">
                  <option value="openai">OpenAI (GPT-4o / GPT-4o-mini)</option>
                  <option value="claude">Anthropic Claude 3.5 Sonnet</option>
                  <option value="gemini">Google Gemini 1.5 Pro/Flash</option>
                  <option value="deepseek">DeepSeek / Groq</option>
                </select>
              </div>

              <div>
                <label class="text-slate-300 block mb-1 font-semibold">Model Name</label>
                <input v-model="settingsForm.ai_model" type="text" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white font-mono" />
              </div>

              <div>
                <label class="text-slate-300 block mb-1 font-semibold">API Key</label>
                <input v-model="settingsForm.ai_api_key" type="password" placeholder="sk-..." class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white font-mono" />
              </div>
            </div>
          </div>

          <div class="pt-4">
            <button type="submit" class="px-6 py-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald">
              Save Integration Settings
            </button>
          </div>
        </form>
      </div>

      <!-- 3. Sales Team Management -->
      <div class="glass-panel p-6 lg:p-8 rounded-3xl space-y-6">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <div>
            <h2 class="text-base font-bold text-white">Sales Team Members & Reps</h2>
            <p class="text-xs text-slate-400 mt-0.5">Manage human sales agents for round-robin assignment and live chat takeover</p>
          </div>
          <button @click="showTeamModal = true" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700">
            + Add Agent
          </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div 
            v-for="member in teamMembers" 
            :key="member.id"
            class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 flex items-center gap-3"
          >
            <img :src="member.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100'" class="w-10 h-10 rounded-xl object-cover border border-slate-700" />
            <div class="min-w-0">
              <p class="text-xs font-bold text-white truncate">{{ member.name }}</p>
              <p class="text-[11px] text-slate-400 truncate">{{ member.email }}</p>
              <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase mt-1 inline-block">
                {{ member.role }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Team Member Modal -->
    <div v-if="showTeamModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
      <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
          <h3 class="text-base font-bold text-white">Add Sales Agent</h3>
          <button @click="showTeamModal = false" class="text-slate-400 hover:text-white">✕</button>
        </div>

        <form @submit.prevent="saveTeamMember" class="space-y-3">
          <div>
            <label class="text-slate-300 block mb-1">Full Name</label>
            <input v-model="teamForm.name" required type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" />
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Email</label>
            <input v-model="teamForm.email" required type="email" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" />
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Role</label>
            <select v-model="teamForm.role" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white">
              <option value="agent">Sales Representative</option>
              <option value="manager">Sales Manager</option>
              <option value="admin">Administrator</option>
            </select>
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Password</label>
            <input v-model="teamForm.password" required type="password" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" />
          </div>

          <div class="pt-3 flex gap-3">
            <button type="button" @click="showTeamModal = false" class="flex-1 py-2.5 rounded-xl bg-slate-800 text-slate-300 font-semibold">Cancel</button>
            <button type="submit" class="flex-1 py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold">Save Member</button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  settings: Object,
  teamMembers: Array,
  webhookUrl: String,
});

const showTeamModal = ref(false);

const settingsForm = ref({
  company_name: props.settings?.company_name || 'Nexus Enterprise AI',
  industry: props.settings?.industry || 'B2B SaaS',
  timezone: props.settings?.timezone || 'America/New_York',
  currency: props.settings?.currency || 'USD',
  currency_symbol: props.settings?.currency_symbol || '$',
  whatsapp_phone_number_id: props.settings?.whatsapp_phone_number_id || '',
  whatsapp_business_account_id: props.settings?.whatsapp_business_account_id || '',
  whatsapp_access_token: props.settings?.whatsapp_access_token || '',
  whatsapp_verify_token: props.settings?.whatsapp_verify_token || 'ai_sales_agent_webhook_secret_2026',
  whatsapp_phone_display: props.settings?.whatsapp_phone_display || '+1 (555) 019-2834',
  ai_provider: props.settings?.ai_provider || 'openai',
  ai_model: props.settings?.ai_model || 'gpt-4o-mini',
  ai_api_key: props.settings?.ai_api_key || '',
});

const teamForm = ref({
  name: '',
  email: '',
  role: 'agent',
  password: 'password123',
});

const saveSettings = () => {
  router.post('/settings', settingsForm.value);
};

const saveTeamMember = () => {
  router.post('/settings/team', teamForm.value, {
    onSuccess: () => {
      showTeamModal.value = false;
      teamForm.value = { name: '', email: '', role: 'agent', password: 'password123' };
    }
  });
};

const copyText = (text) => {
  navigator.clipboard.writeText(text);
  alert('Copied to clipboard: ' + text);
};
</script>
