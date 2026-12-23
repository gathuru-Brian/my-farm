<script>
  import { onDestroy } from "svelte";
  import { useForm } from "@inertiajs/svelte";

  let { user, accent = "customer" } = $props();
  const isProducer = $derived(user.role === "producer");
  const inputClass = "mt-1.5 w-full rounded-xl border border-[#d6e0d8] bg-white px-4 py-2.5 text-sm focus:border-[#438150] focus:outline-none focus:ring-2 focus:ring-[#438150]/25";
  const buttonClass = $derived(accent === "producer"
    ? "rounded-xl bg-[#8e482f] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#713722] disabled:cursor-not-allowed disabled:opacity-60"
    : "rounded-xl bg-[#176b3b] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#0b482b] disabled:cursor-not-allowed disabled:opacity-60");

  function profileDefaults() {
    return {
      full_name: user.full_name ?? "",
      username: user.username ?? "",
      phone: user.phone ?? "",
      profile_photo: null,
      mpesa_account_type: user.mpesa_account_type ?? "",
      mpesa_business_number: user.mpesa_business_number ?? "",
      mpesa_account_number: user.mpesa_account_number ?? "",
      mpesa_account_name: user.mpesa_account_name ?? "",
    };
  }

  let form = useForm(profileDefaults());
  let photoPreview = $state(null);
  let previewObjectUrl = null;

  $effect(() => {
    if (!previewObjectUrl) photoPreview = user.profile_photo_url ?? null;
  });

  function choosePhoto(event) {
    const file = event.currentTarget.files?.[0] ?? null;
    form.profile_photo = file;

    if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
    previewObjectUrl = file ? URL.createObjectURL(file) : null;
    photoPreview = previewObjectUrl ?? user.profile_photo_url ?? null;
  }

  function saveProfile(event) {
    event.preventDefault();
    form.transform((data) => isProducer ? data : {
      full_name: data.full_name,
      username: data.username,
      phone: data.phone,
      profile_photo: data.profile_photo,
    });
    form.put("/dashboard/profile", {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        form.profile_photo = null;
        form.clearErrors();
      },
    });
  }

  onDestroy(() => {
    if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
  });
</script>

<form onsubmit={saveProfile} class="mt-5 grid gap-5 rounded-2xl border border-[#e3ebe5] bg-white p-5 sm:p-6">
  <div class="flex flex-wrap items-center gap-4">
    {#if photoPreview}
      <img src={photoPreview} alt={`${form.full_name || "Your"} profile`} class="size-20 rounded-full border-2 border-[#dfe9df] object-cover" />
    {:else}
      <div class="grid size-20 place-items-center rounded-full bg-[#e7f3df] text-xl font-extrabold text-[#173f2a]" aria-hidden="true">
        {(form.full_name || "?").split(/\s+/).map((part) => part[0]).slice(0, 2).join("").toUpperCase()}
      </div>
    {/if}
    <div class="min-w-0 flex-1">
      <label for="profile-photo" class="block text-sm font-semibold">Profile photo</label>
      <input id="profile-photo" type="file" accept="image/jpeg,image/png,image/webp" onchange={choosePhoto} class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#edf5e7] file:px-3 file:py-2 file:font-semibold file:text-[#173f2a]" />
      <p class="mt-1 text-xs text-slate-500">JPG, PNG, or WebP; maximum 5 MB.</p>
      {#if form.errors.profile_photo}<p class="mt-1 text-sm text-red-700" role="alert">{form.errors.profile_photo}</p>{/if}
    </div>
  </div>

  <div class="grid gap-4 sm:grid-cols-2">
    <label class="text-sm font-semibold" for="profile-full-name">Full name
      <input id="profile-full-name" bind:value={form.full_name} maxlength="150" required autocomplete="name" class={inputClass} aria-invalid={form.errors.full_name ? "true" : undefined} />
      {#if form.errors.full_name}<span class="mt-1 block text-sm font-normal text-red-700" role="alert">{form.errors.full_name}</span>{/if}
    </label>
    <label class="text-sm font-semibold" for="profile-username">Username
      <input id="profile-username" bind:value={form.username} maxlength="40" minlength="3" autocomplete="username" placeholder="e.g. greenvalleyfarm" class={inputClass} aria-invalid={form.errors.username ? "true" : undefined} />
      {#if form.errors.username}<span class="mt-1 block text-sm font-normal text-red-700" role="alert">{form.errors.username}</span>{/if}
    </label>
    <label class="text-sm font-semibold" for="profile-phone">Phone
      <input id="profile-phone" bind:value={form.phone} maxlength="30" autocomplete="tel" placeholder="07xx xxx xxx" class={inputClass} aria-invalid={form.errors.phone ? "true" : undefined} />
      {#if form.errors.phone}<span class="mt-1 block text-sm font-normal text-red-700" role="alert">{form.errors.phone}</span>{/if}
    </label>
    <div class="text-sm font-semibold">
      Email
      <div class={`${inputClass} cursor-not-allowed bg-slate-50 text-slate-600`}>{user.email}</div>
      <p class="mt-1 text-xs font-normal text-slate-500">Contact support to change your sign-in email.</p>
    </div>
  </div>

  {#if isProducer}
    <fieldset class="grid gap-4 rounded-xl border border-[#e3ebe5] p-4 sm:grid-cols-2">
      <legend class="px-1 text-sm font-bold">Direct M-Pesa payments</legend>
      <p class="text-xs leading-5 text-slate-600 sm:col-span-2">Customers pay directly to the Till, Paybill, or M-Pesa phone you enter here. Modern Farms does not collect these direct transfers. After payment, customers submit the M-Pesa receipt code on their order; check your own M-Pesa account before confirming it.</p>
      <label class="text-sm font-semibold" for="mpesa-account-type">Account type
        <select id="mpesa-account-type" value={form.mpesa_account_type} onchange={(event) => { form.mpesa_account_type = event.currentTarget.value; if (!form.mpesa_account_type) { form.mpesa_business_number = ""; form.mpesa_account_number = ""; form.mpesa_account_name = ""; } else if (form.mpesa_account_type !== "paybill") { form.mpesa_account_number = ""; } }} class={inputClass}>
          <option value="">Not set up</option>
          <option value="till">Buy Goods Till</option>
          <option value="paybill">Paybill</option>
          <option value="phone">M-Pesa phone (Send Money)</option>
        </select>
        {#if form.errors.mpesa_account_type}<span class="mt-1 block text-sm font-normal text-red-700" role="alert">{form.errors.mpesa_account_type}</span>{/if}
      </label>
      {#if form.mpesa_account_type}
        <label class="text-sm font-semibold" for="mpesa-business-number">{form.mpesa_account_type === "phone" ? "M-Pesa phone number" : form.mpesa_account_type === "paybill" ? "Paybill number" : "Buy Goods Till number"}
          <input id="mpesa-business-number" bind:value={form.mpesa_business_number} maxlength="30" inputmode={form.mpesa_account_type === "phone" ? "tel" : "numeric"} autocomplete={form.mpesa_account_type === "phone" ? "tel" : "off"} placeholder={form.mpesa_account_type === "phone" ? "07xx xxx xxx" : "Enter the business number"} required class={inputClass} aria-invalid={form.errors.mpesa_business_number ? "true" : undefined} />
          {#if form.errors.mpesa_business_number}<span class="mt-1 block text-sm font-normal text-red-700" role="alert">{form.errors.mpesa_business_number}</span>{/if}
        </label>
      {/if}
      {#if form.mpesa_account_type && form.mpesa_business_number && form.mpesa_account_name && (form.mpesa_account_type !== "paybill" || form.mpesa_account_number)}
        <p class="rounded-xl border border-green-200 bg-green-50 px-3 py-2 text-xs font-semibold text-green-800 sm:col-span-2">Direct M-Pesa details are ready. Customers will see them on orders from your farms.</p>
      {:else if !form.mpesa_account_type}
        <p class="rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600 sm:col-span-2">Choose an account type to enable direct M-Pesa payments. Customers can still select pay on delivery.</p>
      {/if}
      {#if form.mpesa_account_type === "paybill"}
        <label class="text-sm font-semibold" for="mpesa-account-number">Customer account number
          <input id="mpesa-account-number" bind:value={form.mpesa_account_number} maxlength="50" required class={inputClass} />
          {#if form.errors.mpesa_account_number}<span class="mt-1 block text-sm font-normal text-red-700" role="alert">{form.errors.mpesa_account_number}</span>{/if}
        </label>
      {/if}
      {#if form.mpesa_account_type}
        <label class="text-sm font-semibold" for="mpesa-account-name">Account name
          <input id="mpesa-account-name" bind:value={form.mpesa_account_name} maxlength="150" required class={inputClass} />
          {#if form.errors.mpesa_account_name}<span class="mt-1 block text-sm font-normal text-red-700" role="alert">{form.errors.mpesa_account_name}</span>{/if}
        </label>
      {/if}
    </fieldset>
  {/if}

  <div class="flex flex-wrap items-center gap-3">
    <button type="submit" class={buttonClass} disabled={form.processing}>{form.processing ? "Saving profile…" : "Save profile"}</button>
    {#if form.recentlySuccessful}<span class="text-sm font-semibold text-green-700" role="status">Profile saved.</span>{/if}
  </div>
</form>
