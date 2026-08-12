<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 flex overflow-hidden font-sans">
    <!-- Sidebar Navigation -->
    <aside 
      :class="[
        'fixed inset-y-0 left-0 z-50 flex flex-col transition-all duration-300 ease-in-out border-r border-slate-800/80 bg-slate-900/95 backdrop-blur-xl lg:static',
        sidebarCollapsed ? 'w-20' : 'w-72',
        mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
      ]"
    >
      <!-- Brand Logo -->
      <div class="h-20 flex items-center justify-between px-6 border-b border-slate-800/60">
        <Link href="/dashboard" class="flex items-center gap-3 group">
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center shadow-glow-emerald text-slate-950 font-black text-xl tracking-tighter group-hover:scale-105 transition-transform">
            ⚡
          </div>
          <div v-if="!sidebarCollapsed" class="flex flex-col">
            <span class="font-display font-bold text-lg tracking-tight text-white flex items-center gap-2">
              Nexus <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">AI</span>
            </span>
            <span class="text-[11px] text-slate-400 font-medium">WhatsApp Sales Engine</span>
          </div>
        </Link>
        <button 
          v-if="!sidebarCollapsed"
          @click="sidebarCollapsed = true" 
          class="hidden lg:flex p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
        </button>
      </div>

      <!-- Navigation Links -->
      <div class="flex-1 overflow-y-auto py-6 px-4 space-y-1.5">
        <div v-if="!sidebarCollapsed" class="px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
          Core Modules
        </div>

        <Link
          v-for="item in navItems"
          :key="item.href"
          :href="item.href"
          :class="[
            'flex items-center gap-3.5 px-3.5 py-3 rounded-xl text-sm font-medium transition-all duration-200 group',
            isRouteActive(item.href)
              ? 'bg-gradient-to-r from-emerald-500/20 to-teal-500/10 text-emerald-400 border border-emerald-500/30 shadow-sm'
              : 'text-slate-300 hover:bg-slate-800/60 hover:text-white'
          ]"
        >
          <component 
            :is="item.icon" 
            :class="[
              'w-5 h-5 shrink-0 transition-transform group-hover:scale-110',
              isRouteActive(item.href) ? 'text-emerald-400' : 'text-slate-400 group-hover:text-slate-200'
            ]" 
          />
          <span v-if="!sidebarCollapsed" class="flex-1 truncate">{{ item.label }}</span>
          
          <!-- Badges -->
          <span 
            v-if="!sidebarCollapsed && item.badge" 
            :class="[
              'text-[10px] px-2 py-0.5 rounded-full font-semibold border',
              item.badgeClass || 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'
            ]"
          >
            {{ item.badge }}
          </span>
        </Link>
      </div>

      <!-- Live AI Agent Card in Sidebar -->
      <div v-if="!sidebarCollapsed" class="p-4 m-4 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-950 border border-emerald-500/20 relative overflow-hidden shadow-lg">
        <div class="absolute -right-6 -bottom-6 w-24 h-24 bg-emerald-500/10 rounded-full blur-xl pointer-events-none"></div>
        <div class="flex items-center gap-3 mb-2.5">
          <div class="relative">
            <div class="w-9 h-9 rounded-xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 font-bold text-sm">
              🤖
            </div>
            <div class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-emerald-400 rounded-full border-2 border-slate-900 pulse-glow-green"></div>
          </div>
          <div>
            <div class="text-xs font-bold text-white flex items-center gap-1.5">
              {{ $page.props.activeAIAgent?.name || 'Sophia AI' }}
            </div>
            <div class="text-[11px] text-emerald-400 font-medium">Auto-Pilot Active</div>
          </div>
        </div>
        <Link 
          href="/simulator" 
          class="w-full mt-2 py-2 px-3 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-xs font-semibold flex items-center justify-center gap-2 transition"
        >
          <span>📱 Test in Simulator</span>
        </Link>
      </div>

      <!-- User Profile Footer -->
      <div class="p-4 border-t border-slate-800/60 flex items-center justify-between">
        <div class="flex items-center gap-3 min-w-0">
          <img 
            :src="$page.props.auth?.user?.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80'" 
            class="w-10 h-10 rounded-xl object-cover border border-slate-700 shrink-0" 
            alt="Avatar"
          />
          <div v-if="!sidebarCollapsed" class="min-w-0">
            <p class="text-xs font-semibold text-white truncate">{{ $page.props.auth?.user?.name || 'Alexander Vance' }}</p>
            <p class="text-[11px] text-slate-400 capitalize truncate">{{ $page.props.auth?.user?.role || 'Super Admin' }}</p>
          </div>
        </div>
        <Link 
          v-if="!sidebarCollapsed"
          href="/logout" 
          method="post" 
          as="button" 
          class="p-2 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800 transition"
          title="Sign Out"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        </Link>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
      <!-- Top Bar Header -->
      <header class="h-20 border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-xl sticky top-0 z-40 px-6 lg:px-8 flex items-center justify-between">
        <div class="flex items-center gap-4">
          <button 
            @click="mobileSidebarOpen = !mobileSidebarOpen" 
            class="lg:hidden p-2 rounded-xl text-slate-300 hover:bg-slate-800 transition"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
          
          <button 
            v-if="sidebarCollapsed" 
            @click="sidebarCollapsed = false" 
            class="hidden lg:flex p-2 rounded-xl text-slate-300 hover:bg-slate-800 transition"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
          </button>

          <div>
            <h1 class="text-xl font-display font-bold text-white tracking-tight flex items-center gap-3">
              <slot name="header">Dashboard</slot>
            </h1>
          </div>
        </div>

        <!-- Header Actions & Live Agent Pill -->
        <div class="flex items-center gap-4">
          <!-- Live AI Status Pill -->
          <div class="hidden sm:flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-slate-800/90 border border-emerald-500/30 text-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-400 pulse-glow-green"></span>
            <span class="text-slate-300 font-medium">AI Sales Agent:</span>
            <span class="text-emerald-400 font-semibold">{{ $page.props.activeAIAgent?.name || 'Sophia' }}</span>
            <span class="text-slate-500 font-mono text-[10px] bg-slate-900 px-1.5 py-0.5 rounded border border-slate-700">
              {{ $page.props.activeAIAgent?.model || 'GPT-4o Mini' }}
            </span>
          </div>

          <!-- Quick Interactive Sandbox Link -->
          <Link 
            href="/simulator"
            class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-glow-emerald flex items-center gap-2 transition-all hover:scale-105 active:scale-95"
          >
            <span>📱 Sandbox Simulator</span>
          </Link>
        </div>
      </header>

      <!-- Global Flash Toasts -->
      <div v-if="$page.props.flash?.success" class="m-6 mb-0 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3 text-sm font-medium">
          <span class="text-lg">✨</span>
          <span>{{ $page.props.flash.success }}</span>
        </div>
      </div>
      
      <div v-if="$page.props.flash?.error" class="m-6 mb-0 p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3 text-sm font-medium">
          <span class="text-lg">⚠️</span>
          <span>{{ $page.props.flash.error }}</span>
        </div>
      </div>

      <!-- Page Content View -->
      <main class="flex-1 p-6 lg:p-8">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, h } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const sidebarCollapsed = ref(false);
const mobileSidebarOpen = ref(false);

const page = usePage();

const isRouteActive = (url) => {
  return window.location.pathname === url || window.location.pathname.startsWith(url + '/');
};

// SVG Icon components
const IconDashboard = () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-4a1 1 0 011-1h4a1 1 0 011 1v8a1 1 0 01-1 1h-4a1 1 0 01-1-1v-8z' })
]);

const IconLiveChat = () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z' })
]);

const IconKanban = () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2' })
]);

const IconLeads = () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z' })
]);

const IconSimulator = () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z' })
]);

const IconKnowledge = () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253' })
]);

const IconSequences = () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M13 10V3L4 14h7v7l9-11h-7z' })
]);

const IconSettings = () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z' }),
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M15 12a3 3 0 11-6 0 3 3 0 016 0z' })
]);

const navItems = [
  { label: 'Executive Dashboard', href: '/dashboard', icon: IconDashboard },
  { label: 'Live WhatsApp Inbox', href: '/live-chat', icon: IconLiveChat, badge: 'Live ⚡', badgeClass: 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' },
  { label: 'Sales Pipeline (Kanban)', href: '/leads/kanban', icon: IconKanban },
  { label: 'Leads Directory', href: '/leads', icon: IconLeads },
  { label: 'AI Sandbox Simulator', href: '/simulator', icon: IconSimulator, badge: 'Test 📱', badgeClass: 'bg-teal-500/10 text-teal-400 border-teal-500/20' },
  { label: 'Knowledge Base & Catalog', href: '/knowledge-base', icon: IconKnowledge },
  { label: 'Automations & Sequences', href: '/sequences', icon: IconSequences },
  { label: 'Settings & WhatsApp API', href: '/settings', icon: IconSettings },
];
</script>
