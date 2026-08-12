<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center justify-between w-full">
        <div class="flex items-center gap-3">
          <span>Sales Pipeline (Kanban)</span>
          <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
            Drag & Drop Pipeline
          </span>
        </div>

        <div class="flex items-center gap-3">
          <button 
            @click="showAddLeadModal = true"
            class="px-4 py-2 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald flex items-center gap-1.5 transition"
          >
            <span>+ Add Lead</span>
          </button>
        </div>
      </div>
    </template>

    <!-- Kanban Board Container -->
    <div class="flex gap-4 overflow-x-auto pb-6 min-h-[calc(100vh-170px)]">
      <div 
        v-for="stage in stages" 
        :key="stage.id"
        class="w-80 shrink-0 flex flex-col glass-panel rounded-3xl p-4 bg-slate-900/60 border border-slate-800/80"
        @dragover.prevent
        @drop="handleDrop($event, stage.id)"
      >
        <!-- Stage Header -->
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-800/60">
          <div class="flex items-center gap-2">
            <span :class="['text-xs font-bold px-2.5 py-1 rounded-full border', stage.badgeColor]">
              {{ stage.title }}
            </span>
            <span class="text-xs font-bold text-slate-400">
              {{ (groupedLeads[stage.id] || []).length }}
            </span>
          </div>
          <span class="text-xs font-mono font-bold text-emerald-400">
            ${{ getStageTotalValue(stage.id) }}
          </span>
        </div>

        <!-- Cards List -->
        <div class="flex-1 overflow-y-auto space-y-3 pr-1 min-h-[150px]">
          <div 
            v-for="lead in (groupedLeads[stage.id] || [])" 
            :key="lead.id"
            draggable="true"
            @dragstart="handleDragStart($event, lead)"
            @click="openLeadModal(lead)"
            class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 hover:border-emerald-500/40 hover:bg-slate-800/90 transition-all duration-200 cursor-grab active:cursor-grabbing shadow-sm hover:shadow-glow-emerald group"
          >
            <!-- Top Badges -->
            <div class="flex items-center justify-between mb-2">
              <span 
                :class="[
                  'text-[10px] font-bold px-2 py-0.5 rounded-full border',
                  lead.temperature === 'HOT' ? 'bg-rose-500/10 text-rose-400 border-rose-500/20' : (lead.temperature === 'WARM' ? 'bg-amber-500/10 text-amber-400 border-amber-500/20' : 'bg-blue-500/10 text-blue-400 border-blue-500/20')
                ]"
              >
                {{ lead.temperature === 'HOT' ? '🔥 Hot' : (lead.temperature === 'WARM' ? '⚡ Warm' : '❄️ Cold') }}
              </span>
              <span class="text-xs font-mono font-bold text-emerald-400">
                ${{ Number(lead.deal_value || 0).toLocaleString() }}
              </span>
            </div>

            <!-- Lead Name & Company -->
            <h4 class="font-bold text-white text-xs group-hover:text-emerald-300 transition-colors truncate">
              {{ lead.name || lead.phone_number }}
            </h4>
            <p class="text-[11px] text-slate-400 truncate mt-0.5">
              {{ lead.company || 'Inbound Prospect' }}
            </p>

            <!-- AI Qualification Score Bar -->
            <div class="mt-3 pt-2.5 border-t border-slate-800/80">
              <div class="flex items-center justify-between text-[10px] text-slate-400 mb-1">
                <span>AI Score</span>
                <span class="font-mono font-bold text-slate-200">{{ lead.qualification_score }}%</span>
              </div>
              <div class="w-full h-1.5 bg-slate-800 rounded-full overflow-hidden">
                <div 
                  class="h-full rounded-full" 
                  :style="{
                    width: `${lead.qualification_score}%`,
                    backgroundColor: lead.qualification_score > 75 ? '#10b981' : (lead.qualification_score > 50 ? '#f59e0b' : '#3b82f6')
                  }"
                ></div>
              </div>
            </div>

            <!-- Bottom info: Assigned Rep & Chat icon -->
            <div class="mt-3 flex items-center justify-between pt-2 text-[10px] text-slate-400">
              <span class="flex items-center gap-1">
                <span>💬</span> {{ lead.phone_number }}
              </span>
              <div v-if="lead.assigned_user" class="w-5 h-5 rounded-full bg-slate-700 overflow-hidden" :title="lead.assigned_user.name">
                <img :src="lead.assigned_user.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100'" class="w-full h-full object-cover" />
              </div>
            </div>
          </div>

          <div v-if="(groupedLeads[stage.id] || []).length === 0" class="h-28 border border-dashed border-slate-800 rounded-2xl flex items-center justify-center text-xs text-slate-600">
            Drop leads here
          </div>
        </div>
      </div>
    </div>

    <!-- Lead Profile Modal / Drawer -->
    <div v-if="selectedLead" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex justify-end">
      <div class="w-full max-w-xl bg-slate-900 border-l border-slate-800 h-full overflow-y-auto p-6 flex flex-col space-y-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center font-bold text-emerald-400 text-lg">
              {{ selectedLead.name ? selectedLead.name.charAt(0) : 'W' }}
            </div>
            <div>
              <h3 class="text-base font-bold text-white">{{ selectedLead.name || 'Lead Details' }}</h3>
              <p class="text-xs text-slate-400">{{ selectedLead.company || selectedLead.phone_number }}</p>
            </div>
          </div>
          <button @click="selectedLead = null" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800">
            ✕
          </button>
        </div>

        <!-- Key Metrics Cards -->
        <div class="grid grid-cols-3 gap-3 text-center">
          <div class="p-3 rounded-2xl bg-slate-950 border border-slate-800">
            <p class="text-[10px] text-slate-400 uppercase font-semibold">AI Score</p>
            <p class="text-lg font-bold text-emerald-400 mt-0.5">{{ selectedLead.qualification_score }}%</p>
          </div>
          <div class="p-3 rounded-2xl bg-slate-950 border border-slate-800">
            <p class="text-[10px] text-slate-400 uppercase font-semibold">Temperature</p>
            <p class="text-sm font-bold text-rose-400 mt-1">{{ selectedLead.temperature }}</p>
          </div>
          <div class="p-3 rounded-2xl bg-slate-950 border border-slate-800">
            <p class="text-[10px] text-slate-400 uppercase font-semibold">Deal Value</p>
            <p class="text-lg font-bold text-amber-400 font-mono mt-0.5">${{ Number(selectedLead.deal_value || 0).toLocaleString() }}</p>
          </div>
        </div>

        <!-- Stage Selector -->
        <div class="space-y-2">
          <label class="text-xs font-bold text-slate-300">Pipeline Stage</label>
          <select 
            v-model="selectedLead.status" 
            @change="updateLeadStage(selectedLead.status)"
            class="w-full bg-slate-950 border border-slate-700 rounded-xl p-2.5 text-xs text-white"
          >
            <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.title }}</option>
          </select>
        </div>

        <!-- Contact & Discovery Info -->
        <div class="space-y-3 text-xs bg-slate-950/70 p-4 rounded-2xl border border-slate-800">
          <div class="flex justify-between py-1 border-b border-slate-800/60">
            <span class="text-slate-400">WhatsApp Phone</span>
            <span class="font-mono text-slate-200">{{ selectedLead.phone_number }}</span>
          </div>
          <div class="flex justify-between py-1 border-b border-slate-800/60">
            <span class="text-slate-400">Work Email</span>
            <span class="text-slate-200">{{ selectedLead.email || 'Not provided' }}</span>
          </div>
          <div class="flex justify-between py-1 border-b border-slate-800/60">
            <span class="text-slate-400">Estimated Budget</span>
            <span class="font-bold text-emerald-400">{{ selectedLead.estimated_budget || 'Discovered by AI' }}</span>
          </div>
          <div class="flex justify-between py-1">
            <span class="text-slate-400">Timeline</span>
            <span class="text-slate-200">{{ selectedLead.timeline || 'Immediate' }}</span>
          </div>
        </div>

        <!-- Pain Points -->
        <div class="space-y-1">
          <label class="text-xs font-bold text-slate-300">AI Discovered Pain Points</label>
          <div class="p-3 bg-slate-950 rounded-2xl border border-slate-800 text-xs text-slate-400">
            {{ selectedLead.pain_points || 'Automating sales conversion and handling customer inquiries.' }}
          </div>
        </div>

        <!-- Action Button: Jump to Live Chat -->
        <div class="pt-4">
          <Link 
            :href="`/live-chat?conversation_id=${selectedLead.conversation?.id || ''}`"
            class="w-full py-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald flex items-center justify-center gap-2 transition"
          >
            <span>Open WhatsApp Chat 💬</span>
          </Link>
        </div>
      </div>
    </div>

    <!-- Add Lead Modal -->
    <div v-if="showAddLeadModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
      <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
          <h3 class="text-base font-bold text-white">Add Inbound Prospect</h3>
          <button @click="showAddLeadModal = false" class="text-slate-400 hover:text-white">✕</button>
        </div>

        <form @submit.prevent="createNewLead" class="space-y-3 text-xs">
          <div>
            <label class="text-slate-300 block mb-1">Full Name</label>
            <input v-model="newLeadForm.name" required type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" placeholder="John Doe" />
          </div>
          <div>
            <label class="text-slate-300 block mb-1">WhatsApp Phone (with country code)</label>
            <input v-model="newLeadForm.phone_number" required type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" placeholder="+15550192834" />
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Company Name</label>
            <input v-model="newLeadForm.company" type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" placeholder="Acme Corp" />
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Estimated Deal Value ($)</label>
            <input v-model="newLeadForm.deal_value" type="number" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" placeholder="2500" />
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Initial Stage</label>
            <select v-model="newLeadForm.status" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white">
              <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.title }}</option>
            </select>
          </div>

          <div class="pt-3 flex gap-3">
            <button type="button" @click="showAddLeadModal = false" class="flex-1 py-2.5 rounded-xl bg-slate-800 text-slate-300 font-semibold">Cancel</button>
            <button type="submit" class="flex-1 py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold">Save Lead</button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  stages: Array,
  groupedLeads: Object,
  salesReps: Array,
  filters: Object,
  currencySymbol: String,
});

const selectedLead = ref(null);
const draggedLead = ref(null);
const showAddLeadModal = ref(false);

const newLeadForm = ref({
  name: '',
  phone_number: '',
  company: '',
  deal_value: 1500,
  status: 'NEW',
});

const getStageTotalValue = (stageId) => {
  const leads = props.groupedLeads[stageId] || [];
  const total = leads.reduce((sum, l) => sum + Number(l.deal_value || 0), 0);
  return total.toLocaleString();
};

const handleDragStart = (event, lead) => {
  draggedLead.value = lead;
  event.dataTransfer.effectAllowed = 'move';
};

const handleDrop = async (event, newStageId) => {
  if (!draggedLead.value) return;

  const lead = draggedLead.value;
  const oldStageId = lead.status;

  if (oldStageId === newStageId) return;

  // Optimistic UI update
  const sourceList = props.groupedLeads[oldStageId] || [];
  const targetList = props.groupedLeads[newStageId] || [];

  const index = sourceList.findIndex(l => l.id === lead.id);
  if (index !== -1) {
    sourceList.splice(index, 1);
    lead.status = newStageId;
    targetList.push(lead);
  }

  draggedLead.value = null;

  try {
    await axios.post(`/leads/${lead.id}/status`, { status: newStageId });
  } catch (err) {
    console.error('Error moving lead stage:', err);
    router.reload();
  }
};

const openLeadModal = (lead) => {
  selectedLead.value = lead;
};

const updateLeadStage = async (newStage) => {
  if (!selectedLead.value) return;
  try {
    await axios.post(`/leads/${selectedLead.value.id}/status`, { status: newStage });
    router.reload({ preserveState: true });
  } catch (err) {
    console.error(err);
  }
};

const createNewLead = () => {
  router.post('/leads', newLeadForm.value, {
    onSuccess: () => {
      showAddLeadModal.value = false;
      newLeadForm.value = { name: '', phone_number: '', company: '', deal_value: 1500, status: 'NEW' };
    }
  });
};
</script>
