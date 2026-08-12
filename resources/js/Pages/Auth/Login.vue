<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-6 relative overflow-hidden font-sans">
    <!-- Glowing background elements -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md glass-panel p-8 rounded-3xl border border-slate-800 shadow-2xl relative z-10 space-y-6">
      <!-- Logo Header -->
      <div class="text-center space-y-2">
        <div class="w-14 h-14 rounded-3xl bg-gradient-to-tr from-emerald-500 to-teal-400 mx-auto flex items-center justify-center text-slate-950 font-black text-2xl shadow-glow-emerald">
          ⚡
        </div>
        <h1 class="text-2xl font-display font-extrabold text-white tracking-tight">Nexus AI</h1>
        <p class="text-xs text-slate-400 font-medium">WhatsApp Sales Agent & Lead Management Dashboard</p>
      </div>

      <!-- Quick Demo Sign-in Button -->
      <a 
        href="/quick-login"
        class="w-full py-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald flex items-center justify-center gap-2 transition transform hover:scale-[1.02] active:scale-[0.98]"
      >
        <span>⚡ 1-Click Instant Demo Sign-In</span>
      </a>

      <div class="flex items-center gap-3">
        <div class="h-px bg-slate-800 flex-1"></div>
        <span class="text-[11px] text-slate-500 uppercase font-semibold">or email login</span>
        <div class="h-px bg-slate-800 flex-1"></div>
      </div>

      <!-- Login Form -->
      <form @submit.prevent="submit" class="space-y-4 text-xs">
        <div>
          <label class="text-slate-300 block mb-1 font-semibold">Email Address</label>
          <input 
            v-model="form.email" 
            required 
            type="email" 
            placeholder="admin@nexus.ai" 
            class="w-full bg-slate-900 border border-slate-800 rounded-xl p-3 text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500" 
          />
          <div v-if="errors?.email" class="text-rose-400 text-[11px] mt-1">{{ errors.email }}</div>
        </div>

        <div>
          <label class="text-slate-300 block mb-1 font-semibold">Password</label>
          <input 
            v-model="form.password" 
            required 
            type="password" 
            placeholder="••••••••" 
            class="w-full bg-slate-900 border border-slate-800 rounded-xl p-3 text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500" 
          />
        </div>

        <div class="flex items-center justify-between text-[11px] pt-1">
          <label class="flex items-center gap-2 text-slate-400 cursor-pointer">
            <input v-model="form.remember" type="checkbox" class="w-3.5 h-3.5 rounded text-emerald-500" />
            <span>Remember me</span>
          </label>
          <span class="text-slate-500 font-mono">Demo: password123</span>
        </div>

        <button 
          type="submit" 
          :disabled="form.processing"
          class="w-full py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs transition border border-slate-700 disabled:opacity-50"
        >
          Sign In to Dashboard
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';

defineProps({
  errors: Object,
});

const form = useForm({
  email: 'admin@nexus.ai',
  password: 'password123',
  remember: true,
});

const submit = () => {
  form.post('/login');
};
</script>
