<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center justify-between w-full">
        <div class="flex items-center gap-3">
          <span>Leads Directory & Scoring</span>
          <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
            {{ leads.total || leads.data?.length || 0 }} Prospects
          </span>
        </div>

        <div class="flex items-center gap-3">
          <Link 
            href="/leads/kanban" 
            class="px-4 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 transition"
          >
            📊 View Kanban Board
          </Link>
        </div>
      </div>
    </template>

    <!-- Search & Filter Controls -->
    <div class="glass-panel p-6 rounded-3xl mb-6 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3 flex-1 min-w-[280px]">
        <div class="relative flex-1">
          <input 
            v-model="search" 
            @keyup.enter="applyFilters"
            type="text" 
            placeholder="Search by name, company, email, or phone..." 
            class="w-full bg-slate-900 border border-slate-800 rounded-2xl py-2.5 pl-10 pr-4 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500"
          />
          <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>

        <select 
          v-model="statusFilter" 
          @change="applyFilters"
          class="bg-slate-900 border border-slate-800 rounded-2xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-emerald-500"
        >
          <option value="">All Stages</option>
          <option value="NEW">New</option>
          <option value="AI_ENGAGED">AI Engaged</option>
          <option value="QUALIFIED">Qualified</option>
          <option value="DEMO_BOOKED">Demo Booked</option>
          <option value="PROPOSAL_SENT">Proposal Sent</option>
          <option value="WON">Won 🏆</option>
          <option value="HUMAN_TAKEOVER">Human Takeover</option>
        </select>

        <select 
          v-model="tempFilter" 
          @change="applyFilters"
          class="bg-slate-900 border border-slate-800 rounded-2xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-emerald-500"
        >
          <option value="">All Temperatures</option>
          <option value="HOT">🔥 Hot</option>
          <option value="WARM">⚡ Warm</option>
          <option value="COLD">❄️ Cold</option>
        </select>
      </div>

      <button 
        @click="exportCsv" 
        class="px-4 py-2.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-slate-300 border border-slate-800 text-xs font-semibold flex items-center gap-2 transition"
      >
        <span>📥 Export CSV</span>
      </button>
    </div>

    <!-- Leads Table -->
    <div class="glass-panel rounded-3xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="border-b border-slate-800/80 bg-slate-900/60 text-slate-400 uppercase tracking-wider font-semibold">
              <th class="p-4 pl-6">Prospect Name</th>
              <th class="p-4">Contact Info</th>
              <th class="p-4">Stage</th>
              <th class="p-4">AI Score</th>
              <th class="p-4">Temperature</th>
              <th class="p-4">Deal Value</th>
              <th class="p-4">AI Status</th>
              <th class="p-4 pr-6 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/40">
            <tr v-for="lead in leads.data" :key="lead.id" class="hover:bg-slate-900/40 transition">
              <td class="p-4 pl-6">
                <div class="flex items-center gap-3">
                  <div class="w-9 h-9 rounded-2xl bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-slate-200">
                    {{ lead.name ? lead.name.charAt(0) : 'W' }}
                  </div>
                  <div>
                    <p class="font-bold text-white">{{ lead.name || 'WhatsApp Contact' }}</p>
                    <p class="text-[11px] text-slate-400">{{ lead.company || 'Inbound Prospect' }}</p>
                  </div>
                </div>
              </td>
              <td class="p-4">
                <p class="font-mono text-slate-200">{{ lead.phone_number }}</p>
                <p class="text-[11px] text-slate-400">{{ lead.email || 'No email' }}</p>
              </td>
              <td class="p-4">
                <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold border', getStatusClass(lead.status)]">
                  {{ lead.status }}
                </span>
              </td>
              <td class="p-4">
                <div class="flex items-center gap-2">
                  <div class="w-16 h-2 bg-slate-800 rounded-full overflow-hidden">
                    <div 
                      class="h-full rounded-full" 
                      :style="{
                        width: `${lead.qualification_score}%`,
                        backgroundColor: lead.qualification_score > 75 ? '#10b981' : (lead.qualification_score > 50 ? '#f59e0b' : '#3b82f6')
                      }"
                    ></div>
                  </div>
                  <span class="font-mono font-bold text-slate-200">{{ lead.qualification_score }}%</span>
                </div>
              </td>
              <td class="p-4">
                <span 
                  :class="[
                    'text-[10px] font-bold px-2.5 py-0.5 rounded-full border',
                    lead.temperature === 'HOT' ? 'bg-rose-500/10 text-rose-400 border-rose-500/20' : (lead.temperature === 'WARM' ? 'bg-amber-500/10 text-amber-400 border-amber-500/20' : 'bg-blue-500/10 text-blue-400 border-blue-500/20')
                  ]"
                >
                  {{ lead.temperature === 'HOT' ? '🔥 Hot' : (lead.temperature === 'WARM' ? '⚡ Warm' : '❄️ Cold') }}
                </span>
              </td>
              <td class="p-4 font-mono font-bold text-emerald-400">
                ${{ Number(lead.deal_value || 0).toLocaleString() }}
              </td>
              <td class="p-4">
                <span 
                  :class="[
                    'text-[10px] font-bold px-2 py-0.5 rounded border',
                    lead.ai_enabled ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20'
                  ]"
                >
                  {{ lead.ai_enabled ? '🤖 AI Active' : '👤 Human Rep' }}
                </span>
              </td>
              <td class="p-4 pr-6 text-right">
                <Link 
                  :href="`/live-chat?conversation_id=${lead.conversation?.id || ''}`"
                  class="px-3 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[11px] font-semibold inline-flex items-center gap-1 transition"
                >
                  Chat 💬
                </Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  leads: Object,
  salesReps: Array,
  filters: Object,
  currencySymbol: String,
});

const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');
const tempFilter = ref(props.filters?.temperature || '');

const applyFilters = () => {
  router.get('/leads', {
    search: search.value,
    status: statusFilter.value,
    temperature: tempFilter.value,
  }, { preserveState: true });
};

const exportCsv = () => {
  alert('Exporting verified qualified WhatsApp leads to CSV...');
};

const getStatusClass = (status) => {
  switch (status) {
    case 'QUALIFIED':
      return 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30';
    case 'DEMO_BOOKED':
      return 'bg-amber-500/10 text-amber-400 border-amber-500/30';
    case 'WON':
      return 'bg-teal-500/10 text-teal-400 border-teal-500/30';
    case 'HUMAN_TAKEOVER':
      return 'bg-rose-500/10 text-rose-400 border-rose-500/30';
    default:
      return 'bg-blue-500/10 text-blue-400 border-blue-500/30';
  }
};
</script>
