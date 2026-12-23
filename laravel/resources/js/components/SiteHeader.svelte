<script>
  import { Link } from "@inertiajs/svelte";

  let { user = null } = $props();
  let open = $state(false);

  const primaryLinks = [
    { label: "Marketplace", href: "/marketplace" },
    { label: "About us", href: "/about" },
    { label: "Buyer guide", href: "/buyer-guide" },
    { label: "For producers", href: "/producer-guide" },
    { label: "Contact", href: "/contact" }
  ];

  const resourceLinks = [
    { label: "Services", href: "/services" },
    { label: "Farm tour", href: "/farm-tour" },
    { label: "Gallery", href: "/gallery" },
    { label: "Blog", href: "/blog" },
    { label: "Marketplace standards", href: "/marketplace-standards" },
    { label: "Policies", href: "/policies" }
  ];

  const allLinks = [...primaryLinks, ...resourceLinks];
</script>

<header class="site-header sticky top-0 z-40 border-b border-[#e1e9de] bg-white/90 backdrop-blur-lg">
  <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-3.5 lg:px-8">
    <Link href="/" class="flex items-center text-xl font-extrabold tracking-tight text-[#173f2a]" aria-label="Modern Farms home">
      <img src="/images/modern-farms-logo.svg" alt="Modern Farms" class="h-10 w-auto" />
    </Link>

    <nav class="hidden items-center gap-1 lg:flex" aria-label="Main">
      {#each primaryLinks as l}
        <Link href={l.href} class="rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-[#edf3e9] hover:text-[#173f2a]">{l.label}</Link>
      {/each}
      <details class="group relative">
        <summary class="cursor-pointer list-none rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-[#edf3e9] hover:text-[#173f2a] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#438150]">
          Resources <span aria-hidden="true" class="inline-block transition group-open:rotate-180">⌄</span>
        </summary>
        <div class="absolute right-0 top-full z-50 mt-2 w-60 rounded-2xl border border-[#e1e9de] bg-white p-2 shadow-xl">
          {#each resourceLinks as l}
            <Link href={l.href} class="block rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-[#edf3e9] hover:text-[#173f2a]">{l.label}</Link>
          {/each}
        </div>
      </details>
    </nav>

    <div class="hidden items-center gap-2 lg:flex">
      {#if user}
        <Link href="/dashboard" class="rounded-xl bg-[#173f2a] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1f5236]">Dashboard</Link>
        <Link href="/logout" method="post" as="button" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-[#214b31] transition hover:bg-[#edf3e9]">Log out</Link>
      {:else}
        <Link href="/login" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-[#214b31] transition hover:bg-[#edf3e9]">Log in</Link>
        <Link href="/register" class="rounded-xl bg-[#173f2a] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1f5236]">Join the marketplace</Link>
      {/if}
    </div>

    <button
      type="button"
      class="grid size-10 place-items-center rounded-xl border border-[#e1e9de] lg:hidden"
      aria-label="Toggle menu"
      aria-expanded={open}
      aria-controls="mobile-navigation"
      onclick={() => (open = !open)}
    >
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        {#if open}<path d="M6 6l12 12M18 6L6 18" />{:else}<path d="M4 7h16M4 12h16M4 17h16" />{/if}
      </svg>
    </button>
  </div>

  {#if open}
    <nav id="mobile-navigation" class="border-t border-[#e1e9de] bg-white px-5 py-4 lg:hidden" aria-label="Mobile">
      <div class="flex flex-col gap-1 font-medium">
        {#each allLinks as l}
          <Link href={l.href} onclick={() => (open = false)} class="rounded-lg px-3 py-3 hover:bg-[#edf3e9]">{l.label}</Link>
        {/each}
        {#if user}
          <Link href="/dashboard" class="mt-2 rounded-xl bg-[#173f2a] px-4 py-3 text-center font-semibold text-white">Dashboard</Link>
          <Link href="/logout" method="post" as="button" class="rounded-xl border border-[#e1e9de] px-4 py-3 text-center font-semibold text-[#214b31]">Log out</Link>
        {:else}
          <Link href="/register" class="mt-2 rounded-xl bg-[#173f2a] px-4 py-3 text-center font-semibold text-white">Join the marketplace</Link>
          <Link href="/login" class="rounded-xl border border-[#e1e9de] px-4 py-3 text-center font-semibold text-[#214b31]">Log in</Link>
        {/if}
      </div>
    </nav>
  {/if}
</header>
