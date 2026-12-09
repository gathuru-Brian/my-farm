<script>
  let { accent = "customer" } = $props();
  const buttonClass = $derived(accent === "producer"
    ? "inline-flex items-center justify-center rounded-xl bg-[#8e482f] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#713722]"
    : "inline-flex items-center justify-center rounded-xl bg-[#176b3b] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#0b482b]");
  const today = new Date();
  const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
  const asDateInput = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
  let from = $state(asDateInput(startOfMonth));
  let to = $state(asDateInput(today));
  let validRange = $derived(Boolean(from && to && from <= to));

  function reportHref(format) {
    return `/dashboard/reports/${format}?${new URLSearchParams({ from, to })}`;
  }
</script>

<section class="mt-5 rounded-2xl border border-[#e3ebe5] bg-white p-5 sm:p-6" aria-labelledby="report-panel-title">
  <h3 id="report-panel-title" class="text-lg font-bold">Download reports</h3>
  <p class="mt-1 text-sm leading-6 text-slate-600">Export only your own orders and sales for the selected dates. VAT is not calculated while verified tax categories and rates are pending.</p>
  <div class="mt-4 grid gap-4 sm:grid-cols-2">
    <label for="report-from" class="text-sm font-semibold">From
      <input id="report-from" type="date" bind:value={from} class="mt-1.5 w-full rounded-xl border border-[#d6e0d8] bg-white px-4 py-2.5 text-sm" />
    </label>
    <label for="report-to" class="text-sm font-semibold">To
      <input id="report-to" type="date" bind:value={to} class="mt-1.5 w-full rounded-xl border border-[#d6e0d8] bg-white px-4 py-2.5 text-sm" />
    </label>
  </div>
  {#if !validRange}<p class="mt-2 text-sm text-red-700" role="alert">Choose a valid date range.</p>{/if}
  <p class="mt-2 text-xs text-slate-500">Reports are limited to one year and 5,000 orders per download.</p>
  <div class="mt-4 flex flex-wrap gap-3">
    <a href={validRange ? reportHref("pdf") : undefined} aria-disabled={!validRange} class={`${buttonClass} ${validRange ? "" : "pointer-events-none opacity-50"}`}>Download PDF</a>
    <a href={validRange ? reportHref("xlsx") : undefined} aria-disabled={!validRange} class={`inline-flex items-center justify-center rounded-xl border border-[#d6e0d8] bg-white px-4 py-2.5 text-sm font-bold text-[#315940] transition hover:bg-[#f4f8f5] ${validRange ? "" : "pointer-events-none opacity-50"}`}>Download Excel</a>
  </div>
</section>
