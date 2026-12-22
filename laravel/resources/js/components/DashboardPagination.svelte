<script>
  import { router } from "@inertiajs/svelte";

  let { pagination = {}, pageKey, label, only = [] } = $props();

  function visitPage(page) {
    const url = new URL(window.location.href);
    url.searchParams.set(pageKey, String(page));

    router.get(url.toString(), {}, {
      only,
      preserveScroll: true,
      preserveState: true,
      replace: true,
    });
  }
</script>

{#if pagination.lastPage > 1}
  <nav class="mt-5 flex flex-wrap items-center justify-between gap-3" aria-label={`${label} pagination`}>
    <p class="text-sm text-slate-600" role="status" aria-live="polite">
      Showing {pagination.firstItem} to {pagination.lastItem} of {pagination.total}
    </p>
    <div class="flex items-center gap-2">
      <button
        type="button"
        class="min-h-10 rounded-lg border border-[#d6e0d8] bg-white px-3 py-2 text-sm font-semibold text-[#315940] transition hover:bg-[#f4f8f5] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#438150] disabled:cursor-not-allowed disabled:opacity-50"
        aria-label={`Previous ${label.toLowerCase()} page`}
        disabled={pagination.currentPage <= 1}
        onclick={() => visitPage(pagination.currentPage - 1)}
      >
        Previous
      </button>
      <span class="min-w-20 text-center text-sm font-semibold text-slate-600">Page {pagination.currentPage} of {pagination.lastPage}</span>
      <button
        type="button"
        class="min-h-10 rounded-lg border border-[#d6e0d8] bg-white px-3 py-2 text-sm font-semibold text-[#315940] transition hover:bg-[#f4f8f5] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#438150] disabled:cursor-not-allowed disabled:opacity-50"
        aria-label={`Next ${label.toLowerCase()} page`}
        disabled={pagination.currentPage >= pagination.lastPage}
        onclick={() => visitPage(pagination.currentPage + 1)}
      >
        Next
      </button>
    </div>
  </nav>
{/if}