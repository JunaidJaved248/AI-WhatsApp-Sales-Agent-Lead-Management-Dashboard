<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center gap-3">
        <span>WhatsApp Live Inbox & AI Copilot</span>
        <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
          Two-Way Live Stream
        </span>
      </div>
    </template>

    <div class="h-[calc(100vh-140px)] flex gap-4 overflow-hidden">
      <!-- 1. Left Column: Conversation Filter & Contact List -->
      <div class="w-80 lg:w-96 glass-panel rounded-3xl flex flex-col shrink-0 overflow-hidden">
        <!-- Search & Filter Tabs -->
        <div class="p-4 border-b border-slate-800/80 space-y-3">
          <div class="relative">
            <input 
              v-model="searchQuery" 
              type="text" 
              placeholder="Search leads or phone..." 
              class="w-full bg-slate-900/90 border border-slate-800 rounded-2xl py-2 pl-9 pr-3 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500/50"
            />
            <svg class="w-4 h-4 text-slate-500 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          </div>

          <!-- Filter Pills -->
          <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            <button 
              v-for="tab in filterTabs" 
              :key="tab.id"
              @click="setFilter(tab.id)"
              :class="[
                'px-3 py-1 rounded-xl text-[11px] font-semibold whitespace-nowrap transition border',
                currentFilter === tab.id
                  ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'
                  : 'bg-slate-900/60 text-slate-400 border-slate-800 hover:text-slate-200'
              ]"
            >
              {{ tab.label }}
            </button>
          </div>
        </div>

        <!-- Conversations Stream -->
        <div class="flex-1 overflow-y-auto divide-y divide-slate-800/40">
          <div 
            v-for="conv in filteredConversations" 
            :key="conv.id"
            @click="selectConversation(conv)"
            :class="[
              'p-4 transition cursor-pointer flex items-start gap-3 relative',
              activeConversation?.id === conv.id 
                ? 'bg-slate-800/80 border-l-4 border-emerald-500' 
                : 'hover:bg-slate-900/50'
            ]"
          >
            <!-- Avatar with Temperature Indicator -->
            <div class="relative shrink-0">
              <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-slate-800 to-slate-700 border border-slate-600 flex items-center justify-center font-bold text-white text-sm">
                {{ conv.lead?.name ? conv.lead.name.charAt(0) : 'W' }}
              </div>
              <span 
                v-if="conv.lead?.temperature === 'HOT'"
                class="absolute -bottom-1 -right-1 text-xs"
                title="Hot Lead 🔥"
              >🔥</span>
              <span 
                v-else-if="conv.lead?.temperature === 'WARM'"
                class="absolute -bottom-1 -right-1 text-xs"
                title="Warm Lead ⚡"
              >⚡</span>
            </div>

            <!-- Content preview -->
            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-white truncate">{{ conv.lead?.name || conv.lead?.phone_number }}</p>
                <span class="text-[10px] text-slate-400 font-mono">{{ formatTime(conv.last_message_at) }}</span>
              </div>
              <p class="text-[11px] text-slate-400 truncate mt-0.5">{{ conv.lead?.company || 'Inbound Prospect' }}</p>
              
              <div class="flex items-center justify-between mt-2">
                <p class="text-[11px] text-slate-400 truncate max-w-[170px]">
                  <span v-if="conv.last_sender_type === 'ai_agent'" class="text-emerald-400 font-semibold">AI: </span>
                  <span v-else-if="conv.last_sender_type === 'human_agent'" class="text-indigo-400 font-semibold">You: </span>
                  {{ conv.last_message_preview }}
                </p>

                <!-- AI Mode Pill -->
                <span 
                  :class="[
                    'text-[9px] font-bold px-1.5 py-0.5 rounded border',
                    conv.is_ai_handled 
                      ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' 
                      : 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20'
                  ]"
                >
                  {{ conv.is_ai_handled ? 'AI Auto' : 'Human' }}
                </span>
              </div>
            </div>
          </div>

          <div v-if="filteredConversations.length === 0" class="p-8 text-center text-xs text-slate-500">
            No active conversations matching filter.
          </div>
        </div>
      </div>

      <!-- 2. Center Column: Chat Stream & Message Center -->
      <div class="flex-1 glass-panel rounded-3xl flex flex-col overflow-hidden min-w-0">
        <!-- Top Chat Header -->
        <div v-if="activeConversation" class="p-4 border-b border-slate-800/80 flex items-center justify-between bg-slate-900/80">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center font-bold text-emerald-400">
              {{ activeConversation.lead?.name ? activeConversation.lead.name.charAt(0) : 'W' }}
            </div>
            <div>
              <div class="flex items-center gap-2">
                <span class="text-sm font-bold text-white">{{ activeConversation.lead?.name || 'WhatsApp Contact' }}</span>
                <span class="text-xs font-mono text-slate-400">({{ activeConversation.lead?.phone_number }})</span>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold border', getStatusClass(activeConversation.lead?.status)]">
                  {{ activeConversation.lead?.status }}
                </span>
              </div>
              <p class="text-xs text-slate-400">{{ activeConversation.lead?.company || 'Company' }} • Score: <strong class="text-emerald-400">{{ activeConversation.lead?.qualification_score }}%</strong></p>
            </div>
          </div>

          <!-- AI Auto-Pilot vs Human Takeover Toggle Button -->
          <div class="flex items-center gap-3">
            <button 
              @click="toggleAiMode"
              :class="[
                'px-4 py-2 rounded-2xl text-xs font-bold transition flex items-center gap-2 border shadow-sm',
                activeConversation.is_ai_handled
                  ? 'bg-slate-800 text-amber-300 border-amber-500/30 hover:bg-slate-700'
                  : 'bg-emerald-500 text-slate-950 border-emerald-400 hover:bg-emerald-400 font-extrabold'
              ]"
            >
              <span v-if="activeConversation.is_ai_handled">👤 Take Over from AI</span>
              <span v-else>🤖 Resume AI Auto-Pilot</span>
            </button>

            <button 
              @click="summarizeChat"
              class="px-3 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold flex items-center gap-1.5 transition"
              title="Generate AI Executive Summary"
            >
              <span>⚡ Summarize</span>
            </button>
          </div>
        </div>

        <!-- AI Copilot Suggestion Bar (Available when Rep is chatting) -->
        <div v-if="activeConversation && copilotSuggestions.length > 0" class="px-4 py-2.5 bg-gradient-to-r from-indigo-950/40 to-slate-900 border-b border-indigo-500/20 flex items-center gap-2 overflow-x-auto">
          <span class="text-[11px] font-bold text-indigo-400 shrink-0 flex items-center gap-1">
            <span>✨ AI Suggestions:</span>
          </span>
          <div class="flex items-center gap-2">
            <button 
              v-for="(sug, idx) in copilotSuggestions" 
              :key="idx"
              @click="applySuggestion(sug.text)"
              class="px-3 py-1 rounded-xl bg-indigo-500/10 hover:bg-indigo-500/20 border border-indigo-500/30 text-indigo-200 text-[11px] font-medium transition whitespace-nowrap flex items-center gap-1.5"
            >
              <span>{{ sug.title }}</span>
            </button>
          </div>
        </div>

        <!-- Messages Chat Stream -->
        <div ref="chatContainer" class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-950/60">
          <div v-if="!activeConversation" class="h-full flex flex-col items-center justify-center text-center p-8">
            <div class="w-16 h-16 rounded-3xl bg-slate-900 border border-slate-800 flex items-center justify-center text-3xl mb-4">
              💬
            </div>
            <h3 class="text-base font-bold text-white">Select a WhatsApp Conversation</h3>
            <p class="text-xs text-slate-400 mt-1 max-w-sm">Choose an active lead from the left pane to monitor autonomous selling or take over live messaging.</p>
          </div>

          <template v-else>
            <!-- AI Summary Card if generated -->
            <div v-if="chatSummary" class="p-4 rounded-2xl bg-indigo-950/60 border border-indigo-500/30 text-indigo-200 text-xs space-y-1 relative">
              <button @click="chatSummary = ''" class="absolute top-2 right-2 text-indigo-400 hover:text-white">✕</button>
              <p class="font-bold text-indigo-300 flex items-center gap-1.5">
                <span>🤖 AI Executive Conversation Summary</span>
              </p>
              <div class="whitespace-pre-line text-[11px] mt-1">{{ chatSummary }}</div>
            </div>

            <!-- Message items -->
            <div 
              v-for="msg in activeMessages" 
              :key="msg.id"
              :class="[
                'flex flex-col max-w-[80%] rounded-2xl p-4 text-xs shadow-md transition-all',
                msg.sender_type === 'lead' 
                  ? 'mr-auto chat-bubble-lead text-slate-200' 
                  : (msg.sender_type === 'ai_agent' ? 'ml-auto chat-bubble-ai text-emerald-100' : 'ml-auto chat-bubble-human text-indigo-100')
              ]"
            >
              <!-- Sender label & tool badge -->
              <div class="flex items-center justify-between gap-3 mb-1.5 text-[10px] font-bold">
                <span :class="msg.sender_type === 'lead' ? 'text-slate-400' : (msg.sender_type === 'ai_agent' ? 'text-emerald-300' : 'text-indigo-300')">
                  {{ msg.sender_name || (msg.sender_type === 'lead' ? 'Customer' : 'Sophia AI') }}
                </span>
                <span class="text-slate-400 font-mono">{{ formatTime(msg.created_at) }}</span>
              </div>

              <!-- Message Body -->
              <div class="whitespace-pre-wrap leading-relaxed">{{ msg.content }}</div>

              <!-- Tool Invocation Tag (if AI executed qualification / appointment) -->
              <div v-if="msg.tool_calls && msg.tool_calls.length > 0" class="mt-2.5 pt-2 border-t border-emerald-400/20 flex flex-wrap gap-1.5">
                <span 
                  v-for="(tc, i) in msg.tool_calls" 
                  :key="i"
                  class="px-2 py-0.5 rounded bg-emerald-950/80 text-emerald-300 border border-emerald-500/30 text-[9px] font-mono font-semibold"
                >
                  ⚡ Tool: {{ tc.tool || tc.name }}
                </span>
              </div>

              <!-- Delivery Status (double blue ticks) -->
              <div v-if="msg.sender_type !== 'lead'" class="mt-1 flex items-center justify-end text-[10px] text-emerald-300 gap-1 font-mono">
                <span>✓✓ Read</span>
              </div>
            </div>
          </template>
        </div>

        <!-- Chat Input Bar -->
        <div v-if="activeConversation" class="p-4 border-t border-slate-800/80 bg-slate-900/90">
          <form @submit.prevent="sendManualMessage" class="flex items-center gap-3">
            <input 
              v-model="newMessageText" 
              type="text" 
              placeholder="Type message to lead on WhatsApp (Human Agent reply)..." 
              class="flex-1 bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500"
            />
            <button 
              type="submit" 
              :disabled="!newMessageText.trim() || isSending"
              class="px-5 py-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald disabled:opacity-50 transition flex items-center gap-1.5"
            >
              <span>Send ↗</span>
            </button>
          </form>
        </div>
      </div>

      <!-- 3. Right Column: Lead Intelligence & Quick CRM Panel -->
      <div v-if="activeConversation" class="w-80 glass-panel rounded-3xl p-5 flex flex-col shrink-0 overflow-y-auto space-y-6">
        <div>
          <h3 class="text-sm font-display font-bold text-white tracking-tight">Lead Intelligence Card</h3>
          <p class="text-xs text-slate-400">Live AI qualification metrics</p>
        </div>

        <!-- Qualification Score Gauge -->
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800/80 text-center">
          <div class="inline-flex items-center justify-center w-20 h-20 rounded-full border-4 border-emerald-500/30 bg-emerald-500/10 mb-2">
            <span class="text-2xl font-bold font-display text-emerald-400">{{ activeConversation.lead?.qualification_score }}%</span>
          </div>
          <p class="text-xs font-bold text-white">Qualification Score</p>
          <div class="mt-2 flex justify-center">
            <span 
              :class="[
                'px-3 py-1 rounded-full text-xs font-bold border',
                activeConversation.lead?.temperature === 'HOT' ? 'bg-rose-500/10 text-rose-400 border-rose-500/30' : 'bg-amber-500/10 text-amber-400 border-amber-500/30'
              ]"
            >
              {{ activeConversation.lead?.temperature === 'HOT' ? '🔥 Hot Opportunity' : '⚡ Warm Prospect' }}
            </span>
          </div>
        </div>

        <!-- Discovered Deal Parameters -->
        <div class="space-y-3 text-xs">
          <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-800 flex justify-between items-center">
            <span class="text-slate-400">Estimated Budget</span>
            <span class="font-bold text-emerald-400">{{ activeConversation.lead?.estimated_budget || 'In Discovery' }}</span>
          </div>
          <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-800 flex justify-between items-center">
            <span class="text-slate-400">Buying Timeline</span>
            <span class="font-bold text-slate-200">{{ activeConversation.lead?.timeline || 'Immediate' }}</span>
          </div>
          <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-800 flex justify-between items-center">
            <span class="text-slate-400">Decision Maker</span>
            <span class="font-bold text-teal-400">✓ Confirmed</span>
          </div>
        </div>

        <!-- Pain Points / Notes -->
        <div class="space-y-1.5">
          <span class="text-xs font-bold text-slate-300">Identified Pain Points</span>
          <div class="p-3 rounded-2xl bg-slate-900/80 border border-slate-800 text-xs text-slate-400 leading-relaxed">
            {{ activeConversation.lead?.pain_points || 'Automating 24/7 WhatsApp response time and lead scoring.' }}
          </div>
        </div>

        <!-- Scheduled Demo info -->
        <div v-if="activeConversation.lead?.appointments && activeConversation.lead.appointments.length > 0" class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-xs space-y-2">
          <p class="font-bold text-amber-300 flex items-center gap-1.5">
            <span>📅 Scheduled Product Demo</span>
          </p>
          <p class="text-slate-300">{{ formatDate(activeConversation.lead.appointments[0].start_time) }}</p>
          <a 
            :href="activeConversation.lead.appointments[0].meeting_link || '#'" 
            target="_blank" 
            class="w-full py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 font-bold text-center block transition"
          >
            Launch Meeting Call ↗
          </a>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, nextTick, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  conversations: Array,
  activeConversation: Object,
  activeMessages: Array,
  currentFilter: String,
  products: Array,
});

const searchQuery = ref('');
const newMessageText = ref('');
const isSending = ref(false);
const chatContainer = ref(null);
const copilotSuggestions = ref([]);
const chatSummary = ref('');

const filterTabs = [
  { id: 'all', label: 'All Inbound' },
  { id: 'ai_active', label: '🤖 AI Selling' },
  { id: 'human_waiting', label: '👤 Human Takeover' },
  { id: 'hot', label: '🔥 Hot Buyers' },
];

const filteredConversations = computed(() => {
  if (!searchQuery.value) return props.conversations;
  const q = searchQuery.value.toLowerCase();
  return props.conversations.filter(c => 
    (c.lead?.name && c.lead.name.toLowerCase().includes(q)) ||
    (c.lead?.phone_number && c.lead.phone_number.includes(q)) ||
    (c.lead?.company && c.lead.company.toLowerCase().includes(q))
  );
});

const selectConversation = (conv) => {
  router.get('/live-chat', { 
    filter: props.currentFilter, 
    conversation_id: conv.id 
  }, { preserveState: true });
};

const setFilter = (filterId) => {
  router.get('/live-chat', { filter: filterId }, { preserveState: true });
};

const sendManualMessage = async () => {
  if (!newMessageText.value.trim() || isSending.value) return;

  isSending.value = true;
  const textToSend = newMessageText.value;
  newMessageText.value = '';

  try {
    const res = await axios.post('/api/v1/chat/send', {
      conversation_id: props.activeConversation.id,
      content: textToSend,
    });

    if (res.data.success) {
      props.activeMessages.push(res.data.message);
      scrollToBottom();
    }
  } catch (err) {
    console.error('Error sending message:', err);
  } finally {
    isSending.value = false;
  }
};

const toggleAiMode = async () => {
  if (!props.activeConversation?.lead) return;
  const newAiState = !props.activeConversation.is_ai_handled;

  try {
    const res = await axios.post('/api/v1/chat/toggle-ai', {
      lead_id: props.activeConversation.lead.id,
      ai_enabled: newAiState,
    });

    if (res.data.success) {
      props.activeConversation.is_ai_handled = newAiState;
      if (!newAiState) {
        // Load Copilot suggestions when taking over
        loadCopilotSuggestions();
      }
    }
  } catch (err) {
    console.error('Error toggling AI:', err);
  }
};

const loadCopilotSuggestions = async () => {
  if (!props.activeConversation) return;
  try {
    const res = await axios.post('/api/v1/chat/suggest-replies', {
      conversation_id: props.activeConversation.id,
    });
    if (res.data.success) {
      copilotSuggestions.value = res.data.suggestions;
    }
  } catch (err) {
    console.error(err);
  }
};

const applySuggestion = (text) => {
  newMessageText.value = text;
};

const summarizeChat = async () => {
  if (!props.activeConversation) return;
  try {
    const res = await axios.post('/api/v1/chat/summarize', {
      conversation_id: props.activeConversation.id,
    });
    if (res.data.success) {
      chatSummary.value = res.data.summary;
    }
  } catch (err) {
    console.error(err);
  }
};

const scrollToBottom = () => {
  nextTick(() => {
    if (chatContainer.value) {
      chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
    }
  });
};

const formatTime = (ts) => {
  if (!ts) return '';
  const d = new Date(ts);
  return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

const formatDate = (dateStr) => {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleDateString([], { month: 'short', day: 'numeric', year: 'numeric' }) + ' at ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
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

onMounted(() => {
  scrollToBottom();
  loadCopilotSuggestions();
});
</script>
