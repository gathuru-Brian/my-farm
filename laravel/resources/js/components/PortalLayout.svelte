<script>
  import { Link, router } from "@inertiajs/svelte";
  import { onDestroy, onMount } from "svelte";

  let { title, user = null, children, notifications = [], onNavigate = () => {}, onSearch = () => {}, searchPlaceholder = "Search this dashboard...", stickyFooter = false } = $props();
  let darkTheme = $state(false);
  let showNotifications = $state(false);
  let notificationRoot = $state(null);
  let notificationTrigger = $state(null);
  let searchQuery = $state("");

  function submitSearch(event) {
    event.preventDefault();
    onSearch(searchQuery.trim());
  }

  $effect(() => {
    if (!user || typeof window === "undefined") return;
    darkTheme = window.localStorage.getItem(`modern-farms-theme-${user.id}`) === "dark";
  });

  $effect(() => {
    if (typeof document === "undefined") return;
    document.documentElement.dataset.dashboardTheme = darkTheme ? "dark" : "light";
  });

  function toggleTheme() {
    darkTheme = !darkTheme;
    if (user && typeof window !== "undefined") {
      window.localStorage.setItem(`modern-farms-theme-${user.id}`, darkTheme ? "dark" : "light");
    }
  }

  function openNotification(notification) {
    showNotifications = false;
    onNavigate(notification.view);
  }

  function handleDocumentPointerDown(event) {
    if (showNotifications && !notificationRoot?.contains(event.target)) {
      showNotifications = false;
    }
  }

  function handleDocumentKeydown(event) {
    if (event.key === "Escape" && showNotifications) {
      showNotifications = false;
      notificationTrigger?.focus();
    }
  }

  onMount(() => {
    document.addEventListener("pointerdown", handleDocumentPointerDown);
    document.addEventListener("keydown", handleDocumentKeydown);

    return () => {
      document.removeEventListener("pointerdown", handleDocumentPointerDown);
      document.removeEventListener("keydown", handleDocumentKeydown);
    };
  });

  onDestroy(() => {
    if (typeof document !== "undefined") delete document.documentElement.dataset.dashboardTheme;
  });
</script>

<svelte:head>
  <title>{title} | Modern Farms</title>
</svelte:head>

<div class="portal-layout flex min-h-screen flex-col bg-[#f3f5f4] text-[#173026]">
  <header class="site-header border-b">
    <div class="mx-auto flex w-full max-w-[1800px] flex-wrap items-center justify-between gap-2 px-3 py-3 sm:gap-4 sm:px-5 sm:py-4 lg:px-8">
      <Link href="/" class="group inline-flex items-center font-bold tracking-tight text-[#174b32]" aria-label="Modern Farms home">
        <img src="/images/modern-farms-logo.svg" alt="Modern Farms" class="h-8 w-auto transition-transform group-hover:rotate-[-2deg] sm:h-10" />
      </Link>
      {#if user}
        <form onsubmit={submitSearch} role="search" class="mx-2 hidden min-w-0 max-w-xl flex-1 md:block">
          <label class="sr-only" for="dashboard-header-search">Search dashboard</label>
          <div class="flex items-center rounded-xl border border-[#dce7df] bg-[#f8faf8] px-3 focus-within:border-[#438150] focus-within:ring-2 focus-within:ring-[#438150]/20">
            <svg viewBox="0 0 24 24" class="size-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m16 16 4 4"/></svg>
            <input id="dashboard-header-search" bind:value={searchQuery} type="search" placeholder={searchPlaceholder} class="min-w-0 flex-1 border-0 bg-transparent px-2 py-2 text-sm outline-none placeholder:text-slate-400" />
            <button type="submit" class="rounded-lg px-2 py-1 text-xs font-bold text-[#176b3b] hover:bg-white">Search</button>
          </div>
        </form>
      {/if}
      <nav class="flex shrink-0 items-center gap-1 text-sm sm:gap-3" aria-label="Main navigation">
        {#if user}
          <div class="relative" bind:this={notificationRoot}>
              <button bind:this={notificationTrigger} type="button" class="relative grid size-10 place-items-center rounded-xl border border-[#dce7df] bg-white text-lg text-[#294a36] hover:bg-[#f6f9f3]" aria-label={notifications.length ? `Notifications, ${notifications.length} items` : "Notifications, no items"} aria-haspopup="true" aria-controls="dashboard-notifications" aria-expanded={showNotifications} onclick={() => (showNotifications = !showNotifications)}>
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M10 21h4" />
                </svg>
                {#if notifications.length}
                  <span class="absolute -right-1 -top-1 grid min-w-5 place-items-center rounded-full bg-[#a84c2d] px-1 text-[10px] font-bold text-white">{notifications.length}</span>
                {/if}
              </button>
              {#if showNotifications}
                <div id="dashboard-notifications" class="absolute right-0 top-full z-40 mt-2 w-[min(22rem,calc(100vw-1.5rem))] overflow-hidden rounded-2xl border border-[#dce7df] bg-white text-[#173026] shadow-xl" role="region" aria-label="Notifications">
                  <div class="border-b border-[#e5ece5] px-4 py-3"><h2 class="font-bold">Notifications</h2><p class="text-xs text-slate-500">Items that may need your attention</p></div>
                  {#if notifications.length}
                    <ul class="max-h-80 overflow-y-auto p-2">
                      {#each notifications as notification (notification.id)}
                        <li><button type="button" class="w-full rounded-xl px-3 py-3 text-left hover:bg-[#f4f8f5]" onclick={() => openNotification(notification)}><span class="block text-sm font-bold">{notification.title}</span><span class="mt-1 block text-xs leading-5 text-slate-600">{notification.detail}</span></button></li>
                      {/each}
                    </ul>
                  {:else}
                    <p class="px-4 py-6 text-center text-sm text-slate-500">You’re all caught up.</p>
                  {/if}
                </div>
              {/if}
          </div>
          <button type="button" class="rounded-xl border border-[#dce7df] bg-white px-2.5 py-2.5 font-semibold text-[#294a36] hover:bg-[#f6f9f3] sm:px-3" aria-label={darkTheme ? "Switch to light mode" : "Switch to dark mode"} onclick={toggleTheme}><span class="sm:hidden" aria-hidden="true">{darkTheme ? "☀" : "☾"}</span><span class="hidden sm:inline">{darkTheme ? "☀ Light" : "☾ Dark"}</span></button>
          <button type="button" onclick={() => onNavigate("profile")} class="flex items-center gap-2 rounded-xl px-1.5 py-1 text-left hover:bg-[#f2f7f3]" aria-label="Open my profile">
            {#if user.profile_photo_url}
              <img src={user.profile_photo_url} alt="" class="size-9 rounded-full border border-[#dce7df] object-cover" />
            {:else}
              <span class="grid size-9 place-items-center rounded-full bg-[#e5f0e5] text-xs font-extrabold text-[#174b32]">{(user.full_name ?? "U").split(/\s+/).map((part) => part[0]).slice(0, 2).join("").toUpperCase()}</span>
            {/if}
            <span class="hidden max-w-28 xl:block"><span class="block truncate font-semibold text-slate-700">{user.full_name}</span><span class="block text-[11px] capitalize text-slate-500">{user.role === "administrator" ? "Admin" : user.role}</span></span>
          </button>
          <button
            type="button"
            class="rounded-xl border border-[#dce7df] bg-white px-2.5 py-2.5 font-semibold text-[#294a36] hover:border-[#b7cfb9] hover:bg-[#f6f9f3] sm:px-4"
            aria-label="Sign out"
            onclick={() => router.post("/logout")}
          >
            <span class="sm:hidden" aria-hidden="true">↪</span><span class="hidden sm:inline">Sign out</span>
          </button>
        {:else}
          <Link href="/login" class="rounded-xl px-3 py-2.5 font-semibold text-[#345441] hover:bg-[#f2f6ef]">Log in</Link>
          <Link href="/register" class="rounded-xl bg-[#1b5d3a] px-4 py-2.5 font-semibold text-white shadow-sm shadow-[#1b5d3a]/15 hover:-translate-y-0.5 hover:bg-[#12472d] sm:px-5">
            Join Modern Farms
          </Link>
        {/if}
      </nav>
      {#if user}
        <form onsubmit={submitSearch} role="search" class="w-full md:hidden">
          <label class="sr-only" for="dashboard-header-search-mobile">Search dashboard</label>
          <div class="flex items-center rounded-xl border border-[#dce7df] bg-[#f8faf8] px-3 focus-within:border-[#438150] focus-within:ring-2 focus-within:ring-[#438150]/20">
            <svg viewBox="0 0 24 24" class="size-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m16 16 4 4"/></svg>
            <input id="dashboard-header-search-mobile" bind:value={searchQuery} type="search" placeholder={searchPlaceholder} class="min-w-0 flex-1 border-0 bg-transparent px-2 py-2 text-sm outline-none placeholder:text-slate-400" />
            <button type="submit" class="rounded-lg px-2 py-1 text-xs font-bold text-[#176b3b] hover:bg-white">Search</button>
          </div>
        </form>
      {/if}
    </div>
  </header>
  <main class={`flex-1 ${stickyFooter ? "pb-16" : ""}`}>{@render children?.()}</main>
  <footer class={`portal-footer border-t border-[#e3ebe5] bg-white ${stickyFooter ? "fixed inset-x-0 bottom-0 z-40 shadow-[0_-8px_24px_-20px_rgba(17,45,29,.3)]" : ""}`}>
    {#if stickyFooter}
      <div class="mx-auto flex h-14 w-full items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        <Link href="/" class="inline-flex shrink-0 items-center rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#176b3b]" aria-label="Modern Farms home">
          <img src="/images/modern-farms-logo.svg" alt="Modern Farms" class="h-8 w-auto" />
        </Link>
        <p class="hidden text-xs font-medium text-slate-500 sm:block">Producer workspace · Good food starts with good farms.</p>
        <nav class="flex items-center gap-3 text-xs font-semibold sm:gap-5 sm:text-sm" aria-label="Producer footer links">
          <Link href="/producer-guide" class="text-slate-600 transition hover:text-[#176b3b] hover:underline">Guide</Link>
          <Link href="/contact" class="text-slate-600 transition hover:text-[#176b3b] hover:underline">Support</Link>
          <Link href="/policies" class="text-slate-600 transition hover:text-[#176b3b] hover:underline">Policies</Link>
        </nav>
      </div>
    {:else if user}
      {@const workspaceLabel = user.role === "administrator" || user.role === "admin" ? "Admin" : user.role === "producer" ? "Producer" : "Customer"}
      {@const guideHref = user.role === "producer" ? "/producer-guide" : "/buyer-guide"}
      <div class="mx-auto max-w-7xl px-5 py-8 lg:px-8">
        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
          <div>
            <a href="/" class="inline-flex rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#176b3b]">
              <img src="/images/modern-farms-logo.svg" alt="Modern Farms" class="h-10 w-auto" />
            </a>
            <p class="mt-3 max-w-xs text-sm leading-6 text-slate-600">Good food starts with good farms. A clearer way to grow, buy, and share fresh produce.</p>
          </div>
          <div>
            <h2 class="text-xs font-extrabold uppercase tracking-[0.14em] text-[#31533d]">Your workspace</h2>
            <p class="mt-3 text-sm font-semibold text-[#173f2a]">{workspaceLabel} dashboard</p>
            <p class="mt-1 text-sm text-slate-500">Signed in as {user.full_name}</p>
          </div>
          <div>
            <h2 class="text-xs font-extrabold uppercase tracking-[0.14em] text-[#31533d]">Quick links</h2>
            <ul class="mt-3 space-y-2 text-sm">
              <li><Link href="/dashboard" class="text-slate-600 transition hover:text-[#176b3b] hover:underline">Dashboard home</Link></li>
              <li><Link href={guideHref} class="text-slate-600 transition hover:text-[#176b3b] hover:underline">{workspaceLabel === "Producer" ? "Producer guide" : "Buyer guide"}</Link></li>
              <li><Link href="/marketplace-standards" class="text-slate-600 transition hover:text-[#176b3b] hover:underline">Marketplace standards</Link></li>
            </ul>
          </div>
          <div>
            <h2 class="text-xs font-extrabold uppercase tracking-[0.14em] text-[#31533d]">Help & information</h2>
            <ul class="mt-3 space-y-2 text-sm">
              <li><Link href="/contact" class="text-slate-600 transition hover:text-[#176b3b] hover:underline">Contact support</Link></li>
              <li><Link href="/policies" class="text-slate-600 transition hover:text-[#176b3b] hover:underline">Policies and privacy</Link></li>
            </ul>
          </div>
        </div>
        <div class="mt-7 flex flex-col gap-2 border-t border-[#edf1ec] pt-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
          <p>© {new Date().getFullYear()} Modern Farms. Built for Kenya’s farming community.</p>
          <p>Fresh produce. Stronger farm connections.</p>
        </div>
      </div>
    {:else}
      <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-6 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between lg:px-8">
        <img src="/images/modern-farms-logo.svg" alt="Modern Farms" class="h-9 w-auto self-start" />
        <p>Good food starts with good farms.</p>
      </div>
    {/if}
  </footer>
</div>
