<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center justify-between w-full">
        <div class="flex items-center gap-3">
          <span>Automated Sequences & Broadcast Blasts</span>
          <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
            Drip Automations
          </span>
        </div>

        <button 
          @click="showCampaignModal = true"
          class="px-4 py-2 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald"
        >
          🚀 Launch WhatsApp Broadcast
        </button>
      </div>
    </template>

    <!-- Top Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5 mb-8">
      <div class="glass-panel p-5 rounded-3xl">
        <p class="text-xs font-semibold text-slate-400 uppercase">Active Drip Sequences</p>
        <p class="text-2xl font-bold font-display text-emerald-400 mt-1">{{ stats.active_sequences }} / {{ stats.total_sequences }}</p>
      </div>
      <div class="glass-panel p-5 rounded-3xl">
        <p class="text-xs font-semibold text-slate-400 uppercase">Broadcast Campaigns</p>
        <p class="text-2xl font-bold font-display text-purple-400 mt-1">{{ stats.total_broadcasts }}</p>
      </div>
      <div class="glass-panel p-5 rounded-3xl">
        <p class="text-xs font-semibold text-slate-400 uppercase">Total Prospects Reached</p>
        <p class="text-2xl font-bold font-display text-teal-400 mt-1">{{ Number(stats.total_recipients_reached).toLocaleString() }}</p>
      </div>
      <div class="glass-panel p-5 rounded-3xl">
        <p class="text-xs font-semibold text-slate-400 uppercase">Avg Reply Conversion</p>
        <p class="text-2xl font-bold font-display text-amber-400 mt-1">38.4%</p>
      </div>
    </div>

    <!-- 1. Follow-up Drip Automations -->
    <div class="glass-panel p-6 lg:p-8 rounded-3xl mb-8 space-y-6">
      <div>
        <h2 class="text-base font-bold text-white">Smart Drip & Re-Engagement Triggers</h2>
        <p class="text-xs text-slate-400">Trigger automated personalized WhatsApp messages when leads go idle</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div 
          v-for="seq in sequences" 
          :key="seq.id"
          class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-3"
        >
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-white">{{ seq.name }}</span>
            <button 
              @click="toggleSequence(seq.id)"
              :class="[
                'px-2.5 py-1 rounded-full text-[10px] font-bold border transition',
                seq.is_active ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : 'bg-slate-800 text-slate-400 border-slate-700'
              ]"
            >
              {{ seq.is_active ? 'Active' : 'Paused' }}
            </button>
          </div>

          <p class="text-xs text-slate-300 bg-slate-950 p-3 rounded-xl border border-slate-800 leading-relaxed">
            "{{ seq.message_template }}"
          </p>

          <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1">
            <span>⏱ Delay: {{ seq.delay_minutes }} minutes</span>
            <span class="font-mono text-emerald-400">{{ seq.execution_count }} sent</span>
          </div>
        </div>
      </div>
    </div>

    <!-- 2. Broadcast Campaigns History -->
    <div class="glass-panel p-6 lg:p-8 rounded-3xl space-y-6">
      <div>
        <h2 class="text-base font-bold text-white">WhatsApp Broadcast Outbound History</h2>
        <p class="text-xs text-slate-400">Targeted segment messages sent through WhatsApp Cloud API</p>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="border-b border-slate-800 text-slate-400 uppercase font-semibold">
              <th class="pb-3">Campaign Name</th>
              <th class="pb-3">Target Segment</th>
              <th class="pb-3">Status</th>
              <th class="pb-3">Recipients</th>
              <th class="pb-3">Delivery Rate</th>
              <th class="pb-3">Replies</th>
              <th class="pb-3 text-right">Date</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/50">
            <tr v-for="c in campaigns" :key="c.id" class="hover:bg-slate-900/40 transition">
              <td class="py-3.5 font-bold text-white">{{ c.name }}</td>
              <td class="py-3.5">
                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 font-mono text-[10px]">{{ c.target_segment }}</span>
              </td>
              <td class="py-3.5">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                  {{ c.status }}
                </span>
              </td>
              <td class="py-3.5 font-mono text-slate-200">{{ c.total_recipients }}</td>
              <td class="py-3.5 font-mono text-emerald-400">
                {{ Math.round((c.delivered_count / (c.total_recipients || 1)) * 100) }}%
              </td>
              <td class="py-3.5 font-mono text-amber-400 font-bold">
                {{ c.replied_count }} ({{ Math.round((c.replied_count / (c.total_recipients || 1)) * 100) }}%)
              </td>
              <td class="py-3.5 text-right text-slate-400 font-mono">
                {{ formatDate(c.created_at) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Broadcast Modal -->
    <div v-if="showCampaignModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
      <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
          <h3 class="text-base font-bold text-white">Create WhatsApp Broadcast</h3>
          <button @click="showCampaignModal = false" class="text-slate-400 hover:text-white">✕</button>
        </div>

        <form @submit.prevent="launchBroadcast" class="space-y-3">
          <div>
            <label class="text-slate-300 block mb-1">Campaign Name</label>
            <input v-model="campaignForm.name" required type="text" placeholder="e.g. Q3 VIP Promo" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" />
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Target Audience</label>
            <select v-model="campaignForm.target_segment" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white">
              <option value="all_leads">All Inbound Leads</option>
              <option value="hot_leads">🔥 Hot Leads Only</option>
              <option value="qualified">Qualified Opportunities</option>
              <option value="demo_booked">Demo Booked Leads</option>
            </select>
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Broadcast Message Body</label>
            <textarea v-model="campaignForm.message_body" required rows="4" placeholder="Type message to broadcast to selected segment..." class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white"></textarea>
          </div>

          <div class="pt-3 flex gap-3">
            <button type="button" @click="showCampaignModal = false" class="flex-1 py-2.5 rounded-xl bg-slate-800 text-slate-300 font-semibold">Cancel</button>
            <button type="submit" class="flex-1 py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold">Launch Blast 🚀</button>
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
  sequences: Array,
  campaigns: Array,
  stats: Object,
});

const showCampaignModal = ref(false);

const campaignForm = ref({
  name: '',
  target_segment: 'hot_leads',
  message_body: '',
});

const toggleSequence = (id) => {
  router.post(`/sequences/${id}/toggle`);
};

const launchBroadcast = () => {
  router.post('/sequences/campaign', campaignForm.value, {
    onSuccess: () => { showCampaignModal.value = false; }
  });
};

const formatDate = (dateStr) => {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleDateString([], { month: 'short', day: 'numeric' });
};
</script>
