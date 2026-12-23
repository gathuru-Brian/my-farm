<script>
  let { providers = {}, intent = "login", role = "customer", termsVersion = "", acceptedTerms = false } = $props();
  let termsMessage = $state(false);
  const options = [
    { id: "google", label: "Google", mark: "G" },
    { id: "facebook", label: "Facebook", mark: "f" },
    { id: "github", label: "GitHub", mark: "⌘" },
  ];
  const configuredCount = $derived(options.filter((option) => providers[option.id]).length);

  function startSocial(provider) {
    if (!providers[provider]) return;
    if (intent === "register" && !acceptedTerms) {
      termsMessage = true;
      return;
    }
    termsMessage = false;
    const query = new URLSearchParams({ intent });
    if (intent === "login") {
      query.set("role", role);
    } else {
      query.set("role", role);
      query.set("accepted_terms", "1");
      query.set("terms_version", termsVersion);
    }
    window.location.assign(`/auth/${provider}/redirect?${query.toString()}`);
  }
</script>

<section class="mt-6" aria-label="Social sign in options">
  <div class="relative flex items-center justify-center">
    <span class="h-px flex-1 bg-[#e5ece5]"></span>
    <span class="px-3 text-xs font-semibold uppercase tracking-wide text-slate-400">or continue with</span>
    <span class="h-px flex-1 bg-[#e5ece5]"></span>
  </div>
  <div class="mt-4 grid grid-cols-3 gap-2">
    {#each options as option (option.id)}
      <button type="button" disabled={!providers[option.id]} onclick={() => startSocial(option.id)} class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-[#dce7df] bg-white px-2 py-2 text-sm font-semibold text-[#2c4434] transition hover:border-[#9cbea1] hover:bg-[#f7faf6] disabled:cursor-not-allowed disabled:opacity-50" aria-label={`${option.label}${providers[option.id] ? " sign in" : " sign in not configured"}`}>
        <span class="grid size-5 place-items-center rounded-full border border-[#dce7df] text-xs font-extrabold" aria-hidden="true">{option.mark}</span>
        <span>{option.label}</span>
      </button>
    {/each}
  </div>
  {#if termsMessage}
    <p class="mt-2 text-xs text-red-700" role="alert">Accept the terms above before creating an account.</p>
  {:else if configuredCount === 0}
    <p class="mt-2 text-center text-xs text-slate-500">Social sign in will be available after the provider credentials are configured.</p>
  {/if}
</section>
