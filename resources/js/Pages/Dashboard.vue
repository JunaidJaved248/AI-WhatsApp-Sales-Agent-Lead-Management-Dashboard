<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center gap-3">
        <span>Executive Sales Intelligence</span>
        <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
          24/7 AI Engine
        </span>
      </div>
    </template>

    <!-- Top KPI Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
      <!-- Total Inbound Leads -->
      <div class="glass-panel p-6 rounded-3xl relative overflow-hidden group hover:border-emerald-500/40 transition-all duration-300">
        <div class="absolute -right-4 -top-4 w-24 h-24 bg-emerald-500/10 rounded-full blur-2xl group-hover:scale-125 transition-transform"></div>
        <div class="flex items-center justify-between mb-4">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total WhatsApp Leads</span>
          <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 text-lg">
            💬
          </div>
        </div>
        <div class="flex items-baseline gap-3">
          <span class="text-3xl font-display font-extrabold text-white tracking-tight">{{ kpis.total_leads }}</span>
          <span class="text-xs font-semibold text-emerald-400 flex items-center gap-0.5">
            ↑ +24.8% <span class="text-slate-500 font-normal">this wk</span>
          </span>
        </div>
        <p class="text-xs text-slate-400 mt-2 font-medium">All inbound WhatsApp prospects</p>
      </div>

      <!-- Hot Leads Count -->
      <div class="glass-panel p-6 rounded-3xl relative overflow-hidden group hover:border-rose-500/40 transition-all duration-300">
        <div class="absolute -right-4 -top-4 w-24 h-24 bg-rose-500/10 rounded-full blur-2xl group-hover:scale-125 transition-transform"></div>
        <div class="flex items-center justify-between mb-4">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Hot Qualified Leads</span>
          <div class="w-10 h-10 rounded-2xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-rose-400 text-lg">
            🔥
          </div>
        </div>
        <div class="flex items-baseline gap-3">
          <span class="text-3xl font-display font-extrabold text-white tracking-tight">{{ kpis.hot_leads }}</span>
          <span class="text-xs font-semibold text-rose-400 flex items-center gap-0.5">
            {{ Math.round((kpis.hot_leads / (kpis.total_leads || 1)) * 100) }}% conversion rate
          </span>
        </div>
        <p class="text-xs text-slate-400 mt-2 font-medium">High intent & verified budget</p>
      </div>

      <!-- AI Qualification Rate -->
      <div class="glass-panel p-6 rounded-3xl relative overflow-hidden group hover:border-purple-500/40 transition-all duration-300">
        <div class="absolute -right-4 -top-4 w-24 h-24 bg-purple-500/10 rounded-full blur-2xl group-hover:scale-125 transition-transform"></div>
        <div class="flex items-center justify-between mb-4">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">AI Qualification Rate</span>
          <div class="w-10 h-10 rounded-2xl bg-purple-500/10 border border-purple-500/20 flex items-center justify-center text-purple-400 text-lg">
            ⚡
          </div>
        </div>
        <div class="flex items-baseline gap-3">
          <span class="text-3xl font-display font-extrabold text-white tracking-tight">{{ kpis.qualification_rate }}%</span>
          <span class="text-xs font-semibold text-purple-400">
            Speed: {{ kpis.avg_response_time }}
          </span>
        </div>
        <p class="text-xs text-slate-400 mt-2 font-medium">Autonomous tool qualification</p>
      </div>

      <!-- Total Pipeline Deal Value -->
      <div class="glass-panel p-6 rounded-3xl relative overflow-hidden group hover:border-amber-500/40 transition-all duration-300">
        <div class="absolute -right-4 -top-4 w-24 h-24 bg-amber-500/10 rounded-full blur-2xl group-hover:scale-125 transition-transform"></div>
        <div class="flex items-center justify-between mb-4">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Active Pipeline Value</span>
          <div class="w-10 h-10 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 text-lg">
            💰
          </div>
        </div>
        <div class="flex items-baseline gap-3">
          <span class="text-3xl font-display font-extrabold text-white tracking-tight">
            {{ kpis.currency_symbol }}{{ Number(kpis.total_deal_value).toLocaleString() }}
          </span>
          <span class="text-xs font-semibold text-amber-400">
            {{ kpis.scheduled_demos }} Demos
          </span>
        </div>
        <p class="text-xs text-slate-400 mt-2 font-medium">Sum of all qualified opportunities</p>
      </div>
    </div>

    <!-- Main Section: Funnel & Temperature + Upcoming Demos -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
      <!-- Pipeline Funnel Visualizer (2 Cols) -->
      <div class="lg:col-span-2 glass-panel p-6 lg:p-8 rounded-3xl">
        <div class="flex items-center justify-between mb-6">
          <div>
            <h2 class="text-lg font-display font-bold text-white tracking-tight">WhatsApp Sales Conversion Funnel</h2>
            <p class="text-xs text-slate-400 mt-0.5">Real-time progression from inbound WhatsApp text to closed deal</p>
          </div>
          <Link href="/leads/kanban" class="text-xs font-semibold text-emerald-400 hover:text-emerald-300 flex items-center gap-1">
            Open Kanban Board →
          </Link>
        </div>

        <!-- Funnel Stages -->
        <div class="space-y-4">
          <div v-for="stage in pipeline_stages" :key="stage.stage" class="space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-semibold text-slate-200 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: stage.color }"></span>
                {{ stage.label }}
              </span>
              <div class="flex items-center gap-2">
                <span class="font-bold text-white">{{ stage.count }} leads</span>
                <span class="text-slate-400 font-mono text-[11px]">
                  ({{ Math.round((stage.count / (kpis.total_leads || 1)) * 100) }}%)
                </span>
              </div>
            </div>
            <div class="h-3.5 w-full bg-slate-800/80 rounded-full overflow-hidden p-0.5 border border-slate-700/40">
              <div 
                class="h-full rounded-full transition-all duration-700 ease-out"
                :style="{
                  width: `${Math.max(8, Math.round((stage.count / (kpis.total_leads || 1)) * 100))}%`,
                  background: `linear-gradient(90deg, ${stage.color}cc 0%, ${stage.color} 100%)`
                }"
              ></div>
            </div>
          </div>
        </div>

        <!-- Funnel Summary Footer -->
        <div class="mt-8 pt-6 border-t border-slate-800/60 grid grid-cols-3 gap-4 text-center">
          <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-800/60">
            <p class="text-[11px] text-slate-400 font-medium">Avg Time to Qualify</p>
            <p class="text-base font-bold text-emerald-400 mt-0.5">3.2 Minutes</p>
          </div>
          <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-800/60">
            <p class="text-[11px] text-slate-400 font-medium">Human Takeover Rate</p>
            <p class="text-base font-bold text-purple-400 mt-0.5">{{ kpis.human_takeovers }} Cases ({{ Math.round((kpis.human_takeovers / (kpis.total_leads || 1)) * 100) }}%)</p>
          </div>
          <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-800/60">
            <p class="text-[11px] text-slate-400 font-medium">Deals Won</p>
            <p class="text-base font-bold text-teal-400 mt-0.5">🏆 100% Retained</p>
          </div>
        </div>
      </div>

      <!-- Lead Temperature & Upcoming Demos (1 Col) -->
      <div class="space-y-6">
        <!-- Lead Heat Gauge -->
        <div class="glass-panel p-6 rounded-3xl">
          <h2 class="text-base font-display font-bold text-white tracking-tight mb-1">Lead Temperature Intent</h2>
          <p class="text-xs text-slate-400 mb-4">AI intent segmentation of active pipeline</p>

          <div class="grid grid-cols-3 gap-3 text-center">
            <div class="p-3 rounded-2xl bg-rose-500/10 border border-rose-500/20">
              <span class="text-2xl">🔥</span>
              <p class="text-lg font-bold text-rose-400 mt-1">{{ temperatures.hot }}</p>
              <p class="text-[10px] text-slate-400 font-semibold uppercase">Hot Leads</p>
            </div>
            <div class="p-3 rounded-2xl bg-amber-500/10 border border-amber-500/20">
              <span class="text-2xl">⚡</span>
              <p class="text-lg font-bold text-amber-400 mt-1">{{ temperatures.warm }}</p>
              <p class="text-[10px] text-slate-400 font-semibold uppercase">Warm Leads</p>
            </div>
            <div class="p-3 rounded-2xl bg-blue-500/10 border border-blue-500/20">
              <span class="text-2xl">❄️</span>
              <p class="text-lg font-bold text-blue-400 mt-1">{{ temperatures.cold }}</p>
              <p class="text-[10px] text-slate-400 font-semibold uppercase">Cold Leads</p>
            </div>
          </div>
        </div>

        <!-- Upcoming AI Booked Demos -->
        <div class="glass-panel p-6 rounded-3xl">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-display font-bold text-white tracking-tight flex items-center gap-2">
              <span>📅 Scheduled Demos</span>
            </h2>
            <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-semibold">
              {{ upcoming_appointments.length }} upcoming
            </span>
          </div>

          <div class="space-y-3">
            <div 
              v-for="apt in upcoming_appointments" 
              :key="apt.id"
              class="p-3.5 rounded-2xl bg-slate-900/70 border border-slate-800/80 hover:border-emerald-500/30 transition"
            >
              <div class="flex items-start justify-between">
                <div>
                  <p class="text-xs font-bold text-white">{{ apt.lead?.name || 'Customer' }}</p>
                  <p class="text-[11px] text-slate-400">{{ apt.lead?.company || 'Company' }}</p>
                </div>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-300 border border-amber-500/20">
                  {{ formatDate(apt.start_time) }}
                </span>
              </div>
              <div class="mt-2 flex items-center justify-between text-[11px]">
                <span class="text-slate-400 truncate max-w-[160px]">{{ apt.title }}</span>
                <a 
                  :href="apt.meeting_link || '#'" 
                  target="_blank" 
                  class="text-emerald-400 hover:text-emerald-300 font-semibold flex items-center gap-1"
                >
                  Join Call ↗
                </a>
              </div>
            </div>

            <div v-if="upcoming_appointments.length === 0" class="py-6 text-center text-xs text-slate-400">
              No meetings scheduled yet today.
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom Row: Recent Inbound Leads & Audit Activity Log -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- Recent Active Leads (2 Cols) -->
      <div class="lg:col-span-2 glass-panel p-6 lg:p-8 rounded-3xl">
        <div class="flex items-center justify-between mb-6">
          <div>
            <h2 class="text-lg font-display font-bold text-white tracking-tight">Recent High-Value Inbound Leads</h2>
            <p class="text-xs text-slate-400 mt-0.5">Engaged with autonomous WhatsApp Sales Specialist</p>
          </div>
          <Link href="/live-chat" class="text-xs font-semibold text-emerald-400 hover:text-emerald-300 flex items-center gap-1">
            Open WhatsApp Inbox →
          </Link>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-slate-800/80 text-slate-400 uppercase tracking-wider font-semibold">
                <th class="pb-3">Lead / Company</th>
                <th class="pb-3">Status</th>
                <th class="pb-3">AI Score</th>
                <th class="pb-3">Deal Value</th>
                <th class="pb-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/40">
              <tr v-for="lead in recent_leads" :key="lead.id" class="hover:bg-slate-900/40 transition group">
                <td class="py-3.5 pr-4">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-slate-200">
                      {{ lead.name ? lead.name.charAt(0) : 'W' }}
                    </div>
                    <div>
                      <p class="font-bold text-white">{{ lead.name || 'WhatsApp Contact' }}</p>
                      <p class="text-[11px] text-slate-400">{{ lead.company || lead.phone_number }}</p>
                    </div>
                  </div>
                </td>
                <td class="py-3.5 pr-4">
                  <span 
                    :class="[
                      'px-2.5 py-1 rounded-full text-[10px] font-bold border',
                      getStatusClass(lead.status)
                    ]"
                  >
                    {{ lead.status }}
                  </span>
                </td>
                <td class="py-3.5 pr-4">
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
                <td class="py-3.5 pr-4 font-bold text-emerald-400 font-mono">
                  ${{ Number(lead.deal_value || 0).toLocaleString() }}
                </td>
                <td class="py-3.5 text-right">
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

      <!-- Live Activity Audit Trail (1 Col) -->
      <div class="glass-panel p-6 rounded-3xl">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-base font-display font-bold text-white tracking-tight">AI & CRM Activity Feed</h2>
          <span class="w-2 h-2 rounded-full bg-emerald-400 pulse-glow-green"></span>
        </div>

        <div class="space-y-4 max-h-[380px] overflow-y-auto pr-1">
          <div 
            v-for="act in recent_activities" 
            :key="act.id"
            class="flex items-start gap-3 text-xs"
          >
            <div class="w-7 h-7 rounded-xl bg-slate-800 border border-slate-700/80 flex items-center justify-center shrink-0 mt-0.5">
              <span v-if="act.activity_type === 'ai_qualification'">🤖</span>
              <span v-else-if="act.activity_type === 'meeting_booked'">📅</span>
              <span v-else-if="act.activity_type === 'human_takeover'">👤</span>
              <span v-else-if="act.activity_type === 'stage_change'">📊</span>
              <span v-else>⚡</span>
            </div>
            <div class="min-w-0 flex-1">
              <p class="font-bold text-slate-200 leading-snug truncate">{{ act.title }}</p>
              <p class="text-[11px] text-slate-400 line-clamp-1 mt-0.5">{{ act.description }}</p>
              <span class="text-[10px] text-slate-500 font-mono">{{ formatDate(act.created_at) }}</span>
            </div>
          </div>

          <div v-if="recent_activities.length === 0" class="py-8 text-center text-xs text-slate-400">
            No recent activity recorded yet.
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  kpis: Object,
  pipeline_stages: Array,
  temperatures: Object,
  recent_leads: Array,
  recent_activities: Array,
  upcoming_appointments: Array,
});

const formatDate = (dateStr) => {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ' ' + d.toLocaleDateString([], { month: 'short', day: 'numeric' });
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
    case 'AI_ENGAGED':
      return 'bg-purple-500/10 text-purple-400 border-purple-500/30';
    default:
      return 'bg-blue-500/10 text-blue-400 border-blue-500/30';
  }
};
</script>
