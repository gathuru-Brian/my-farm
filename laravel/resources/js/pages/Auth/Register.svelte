<script>
  import { Link, useForm } from "@inertiajs/svelte";
  import PortalLayout from "../../components/PortalLayout.svelte";
  import SocialSignIn from "../../components/SocialSignIn.svelte";

  let { termsVersion = "", socialProviders = {} } = $props();
  let selectedRole = $state(null);
  let form = useForm({
    full_name: "",
    email: "",
    phone: "",
    role: "customer",
    password: "",
    password_confirmation: "",
    accepted_terms: false,
    terms_version: ""
  });

  $effect(() => {
    form.terms_version = termsVersion;
  });

  const roleInfo = {
    customer: {
      eyebrow: "Customer marketplace",
      title: "Shop directly from local farms",
      description: "Browse fresh listings, save favourites, place orders, track fulfilment, and leave service reviews.",
    },
    producer: {
      eyebrow: "Producer workspace",
      title: "Grow your farm business",
      description: "Create a farm profile, publish listings, manage inventory and delivery, fulfil customer orders, and view sales analytics.",
    },
  };

  function chooseRole(role) {
    selectedRole = role;
    form.role = role;
  }

  function submit(event) {
    event.preventDefault();
    form.post("/register");
  }
</script>

<PortalLayout title="Create account">
  <section class="auth-shell flex min-h-[calc(100vh-8.5rem)] items-center justify-center px-5 py-12 sm:py-16">
    <div class="auth-card grid w-full max-w-6xl overflow-hidden rounded-[2rem] border lg:grid-cols-[0.85fr_1.15fr]">
      <aside class="relative hidden overflow-hidden bg-gradient-to-br from-[#073c29] via-[#0a4b32] to-[#176b3b] p-10 text-white lg:flex lg:min-h-[720px] lg:flex-col lg:justify-between">
        <div class="pointer-events-none absolute -right-20 -top-16 size-72 rounded-full border border-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-20 size-80 rounded-full bg-[#9bd65a]/10 blur-2xl"></div>
        <a href="/" class="relative inline-flex items-center gap-3" aria-label="Modern Farms home">
          <span class="grid size-12 place-items-center rounded-2xl bg-[#a6d94f] text-3xl" aria-hidden="true">🌱</span>
          <span><span class="block text-lg font-extrabold">Modern Farms</span><span class="text-[10px] font-bold tracking-[.18em] text-emerald-100/70">FRESH · LOCAL · TRUSTED</span></span>
        </a>
        <div class="relative max-w-sm py-10">
          <p class="text-xs font-bold uppercase tracking-[.2em] text-[#b8e16b]">Join the marketplace</p>
          <h2 class="mt-4 text-4xl font-extrabold leading-tight tracking-[-.04em]">Fresh starts with a good connection.</h2>
          <p class="mt-4 text-sm leading-6 text-emerald-50/75">Create an account to discover local produce or bring your farm’s harvest to more customers.</p>
          <div class="mt-8 space-y-3 text-sm font-semibold text-emerald-50/90">
            <p class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full bg-white/10 text-[#b8e16b]">✓</span>Shop from active local farms</p>
            <p class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full bg-white/10 text-[#b8e16b]">✓</span>Manage listings and orders in one place</p>
          </div>
        </div>
        <p class="relative text-xs text-emerald-100/60">Supporting a stronger farm-to-market community.</p>
      </aside>
      <div class="p-6 sm:p-10 lg:p-12">
      {#if !selectedRole}
        <p class="inline-flex items-center gap-2 rounded-full bg-[#edf5e7] px-3 py-1.5 text-xs font-bold uppercase tracking-[.16em] text-[#438150]"><span aria-hidden="true">✦</span> Join the marketplace</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">How will you use Modern Farms?</h1>
        <p class="mt-2 leading-6 text-slate-600">Choose the workspace that matches your goal.</p>
        <div class="mt-7 grid gap-3 sm:grid-cols-2">
          {#each [{ value: "customer", icon: "⌑", label: "Customer", copy: "Discover farms and order fresh produce" }, { value: "producer", icon: "⌂", label: "Producer", copy: "Sell products and manage fulfilment" }] as option}
            <button type="button" onclick={() => chooseRole(option.value)} class="group rounded-2xl border border-[#dce7df] bg-white p-5 text-left transition hover:-translate-y-0.5 hover:border-[#76a27f] hover:bg-[#f8faf6]">
              <span class="grid size-11 place-items-center rounded-xl bg-[#e7f1df] text-xl text-[#176b3b]" aria-hidden="true">{option.icon}</span>
              <span class="mt-4 block text-base font-extrabold text-[#173f2a]">{option.label}</span>
              <span class="mt-1 block text-sm leading-5 text-slate-500">{option.copy}</span>
              <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-[#176b3b]">Continue <span aria-hidden="true">→</span></span>
            </button>
          {/each}
        </div>
        <p class="mt-7 border-t border-[#edf0e9] pt-6 text-center text-sm text-slate-600">Already registered? <Link href="/login" class="font-bold text-[#176b3b] hover:underline">Sign in</Link></p>
      {:else}
      <button type="button" onclick={() => { selectedRole = null; }} class="text-sm font-bold text-[#176b3b] hover:underline">← Change account type</button>
      <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-[#edf5e7] px-3 py-1.5 text-xs font-bold uppercase tracking-[.16em] text-[#438150]"><span aria-hidden="true">✦</span> {roleInfo[selectedRole].eyebrow}</p>
      <h1 class="mt-3 text-3xl font-bold tracking-tight">{roleInfo[selectedRole].title}</h1>
      <p class="mt-2 leading-6 text-slate-600">{roleInfo[selectedRole].description}</p>
      <h2 class="mt-5 text-lg font-extrabold tracking-tight text-[#173f2a]">Your account details</h2>

      <form class="mt-7 space-y-5" onsubmit={submit}>
        <div>
          <label for="full_name" class="mb-2 block text-sm font-semibold text-[#263c2e]">Full name</label>
          <input id="full_name" bind:value={form.full_name} autocomplete="name" required
            class="w-full rounded-xl border border-[#dce7df] bg-white px-4 py-3.5 outline-none placeholder:text-slate-400" />
          {#if form.errors.full_name}<p class="mt-2 text-sm text-red-700" role="alert">{form.errors.full_name}</p>{/if}
        </div>

        <div>
          <label for="email" class="mb-2 block text-sm font-semibold text-[#263c2e]">Email address</label>
          <input id="email" bind:value={form.email} type="email" autocomplete="email" required
            class="w-full rounded-xl border border-[#dce7df] bg-white px-4 py-3.5 outline-none placeholder:text-slate-400" />
          {#if form.errors.email}<p class="mt-2 text-sm text-red-700" role="alert">{form.errors.email}</p>{/if}
        </div>

        <div>
          <label for="phone" class="mb-2 block text-sm font-semibold text-[#263c2e]">Phone number <span class="font-normal text-slate-500">(optional)</span></label>
          <input id="phone" bind:value={form.phone} type="tel" autocomplete="tel"
            class="w-full rounded-xl border border-[#dce7df] bg-white px-4 py-3.5 outline-none placeholder:text-slate-400" />
          {#if form.errors.phone}<p class="mt-2 text-sm text-red-700" role="alert">{form.errors.phone}</p>{/if}
        </div>

        <fieldset>
          <legend class="mb-2 text-sm font-semibold text-[#263c2e]">I want to join as a</legend>
          <div class="grid grid-cols-2 gap-3">
            {#each [{ value: "customer", label: "Customer" }, { value: "producer", label: "Producer" }] as option}
              <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-[#dce7df] bg-white px-4 py-3.5 text-sm font-semibold transition-colors hover:border-[#a9c9a9] hover:bg-[#f8faf6]">
                <input type="radio" bind:group={form.role} value={option.value} class="accent-[#176b3b]" />
                {option.label}
              </label>
            {/each}
          </div>
          {#if form.errors.role}<p class="mt-2 text-sm text-red-700" role="alert">{form.errors.role}</p>{/if}
        </fieldset>

        <div>
          <label for="password" class="mb-2 block text-sm font-semibold text-[#263c2e]">Password</label>
          <input id="password" bind:value={form.password} type="password" autocomplete="new-password" required minlength="8"
            class="w-full rounded-xl border border-[#dce7df] bg-white px-4 py-3.5 outline-none placeholder:text-slate-400" />
          <p class="mt-2 text-xs text-slate-500">Use at least 8 characters.</p>
          {#if form.errors.password}<p class="mt-2 text-sm text-red-700" role="alert">{form.errors.password}</p>{/if}
        </div>

        <div>
          <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-[#263c2e]">Confirm password</label>
          <input id="password_confirmation" bind:value={form.password_confirmation} type="password" autocomplete="new-password" required
            class="w-full rounded-xl border border-[#dce7df] bg-white px-4 py-3.5 outline-none placeholder:text-slate-400" />
        </div>

        <div>
          <label for="accepted_terms" class="flex items-start gap-3 text-sm leading-6 text-slate-600">
            <input id="accepted_terms" bind:checked={form.accepted_terms} type="checkbox" required
              aria-invalid={form.errors.accepted_terms ? "true" : undefined}
              aria-describedby={form.errors.accepted_terms ? "terms-error" : undefined}
              class="mt-1 size-4 shrink-0 accent-[#176b3b]" />
            <span>I have read and agree to the <a href="/policies" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#176b3b] underline underline-offset-2">Terms and Conditions</a> and acknowledge the privacy summary.</span>
          </label>
          {#if form.errors.accepted_terms || form.errors.terms_version}
            <p id="terms-error" class="mt-2 text-sm text-red-700" role="alert">{form.errors.accepted_terms ?? form.errors.terms_version}</p>
          {/if}
          <input type="hidden" bind:value={form.terms_version} />
        </div>

        <button type="submit" disabled={form.processing}
          class="w-full rounded-xl bg-[#1b5d3a] px-5 py-3.5 font-bold text-white shadow-sm shadow-[#1b5d3a]/15 hover:-translate-y-0.5 hover:bg-[#12472d] disabled:cursor-wait disabled:opacity-60">
          {form.processing ? "Creating account…" : "Create account"}
        </button>
      </form>

      <SocialSignIn providers={socialProviders} intent="register" role={form.role} {termsVersion} acceptedTerms={form.accepted_terms} />

      <p class="mt-7 border-t border-[#edf0e9] pt-6 text-center text-sm text-slate-600">
        Already registered? <Link href="/login" class="font-bold text-[#176b3b] hover:underline">Sign in</Link>
      </p>
      {/if}
      </div>
    </div>
  </section>
</PortalLayout>
