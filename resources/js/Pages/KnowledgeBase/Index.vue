<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center gap-3">
        <span>Knowledge Base & Sales Intelligence Training</span>
        <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
          RAG Grounding & AI Persona
        </span>
      </div>
    </template>

    <!-- Tab Navigation -->
    <div class="flex items-center gap-2 mb-6 border-b border-slate-800/80 pb-3">
      <button 
        @click="activeTab = 'products'"
        :class="[
          'px-5 py-2.5 rounded-2xl text-xs font-bold transition border',
          activeTab === 'products'
            ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-sm'
            : 'bg-slate-900/60 text-slate-400 border-slate-800 hover:text-white'
        ]"
      >
        📦 Products & Pricing Catalog ({{ products.length }})
      </button>

      <button 
        @click="activeTab = 'knowledge'"
        :class="[
          'px-5 py-2.5 rounded-2xl text-xs font-bold transition border',
          activeTab === 'knowledge'
            ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-sm'
            : 'bg-slate-900/60 text-slate-400 border-slate-800 hover:text-white'
        ]"
      >
        📚 FAQs & Objection Handling ({{ knowledgeItems.length }})
      </button>

      <button 
        @click="activeTab = 'persona'"
        :class="[
          'px-5 py-2.5 rounded-2xl text-xs font-bold transition border',
          activeTab === 'persona'
            ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-sm'
            : 'bg-slate-900/60 text-slate-400 border-slate-800 hover:text-white'
        ]"
      >
        🤖 AI Sales Persona & System Prompt
      </button>
    </div>

    <!-- 1. Products Tab -->
    <div v-if="activeTab === 'products'" class="space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-base font-bold text-white">Commercial Product & Pricing Matrix</h2>
          <p class="text-xs text-slate-400">The AI sales agent quotes these exact prices and features on WhatsApp</p>
        </div>
        <button 
          @click="openProductModal()" 
          class="px-4 py-2 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald"
        >
          + Add Product
        </button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div 
          v-for="p in products" 
          :key="p.id"
          class="glass-panel p-6 rounded-3xl relative flex flex-col justify-between border border-slate-800/80 hover:border-emerald-500/40 transition group"
        >
          <div>
            <div class="flex items-center justify-between mb-2">
              <span class="text-[10px] font-mono uppercase bg-slate-800 text-slate-300 px-2 py-0.5 rounded border border-slate-700">
                {{ p.sku }}
              </span>
              <span class="text-xs font-bold text-emerald-400">
                {{ p.stock_status }}
              </span>
            </div>

            <h3 class="text-base font-bold text-white">{{ p.name }}</h3>
            <div class="mt-2 flex items-baseline gap-1">
              <span class="text-2xl font-bold font-display text-emerald-400">${{ p.price }}</span>
              <span class="text-xs text-slate-400">/ {{ p.billing_period }}</span>
            </div>

            <p class="text-xs text-slate-300 mt-3 leading-relaxed">{{ p.description }}</p>

            <!-- Features List -->
            <div v-if="p.features" class="mt-4 pt-3 border-t border-slate-800 space-y-1.5 text-xs text-slate-400">
              <div v-for="(feat, idx) in p.features" :key="idx" class="flex items-center gap-2">
                <span class="text-emerald-400 text-xs">✓</span>
                <span>{{ feat }}</span>
              </div>
            </div>
          </div>

          <div class="mt-6 pt-4 border-t border-slate-800 flex items-center justify-between">
            <button @click="openProductModal(p)" class="text-xs font-semibold text-slate-300 hover:text-emerald-400">Edit Details</button>
            <button @click="deleteProduct(p.id)" class="text-xs font-semibold text-rose-400 hover:text-rose-300">Remove</button>
          </div>
        </div>
      </div>
    </div>

    <!-- 2. Knowledge Base & FAQs Tab -->
    <div v-if="activeTab === 'knowledge'" class="space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-base font-bold text-white">Knowledge Articles & Objection Handling Guidelines</h2>
          <p class="text-xs text-slate-400">Contextual snippets injected into the LLM system prompt</p>
        </div>
        <button 
          @click="openKnowledgeModal()"
          class="px-4 py-2 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald"
        >
          + Add Knowledge Entry
        </button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div 
          v-for="kb in knowledgeItems" 
          :key="kb.id"
          class="glass-panel p-6 rounded-3xl border border-slate-800 flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center justify-between mb-2">
              <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-purple-500/10 text-purple-300 border border-purple-500/20">
                {{ kb.category }}
              </span>
              <button @click="deleteKnowledge(kb.id)" class="text-xs text-rose-400 hover:text-rose-300">Delete</button>
            </div>
            <h3 class="text-sm font-bold text-white">{{ kb.title }}</h3>
            <p class="text-xs text-slate-300 mt-2 whitespace-pre-wrap leading-relaxed">{{ kb.content }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. AI Persona & Strategy Tab -->
    <div v-if="activeTab === 'persona'" class="max-w-4xl glass-panel p-8 rounded-3xl space-y-6">
      <div>
        <h2 class="text-base font-bold text-white">AI Persona & Behavioral Customization</h2>
        <p class="text-xs text-slate-400">Configure how the autonomous sales agent talks and qualifies buyers</p>
      </div>

      <form @submit.prevent="savePersona" class="space-y-5 text-xs">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="text-slate-300 block mb-1 font-semibold">Agent Persona Name</label>
            <input v-model="personaForm.ai_persona_name" required type="text" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white" />
          </div>
          <div>
            <label class="text-slate-300 block mb-1 font-semibold">Job Title / Role</label>
            <input v-model="personaForm.ai_persona_title" required type="text" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white" />
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="text-slate-300 block mb-1 font-semibold">Sales Tone of Voice</label>
            <select v-model="personaForm.ai_tone" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white">
              <option value="consultative">Consultative & Solution-Oriented</option>
              <option value="friendly">Friendly & Warm</option>
              <option value="assertive">Direct & Urgency-Driven</option>
              <option value="executive">Executive & Professional</option>
            </select>
          </div>
          <div>
            <label class="text-slate-300 block mb-1 font-semibold">Creativity / Temperature ({{ personaForm.ai_temperature }})</label>
            <input v-model.number="personaForm.ai_temperature" type="range" min="0.1" max="1.0" step="0.1" class="w-full mt-2" />
          </div>
        </div>

        <!-- Custom Prompt -->
        <div>
          <label class="text-slate-300 block mb-1 font-semibold">System Prompt Instructions</label>
          <textarea v-model="personaForm.ai_system_prompt" rows="5" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-3 text-white font-mono text-[11px] leading-relaxed"></textarea>
        </div>

        <!-- Tool Switches -->
        <div class="grid grid-cols-3 gap-4 pt-2">
          <div class="p-3.5 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-between">
            <span class="text-slate-300 font-semibold">Global Auto-Pilot</span>
            <input v-model="personaForm.ai_auto_pilot" type="checkbox" class="w-4 h-4 rounded text-emerald-500 focus:ring-0" />
          </div>
          <div class="p-3.5 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-between">
            <span class="text-slate-300 font-semibold">Auto-Qualify Leads</span>
            <input v-model="personaForm.ai_qualify_leads" type="checkbox" class="w-4 h-4 rounded text-emerald-500 focus:ring-0" />
          </div>
          <div class="p-3.5 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-between">
            <span class="text-slate-300 font-semibold">Auto-Book Meetings</span>
            <input v-model="personaForm.ai_book_meetings" type="checkbox" class="w-4 h-4 rounded text-emerald-500 focus:ring-0" />
          </div>
        </div>

        <div class="pt-4">
          <button type="submit" class="px-6 py-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald transition">
            Save AI Strategy & Persona
          </button>
        </div>
      </form>
    </div>

    <!-- Product Modal -->
    <div v-if="showProductModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
      <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
          <h3 class="text-base font-bold text-white">{{ productForm.id ? 'Edit Product' : 'Add New Product' }}</h3>
          <button @click="showProductModal = false" class="text-slate-400 hover:text-white">✕</button>
        </div>

        <form @submit.prevent="saveProduct" class="space-y-3">
          <div>
            <label class="text-slate-300 block mb-1">Product Name</label>
            <input v-model="productForm.name" required type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="text-slate-300 block mb-1">SKU</label>
              <input v-model="productForm.sku" type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" />
            </div>
            <div>
              <label class="text-slate-300 block mb-1">Category</label>
              <input v-model="productForm.category" type="text" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="text-slate-300 block mb-1">Price ($)</label>
              <input v-model="productForm.price" required type="number" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white" />
            </div>
            <div>
              <label class="text-slate-300 block mb-1">Billing Period</label>
              <select v-model="productForm.billing_period" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white">
                <option value="monthly">Monthly</option>
                <option value="yearly">Yearly</option>
                <option value="one-time">One-Time</option>
              </select>
            </div>
          </div>
          <div>
            <label class="text-slate-300 block mb-1">Description</label>
            <textarea v-model="productForm.description" rows="3" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white"></textarea>
          </div>

          <div class="pt-3 flex gap-3">
            <button type="button" @click="showProductModal = false" class="flex-1 py-2.5 rounded-xl bg-slate-800 text-slate-300 font-semibold">Cancel</button>
            <button type="submit" class="flex-1 py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold">Save Product</button>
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
  products: Array,
  knowledgeItems: Array,
  settings: Object,
  activeTab: String,
});

const activeTab = ref(props.activeTab || 'products');
const showProductModal = ref(false);

const productForm = ref({
  id: null,
  name: '',
  sku: '',
  category: 'Software / SaaS',
  price: 99,
  billing_period: 'monthly',
  description: '',
  stock_status: 'in_stock',
});

const personaForm = ref({
  ai_persona_name: props.settings?.ai_persona_name || 'Sophia',
  ai_persona_title: props.settings?.ai_persona_title || 'Senior Solutions Specialist',
  ai_tone: props.settings?.ai_tone || 'consultative',
  ai_temperature: props.settings?.ai_temperature || 0.7,
  ai_system_prompt: props.settings?.ai_system_prompt || '',
  ai_auto_pilot: props.settings?.ai_auto_pilot ?? true,
  ai_qualify_leads: props.settings?.ai_qualify_leads ?? true,
  ai_book_meetings: props.settings?.ai_book_meetings ?? true,
});

const openProductModal = (product = null) => {
  if (product) {
    productForm.value = { ...product };
  } else {
    productForm.value = { id: null, name: '', sku: 'NEX-' + Math.floor(Math.random() * 900 + 100), category: 'Software / SaaS', price: 99, billing_period: 'monthly', description: '', stock_status: 'in_stock' };
  }
  showProductModal.value = true;
};

const saveProduct = () => {
  router.post('/knowledge-base/product', productForm.value, {
    onSuccess: () => { showProductModal.value = false; }
  });
};

const deleteProduct = (id) => {
  if (confirm('Delete this product from catalog?')) {
    router.delete(`/knowledge-base/product/${id}`);
  }
};

const deleteKnowledge = (id) => {
  if (confirm('Delete this knowledge item?')) {
    router.delete(`/knowledge-base/entry/${id}`);
  }
};

const savePersona = () => {
  router.post('/knowledge-base/persona', personaForm.value);
};
</script>
