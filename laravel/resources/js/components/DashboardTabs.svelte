<script>
  import { router } from "@inertiajs/svelte";

  let {
    tabs = [],
    activeView,
    onSelect,
    label = "Dashboard sections",
    heading = "Workspace",
    description = "Navigate your dashboard",
    accent = "customer",
    showIcons = false,
    gridClass = "",
  } = $props();

  const accentStyles = {
    customer: {
      active: "bg-[#a6d94f] text-[#102d1e] shadow-sm lg:bg-[#16864b] lg:text-white",
      activeIcon: "bg-white/15",
      idleIcon: "bg-white/10 text-[#bde2c8] lg:bg-white/10 lg:text-[#bde2c8]",
      focus: "focus-visible:outline-[#4CAF50]",
    },
    producer: {
      active: "bg-[#a6d94f] text-[#102d1e] shadow-sm lg:bg-[#16864b] lg:text-white",
      activeIcon: "bg-white/15",
      idleIcon: "bg-white/10 text-[#bde2c8] lg:bg-white/10 lg:text-[#bde2c8]",
      focus: "focus-visible:outline-[#438150]",
    },
    admin: {
      active: "bg-[#a6d94f] text-[#102d1e] shadow-sm lg:bg-[#16864b] lg:text-white",
      activeIcon: "bg-white/15",
      idleIcon: "bg-white/10 text-[#bde2c8] lg:bg-white/10 lg:text-[#bde2c8]",
      focus: "focus-visible:outline-[#438150]",
    },
  };
  let theme = $derived(accentStyles[accent] ?? accentStyles.customer);
</script>

<nav class={`dashboard-tabs rounded-2xl border border-[#e1e9de] bg-white p-2 shadow-[0_12px_34px_-28px_rgba(23,75,50,.45)] lg:sticky lg:top-5 lg:flex lg:min-h-[calc(100vh-2.5rem)] lg:flex-col lg:rounded-[1.25rem] lg:border-[#0d3a28] lg:bg-gradient-to-b lg:from-[#073c29] lg:via-[#052f23] lg:to-[#03251c] lg:p-3 lg:text-white lg:shadow-[0_24px_55px_-35px_rgba(3,30,20,.85)] ${gridClass}`} data-accent={accent} aria-label={label}>
  <a href="/" class="hidden items-center gap-3 rounded-xl px-3 pb-5 pt-3 lg:flex" aria-label="Modern Farms Marketplace home">
    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#a6d94f] text-2xl" aria-hidden="true">🌱</span>
    <span class="min-w-0"><span class="block text-sm font-extrabold leading-tight text-white">Modern Farms</span><span class="mt-0.5 block text-[10px] font-semibold tracking-wide text-emerald-100/65">MARKETPLACE</span></span>
  </a>
  <div class="hidden border-t border-white/10 px-3 pb-3 pt-5 lg:block">
    <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-[#a6d94f]">{heading}</p>
    <p class="mt-1 text-xs leading-5 text-emerald-50/65">{description}</p>
  </div>
  <div class="dashboard-tabs__items flex gap-1 overflow-x-auto overscroll-x-contain pb-0.5 lg:flex-col lg:overflow-visible lg:pb-0">
    {#each tabs as tab (tab.view)}
      <button
        type="button"
        aria-label={tab.view === "messages" && tab.count ? `${tab.label}, ${tab.count} unread` : undefined}
        aria-current={activeView === tab.view ? "page" : undefined}
        aria-pressed={activeView === tab.view}
        class={`relative flex min-h-11 shrink-0 items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-left text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 ${theme.focus} lg:w-full lg:px-3 ${activeView === tab.view ? theme.active : "text-[#456052] hover:bg-[#f1f6f1] hover:text-[#173f2a] lg:text-emerald-50/85 lg:hover:bg-white/10 lg:hover:text-white"}`}
        onclick={() => onSelect(tab.view)}
      >
        {#if showIcons && tab.icon}
          <span class={`grid size-8 shrink-0 place-items-center rounded-lg text-base leading-none ${activeView === tab.view ? theme.activeIcon : theme.idleIcon}`} aria-hidden="true">{tab.icon}</span>
        {/if}
        <span class="whitespace-nowrap lg:flex-1">{tab.label}</span>
        {#if tab.badge}
          <span class={`rounded-full px-2 py-0.5 text-[11px] font-extrabold leading-none ${activeView === tab.view ? "bg-white/15 text-white" : tab.tone ?? "bg-[#eaf1e3] text-[#315940]"}`}>{tab.badge}</span>
        {/if}
        {#if tab.count !== undefined}
          <span class={`rounded-full px-2 py-0.5 text-[11px] font-bold leading-none ${activeView === tab.view ? "bg-white/15 text-white" : "bg-[#edf3ec] text-[#567060]"}`}>{tab.count}</span>
        {/if}
      </button>
    {/each}
  </div>
  <button type="button" class="mt-auto hidden min-h-10 items-center justify-center rounded-xl border border-[#34b968]/70 px-4 py-2 text-sm font-bold text-[#a6d94f] transition hover:bg-[#16864b]/25 hover:text-white lg:flex" onclick={() => router.post("/logout")}>Log out</button>
</nav>
