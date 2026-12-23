<script>
  import { Link, useForm } from "@inertiajs/svelte";
  import PortalLayout from "../../components/PortalLayout.svelte";
  import SocialSignIn from "../../components/SocialSignIn.svelte";

  let { flash = {}, loginRole = "customer", termsVersion = "", socialProviders = {} } = $props();
  let selectedRole = $derived(loginRole);
  let form = useForm({ email: "", password: "", remember: true, role: "", accepted_terms: false, terms_version: "" });

  $effect(() => {
    form.role = loginRole;
    form.terms_version = termsVersion;
  });

  const roleInfo = {
    customer: {
      eyebrow: "Customer marketplace",
      title: "Shop fresh from local farms",
      description: "Discover farm listings, place orders, track delivery, and keep all your purchases in one place.",
      highlight: "Browse produce, manage favourites, review orders",
    },
    producer: {
      eyebrow: "Producer workspace",
      title: "Grow and manage your farm",
      description: "Create farm profiles, update inventory, fulfil orders, receive payments, and follow sales performance.",
      highlight: "Manage farms, inventory, customers and analytics",
    },
    admin: {
      eyebrow: "Administration workspace",
      title: "Sign in as an administrator",
      description: "Review producer applications, manage marketplace listings, and oversee platform activity.",
      highlight: "Manage approvals, listings and marketplace operations",
    },
  };

  function submit(event) {
    event.preventDefault();
    form.post("/login");
  }

  function chooseRole(role) {
    window.location.assign(`/login/${role}`);
  }
</script>

<PortalLayout title="Sign in">
  <section
    class="auth-shell relative flex min-h-[calc(100vh-8.5rem)] items-center justify-center px-5 py-12 sm:py-16
           bg-[radial-gradient(ellipse_at_top,_#f4f7f0_0%,_#eef2ea_45%,_#e8ece4_100%)]"
  >
    <!-- subtle top accent line -->
    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#c5d6c0] to-transparent"></div>

    <div
      class="auth-card relative grid w-full max-w-5xl overflow-hidden rounded-[2rem] border border-[#dfe8d9] bg-white lg:grid-cols-[0.85fr_1.15fr]
             bg-white/95 shadow-[0_20px_50px_-12px_rgba(27,93,58,0.12)] backdrop-blur-sm"
    >
      <!-- soft top brand accent -->
      <div class="h-1.5 w-full bg-gradient-to-r from-[#1b5d3a] via-[#2d7a4f] to-[#438150] lg:col-span-2"></div>

      <aside class="relative hidden overflow-hidden bg-gradient-to-br from-[#073c29] via-[#0a4b32] to-[#176b3b] p-10 text-white lg:flex lg:min-h-[620px] lg:flex-col lg:justify-between">
        <div class="pointer-events-none absolute -right-20 -top-16 size-72 rounded-full border border-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-20 size-80 rounded-full bg-[#9bd65a]/10 blur-2xl"></div>
        <div class="relative">
          <a href="/" class="inline-flex items-center gap-3" aria-label="Modern Farms home">
            <span class="grid size-12 place-items-center rounded-2xl bg-[#a6d94f] text-3xl" aria-hidden="true">🌱</span>
            <span><span class="block text-lg font-extrabold">Modern Farms</span><span class="text-[10px] font-bold tracking-[.18em] text-emerald-100/70">FRESH · LOCAL · TRUSTED</span></span>
          </a>
        </div>
        <div class="relative max-w-sm py-10">
          <p class="text-xs font-bold uppercase tracking-[.2em] text-[#b8e16b]">Good food starts here</p>
          <h2 class="mt-4 text-4xl font-extrabold leading-tight tracking-[-.04em]">{selectedRole === "producer" ? "Grow your farm business." : selectedRole === "admin" ? "Keep the marketplace thriving." : "Closer to the people who grow it."}</h2>
          <p class="mt-4 text-sm leading-6 text-emerald-50/75">{roleInfo[selectedRole].description}</p>
          <div class="mt-8 space-y-3 text-sm font-semibold text-emerald-50/90">
            <p class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full bg-white/10 text-[#b8e16b]">✓</span>Trusted local farms</p>
            <p class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full bg-white/10 text-[#b8e16b]">✓</span>Clear order and delivery updates</p>
          </div>
        </div>
        <p class="relative text-xs text-emerald-100/60">A better connection between farms and families.</p>
      </aside>

      <div class="p-6 sm:p-10 lg:p-12">
        {#if !selectedRole}
          <div>
            <p class="inline-flex items-center gap-2 rounded-full bg-[#edf5e7] px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-[0.18em] text-[#3d6b45]"><span aria-hidden="true" class="text-[#438150]">✦</span> Sign in</p>
            <h1 class="mt-3 text-[1.75rem] font-bold tracking-tight text-[#14261b] sm:text-[1.875rem]">Choose your workspace</h1>
            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Select how you use Modern Farms, then enter your account details.</p>

            <div class="mt-7 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
              {#each [{ value: "customer", icon: "⌑", label: "Customer", copy: "Shop, order and track produce" }, { value: "producer", icon: "⌂", label: "Producer", copy: "Manage farms, stock and orders" }, { value: "admin", icon: "⚙", label: "Admin", copy: "Review and manage the platform" }] as option}
                <button type="button" onclick={() => chooseRole(option.value)} class="group rounded-2xl border border-[#dfe8d9] bg-[#fbfcf9] p-5 text-left transition hover:-translate-y-0.5 hover:border-[#76a27f] hover:bg-[#f4f8ef] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1b5d3a]">
                  <span class="grid size-11 place-items-center rounded-xl bg-[#e7f1df] text-xl text-[#176b3b]" aria-hidden="true">{option.icon}</span>
                  <span class="mt-4 block text-base font-extrabold text-[#173f2a]">{option.label}</span>
                  <span class="mt-1 block text-sm leading-5 text-slate-500">{option.copy}</span>
                  <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-[#176b3b]">Continue <span aria-hidden="true">→</span></span>
                </button>
              {/each}
            </div>

            <p class="mt-8 border-t border-[#e8eee3] pt-6 text-center text-sm text-slate-600">New to Modern Farms? <Link href="/register" class="font-semibold text-[#176b3b] hover:underline">Create an account</Link></p>
          </div>
        {:else}
        <!-- Header -->
        <div class="space-y-3">
          <p
            class="inline-flex items-center gap-2 rounded-full bg-[#edf5e7] px-3.5 py-1.5
                   text-[11px] font-bold uppercase tracking-[0.18em] text-[#3d6b45]"
          >
            <span aria-hidden="true" class="text-[#438150]">✦</span>
            Welcome back
          </p>

          <h1 class="text-[1.75rem] font-bold tracking-tight text-[#14261b] sm:text-[1.875rem]">
            {roleInfo[selectedRole].title}
          </h1>

          <p class="text-[15px] leading-relaxed text-slate-600">
            {roleInfo[selectedRole].description}
          </p>
          <p class="rounded-xl bg-[#f7f9f3] px-3 py-2 text-xs font-semibold text-slate-600">{roleInfo[selectedRole].eyebrow}: {roleInfo[selectedRole].highlight}</p>
          {#if form.errors.role}<p class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{form.errors.role}</p>{/if}
        </div>

        <!-- Flash / Status -->
        {#if flash.status}
          <p
            class="mt-6 rounded-2xl border border-emerald-200/80 bg-emerald-50/80 px-4 py-3.5
                   text-sm leading-relaxed text-emerald-900"
            role="status"
          >
            {flash.status}
          </p>
        {/if}

        <!-- Migration notice -->
        <p
          class="mt-6 rounded-2xl border border-[#e2e9d9] bg-[#f7f9f3] px-4 py-3.5
                 text-sm leading-relaxed text-slate-600"
        >
          Returning from an earlier version?
          <Link
            href="/forgot-password"
            class="font-semibold text-[#176b3b] underline decoration-[#b9d1ad] underline-offset-2
                   transition hover:text-[#0b482b]"
          >
            Reset your password
          </Link>
          to sign in here.
        </p>

        <!-- Form -->
        <form class="mt-8 space-y-5" onsubmit={submit}>
          <!-- Email -->
          <div class="space-y-2">
            <label for="email" class="block text-sm font-semibold text-[#1e3226]">
              Email address
            </label>
            <input
              id="email"
              bind:value={form.email}
              type="email"
              autocomplete="email"
              required
              aria-invalid={form.errors.email ? "true" : undefined}
              aria-describedby={form.errors.email ? "email-error" : undefined}
              class="w-full rounded-2xl border border-[#d5e0d4] bg-[#fbfcf9] px-4 py-3.5 text-[15px]
                     text-[#14261b] outline-none transition
                     placeholder:text-slate-400
                     hover:border-[#c5d4c2]
                     focus:border-[#1b5d3a] focus:bg-white focus:ring-[3px] focus:ring-[#1b5d3a]/15"
            />
            {#if form.errors.email}
              <p id="email-error" class="text-sm text-red-700" role="alert">
                {form.errors.email}
              </p>
            {/if}
          </div>

          <!-- Password -->
          <div class="space-y-2">
            <label for="password" class="block text-sm font-semibold text-[#1e3226]">
              Password
            </label>
            <input
              id="password"
              bind:value={form.password}
              type="password"
              autocomplete="current-password"
              required
              aria-invalid={form.errors.password ? "true" : undefined}
              aria-describedby={form.errors.password ? "password-error" : undefined}
              class="w-full rounded-2xl border border-[#d5e0d4] bg-[#fbfcf9] px-4 py-3.5 text-[15px]
                     text-[#14261b] outline-none transition
                     placeholder:text-slate-400
                     hover:border-[#c5d4c2]
                     focus:border-[#1b5d3a] focus:bg-white focus:ring-[3px] focus:ring-[#1b5d3a]/15"
            />
            {#if form.errors.password}
              <p id="password-error" class="text-sm text-red-700" role="alert">
                {form.errors.password}
              </p>
            {/if}
          </div>

          <!-- Remember + Forgot -->
          <div class="flex items-center justify-between gap-4 pt-0.5">
            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
              <input
                type="checkbox"
                bind:checked={form.remember}
                class="size-4 rounded border-[#c5d4c2] text-[#1b5d3a] accent-[#1b5d3a]
                       focus:ring-2 focus:ring-[#1b5d3a]/30"
              />
              Keep me signed in
            </label>

            <Link
              href="/forgot-password"
              class="text-sm font-semibold text-[#176b3b] transition hover:text-[#0b482b] hover:underline"
            >
              Forgot password?
            </Link>
          </div>

          <div class="space-y-2">
            <label for="accepted_terms" class="flex items-start gap-3 text-sm leading-6 text-slate-600">
              <input
                id="accepted_terms"
                type="checkbox"
                bind:checked={form.accepted_terms}
                required
                aria-invalid={form.errors.accepted_terms ? "true" : undefined}
                aria-describedby={form.errors.accepted_terms ? "terms-error" : undefined}
                class="mt-1 size-4 shrink-0 rounded border-[#c5d4c2] accent-[#1b5d3a] focus:ring-2 focus:ring-[#1b5d3a]/30"
              />
              <span>I have read and agree to the <a href="/policies" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#176b3b] underline underline-offset-2">Terms and Conditions</a> and acknowledge the privacy summary.</span>
            </label>
            {#if form.errors.accepted_terms || form.errors.terms_version}
              <p id="terms-error" class="text-sm text-red-700" role="alert">{form.errors.accepted_terms ?? form.errors.terms_version}</p>
            {/if}
            <input type="hidden" bind:value={form.terms_version} />
          </div>

          <!-- Submit -->
          <button
            type="submit"
            disabled={form.processing}
            class="group relative mt-1 w-full overflow-hidden rounded-2xl bg-[#1b5d3a] px-5 py-3.5
                   text-[15px] font-bold text-white
                   shadow-[0_8px_20px_-4px_rgba(27,93,58,0.35)]
                   transition duration-200
                   hover:-translate-y-0.5 hover:bg-[#154d30] hover:shadow-[0_12px_28px_-4px_rgba(27,93,58,0.4)]
                   focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1b5d3a]
                   active:translate-y-0
                   disabled:cursor-wait disabled:opacity-60 disabled:hover:translate-y-0 disabled:hover:shadow-[0_8px_20px_-4px_rgba(27,93,58,0.35)]"
          >
            <span class="relative z-10">
              {form.processing ? "Signing in…" : "Sign in"}
            </span>
            <!-- subtle shine on hover -->
            <span
              class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/10 to-transparent
                     transition-transform duration-500 group-hover:translate-x-full"
              aria-hidden="true"
            ></span>
          </button>
        </form>

        <SocialSignIn providers={socialProviders} role={selectedRole} termsVersion={termsVersion} />

        <!-- Footer -->
        <p class="mt-8 border-t border-[#e8eee3] pt-6 text-center text-sm text-slate-600">
          Don’t have an account?
          <Link
            href="/register"
            class="font-semibold text-[#176b3b] transition hover:text-[#0b482b] hover:underline"
          >
            Create one
          </Link>
          {#if selectedRole === "producer"}
            <span class="mx-2 text-slate-300">·</span><Link href="/login/customer" class="font-semibold text-[#176b3b] hover:underline">Customer sign in</Link>
          {:else}
            <span class="mx-2 text-slate-300">·</span><Link href="/login/producer" class="font-semibold text-[#176b3b] hover:underline">Producer sign in</Link>
          {/if}
        </p>
        {/if}
      </div>
    </div>
  </section>
</PortalLayout>
