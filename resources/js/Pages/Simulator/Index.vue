<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center justify-between w-full">
        <div class="flex items-center gap-3">
          <span>AI WhatsApp Sandbox & Thought Inspector</span>
          <span class="text-xs px-2.5 py-1 rounded-full bg-teal-500/10 text-teal-400 border border-teal-500/20 font-medium">
            Virtual Phone & Live Debugger
          </span>
        </div>

        <button 
          @click="resetSandbox" 
          :disabled="isResetting"
          class="px-3.5 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition border border-slate-700"
        >
          <span>🔄 Reset Sandbox Session</span>
        </button>
      </div>
    </template>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
      <!-- 1. Left: Virtual WhatsApp Smartphone Mockup (5 Cols) -->
      <div class="lg:col-span-5 flex justify-center">
        <!-- Phone Frame -->
        <div class="w-[380px] h-[680px] bg-slate-900 rounded-[48px] p-3 border-[6px] border-slate-800 shadow-2xl relative flex flex-col overflow-hidden">
          <!-- Phone Speaker & Camera Notch -->
          <div class="absolute top-0 left-1/2 -translate-x-1/2 w-36 h-5 bg-slate-800 rounded-b-2xl z-30 flex items-center justify-center">
            <div class="w-10 h-1.5 bg-slate-700 rounded-full"></div>
          </div>

          <!-- WhatsApp Screen Interior -->
          <div class="w-full h-full bg-[#0b141a] rounded-[36px] overflow-hidden flex flex-col text-slate-100 relative">
            <!-- WhatsApp Top Header Bar -->
            <div class="bg-[#202c33] pt-6 pb-3 px-4 flex items-center justify-between border-b border-slate-800 shrink-0 z-20">
              <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-600 flex items-center justify-center font-bold text-white text-sm shadow">
                  🤖
                </div>
                <div>
                  <div class="text-xs font-bold text-white flex items-center gap-1.5">
                    <span>Sophia (Sales AI)</span>
                    <span class="text-[10px] text-emerald-400">✓</span>
                  </div>
                  <div class="text-[10px] text-emerald-400 font-medium">online • 24/7 AI Agent</div>
                </div>
              </div>
              <div class="flex items-center gap-3 text-slate-400 text-sm">
                <span>📹</span>
                <span>📞</span>
              </div>
            </div>

            <!-- WhatsApp Wallpaper & Message Stream -->
            <div ref="phoneMessagesContainer" class="flex-1 overflow-y-auto p-4 space-y-3 bg-[#0b141a]">
              <div class="text-center my-2">
                <span class="text-[10px] bg-[#182229] text-slate-400 px-3 py-1 rounded-lg">
                  🔒 Messages are end-to-end encrypted with AI Sales Agent.
                </span>
              </div>

              <!-- Messages List -->
              <div 
                v-for="msg in sandboxMessages" 
                :key="msg.id"
                :class="[
                  'max-w-[85%] p-3 rounded-2xl text-xs relative shadow leading-relaxed',
                  msg.sender_type === 'lead'
                    ? 'ml-auto bg-[#005c4b] text-white rounded-tr-none'
                    : 'mr-auto bg-[#202c33] text-slate-200 rounded-tl-none border border-slate-700/40'
                ]"
              >
                <div class="whitespace-pre-wrap">{{ msg.content }}</div>
                
                <div class="mt-1 flex items-center justify-end gap-1 text-[9px] text-slate-400 font-mono">
                  <span>{{ formatTime(msg.created_at) }}</span>
                  <span v-if="msg.sender_type === 'lead'" class="text-sky-400 font-bold">✓✓</span>
                </div>
              </div>

              <!-- AI Typing indicator -->
              <div v-if="isAiTyping" class="mr-auto bg-[#202c33] p-3 rounded-2xl rounded-tl-none border border-slate-700/40 text-xs text-emerald-400 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Sophia is typing...</span>
              </div>
            </div>

            <!-- Quick Test Prompt Chips -->
            <div class="px-3 py-2 bg-[#111b21] border-t border-slate-800 flex gap-1.5 overflow-x-auto shrink-0">
              <button 
                v-for="(chip, idx) in testChips" 
                :key="idx"
                @click="sendTestPrompt(chip)"
                :disabled="isAiTyping"
                class="px-2.5 py-1 rounded-xl bg-[#202c33] hover:bg-[#2a3942] text-[10px] text-slate-300 whitespace-nowrap transition border border-slate-700/50"
              >
                {{ chip }}
              </button>
            </div>

            <!-- WhatsApp Input Bar -->
            <div class="bg-[#202c33] p-3 flex items-center gap-2 border-t border-slate-800 shrink-0">
              <input 
                v-model="customerInput" 
                @keyup.enter="sendCustomerMessage"
                type="text" 
                placeholder="Message as customer..." 
                :disabled="isAiTyping"
                class="flex-1 bg-[#2a3942] text-white placeholder-slate-400 rounded-2xl px-4 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-emerald-500"
              />
              <button 
                @click="sendCustomerMessage" 
                :disabled="!customerInput.trim() || isAiTyping"
                class="w-8 h-8 rounded-full bg-[#00a884] hover:bg-[#008f6f] text-slate-950 font-bold flex items-center justify-center disabled:opacity-40 transition"
              >
                ➤
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Right: AI Thought Inspector & Tool Debugger (7 Cols) -->
      <div class="lg:col-span-7 space-y-6">
        <!-- Live Qualification Meter Card -->
        <div class="glass-panel p-6 rounded-3xl">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h3 class="text-base font-display font-bold text-white tracking-tight">Live AI Lead Qualification Meter</h3>
              <p class="text-xs text-slate-400">Updates dynamically based on customer conversational intent</p>
            </div>
            <span 
              :class="[
                'px-3 py-1 rounded-full text-xs font-bold border',
                currentLeadState?.temperature === 'HOT' ? 'bg-rose-500/10 text-rose-400 border-rose-500/30' : 'bg-amber-500/10 text-amber-400 border-amber-500/30'
              ]"
            >
              {{ currentLeadState?.temperature === 'HOT' ? '🔥 Hot Opportunity' : '⚡ Warm Prospect' }}
            </span>
          </div>

          <div class="grid grid-cols-3 gap-4 text-center">
            <div class="p-3.5 rounded-2xl bg-slate-900/80 border border-slate-800">
              <p class="text-[10px] text-slate-400 uppercase font-semibold">Qualification Score</p>
              <p class="text-2xl font-display font-extrabold text-emerald-400 mt-1">{{ currentLeadState?.qualification_score }}%</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-900/80 border border-slate-800">
              <p class="text-[10px] text-slate-400 uppercase font-semibold">Pipeline Stage</p>
              <p class="text-xs font-bold text-purple-400 mt-2 font-mono">{{ currentLeadState?.status }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-900/80 border border-slate-800">
              <p class="text-[10px] text-slate-400 uppercase font-semibold">Deal Value</p>
              <p class="text-xl font-display font-bold text-amber-400 mt-1 font-mono">${{ Number(currentLeadState?.deal_value || 0).toLocaleString() }}</p>
            </div>
          </div>
        </div>

        <!-- Latest AI Tool Execution & Reasoning Inspector -->
        <div class="glass-panel p-6 rounded-3xl space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-display font-bold text-white tracking-tight flex items-center gap-2">
              <span>⚡ AI Tool Execution & Action Dispatcher</span>
            </h3>
            <span class="text-xs font-mono text-emerald-400 bg-emerald-500/10 px-2.5 py-0.5 rounded-full border border-emerald-500/20">
              Autonomous
            </span>
          </div>

          <div v-if="latestToolCalls.length > 0" class="space-y-2.5">
            <div 
              v-for="(tool, i) in latestToolCalls" 
              :key="i"
              class="p-4 rounded-2xl bg-slate-900/90 border border-emerald-500/30 text-xs space-y-1.5"
            >
              <div class="flex items-center justify-between">
                <span class="font-mono font-bold text-emerald-300">Tool: {{ tool.tool }}()</span>
                <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-semibold">✓ Dispatched</span>
              </div>
              <pre class="bg-slate-950 p-2.5 rounded-xl text-[11px] font-mono text-slate-300 overflow-x-auto">{{ JSON.stringify(tool.args, null, 2) }}</pre>
            </div>
          </div>

          <div v-else class="p-6 rounded-2xl bg-slate-900/50 border border-slate-800 text-center text-xs text-slate-500">
            No active tool calls in last interaction. Send a message like "How much is Pro plan?" or "Book a demo" to trigger tool executions.
          </div>
        </div>

        <!-- RAG Grounding & Knowledge Base Inspector -->
        <div class="glass-panel p-6 rounded-3xl space-y-3">
          <h3 class="text-base font-display font-bold text-white tracking-tight">Active Knowledge Base Grounding (RAG)</h3>
          <p class="text-xs text-slate-400">Context injected into AI prompt preventing hallucinations</p>

          <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 rounded-2xl bg-slate-900/80 border border-slate-800">
              <p class="font-bold text-white mb-1">📦 Products in Catalog</p>
              <p class="text-slate-400">{{ products.length }} Active Tiers (Starter, Pro, Enterprise)</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-900/80 border border-slate-800">
              <p class="font-bold text-white mb-1">📚 Knowledge & Objection Docs</p>
              <p class="text-slate-400">{{ knowledgeItems.length }} Grounding Guidelines & Policies</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, nextTick, onMounted } from 'vue';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  lead: Object,
  conversation: Object,
  messages: Array,
  products: Array,
  knowledgeItems: Array,
});

const customerInput = ref('');
const isAiTyping = ref(false);
const isResetting = ref(false);
const sandboxMessages = ref([...props.messages]);
const currentLeadState = ref({ ...props.lead });
const latestToolCalls = ref([]);
const phoneMessagesContainer = ref(null);

const testChips = [
  '💰 How much does Pro plan cost?',
  '🚀 I want to book a live demo tomorrow at 2 PM',
  '👤 Can I speak with a human sales representative?',
  '⚡ Do you support Salesforce and HubSpot integrations?',
];

const sendTestPrompt = (prompt) => {
  customerInput.value = prompt;
  sendCustomerMessage();
};

const sendCustomerMessage = async () => {
  if (!customerInput.value.trim() || isAiTyping.value) return;

  const userText = customerInput.value;
  customerInput.value = '';

  // 1. Instantly append customer message to phone UI
  const tempUserMsg = {
    id: Date.now(),
    sender_type: 'lead',
    content: userText,
    created_at: new Date().toISOString(),
  };
  sandboxMessages.value.push(tempUserMsg);
  scrollPhoneToBottom();

  isAiTyping.value = true;

  try {
    const res = await axios.post('/api/v1/simulator/send-message', {
      message: userText,
      lead_id: currentLeadState.value.id,
      conversation_id: props.conversation.id,
    });

    if (res.data.success) {
      // 2. Append AI response
      if (res.data.ai_message) {
        sandboxMessages.value.push(res.data.ai_message);
      }
      if (res.data.lead) {
        currentLeadState.value = res.data.lead;
      }
      if (res.data.ai_result?.tool_calls) {
        latestToolCalls.value = res.data.ai_result.tool_calls;
      }
    }
  } catch (err) {
    console.error('Simulator error:', err);
  } finally {
    isAiTyping.value = false;
    scrollPhoneToBottom();
  }
};

const resetSandbox = async () => {
  isResetting.value = true;
  try {
    const res = await axios.post('/api/v1/simulator/reset-session', {
      lead_id: currentLeadState.value.id,
      conversation_id: props.conversation.id,
    });
    if (res.data.success) {
      sandboxMessages.value = res.data.messages;
      currentLeadState.value = res.data.lead;
      latestToolCalls.value = [];
      scrollPhoneToBottom();
    }
  } catch (err) {
    console.error(err);
  } finally {
    isResetting.value = false;
  }
};

const scrollPhoneToBottom = () => {
  nextTick(() => {
    if (phoneMessagesContainer.value) {
      phoneMessagesContainer.value.scrollTop = phoneMessagesContainer.value.scrollHeight;
    }
  });
};

const formatTime = (ts) => {
  if (!ts) return '';
  const d = new Date(ts);
  return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

onMounted(() => {
  scrollPhoneToBottom();
});
</script>
