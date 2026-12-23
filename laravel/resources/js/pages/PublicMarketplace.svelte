<script>
  import { router, Link } from "@inertiajs/svelte";
  import DashboardPagination from "../components/DashboardPagination.svelte";
  import ProductImage from "../components/ProductImage.svelte";
  import SiteFooter from "../components/SiteFooter.svelte";
  import SiteHeader from "../components/SiteHeader.svelte";

  let { auth, products = [], categories = [], farms = [], filters = {}, pagination = {} } = $props();
  let search = $state("");
  let selectedCategory = $state("");
  let selectedFarm = $state("");
  let minPrice = $state("");
  let maxPrice = $state("");
  let sort = $state("newest");

  $effect(() => {
    search = filters.search ?? "";
    selectedCategory = filters.category ?? "";
    selectedFarm = String(filters.farm_id ?? "");
    minPrice = filters.min_price ?? "";
    maxPrice = filters.max_price ?? "";
    sort = filters.sort ?? "newest";
  });

  const currency = new Intl.NumberFormat("en-KE", { style: "currency", currency: "KES", maximumFractionDigits: 2 });
  const paginationProps = $derived({
    currentPage: pagination.currentPage ?? 1,
    lastPage: pagination.lastPage ?? 1,
    firstItem: pagination.firstItem ?? 0,
    lastItem: pagination.lastItem ?? 0,
    total: pagination.total ?? 0,
  });

  function visitMarketplace(clear = false) {
    const params = clear ? {} : {
      search: search.trim() || undefined,
      category: selectedCategory || undefined,
      farm_id: selectedFarm || undefined,
      min_price: minPrice || undefined,
      max_price: maxPrice || undefined,
      sort: sort !== "newest" ? sort : undefined,
    };

    router.get("/marketplace", params, {
      only: ["products", "categories", "farms", "filters", "pagination"],
      preserveState: false,
      preserveScroll: false,
      replace: true,
    });
  }

  function submitFilters(event) {
    event.preventDefault();
    visitMarketplace();
  }

  function clearFilters() {
    search = "";
    selectedCategory = "";
    selectedFarm = "";
    minPrice = "";
    maxPrice = "";
    sort = "newest";
    visitMarketplace(true);
  }
</script>

<svelte:head>
  <title>Browse farm produce | Modern Farms</title>
  <meta name="description" content="Search fresh produce from active local farms. Compare listings and explore product and farm details before ordering." />
</svelte:head>

<div class="marketing-page min-h-screen bg-[#f7f9f5]">
  <SiteHeader user={auth?.user} />
  <main>
    <section class="relative isolate overflow-hidden bg-gradient-to-br from-[#073c29] via-[#0c5437] to-[#1f7449] text-white">
      <div class="pointer-events-none absolute -right-24 -top-28 -z-10 size-[28rem] rounded-full border border-white/10"></div>
      <div class="mx-auto max-w-7xl px-5 py-12 sm:py-16 lg:px-8 lg:py-20">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-[#b8e16b]">The Modern Farms marketplace</p>
        <div class="mt-3 flex flex-wrap items-end justify-between gap-5">
          <div class="max-w-2xl">
            <h1 class="text-3xl font-extrabold tracking-[-.04em] sm:text-5xl">Fresh from farms near you.</h1>
            <p class="mt-3 max-w-xl text-sm leading-6 text-emerald-50/80 sm:text-base">Browse available produce, compare prices, and learn about the farms behind each listing. Sign in when you’re ready to order.</p>
          </div>
          <div class="rounded-2xl border border-white/15 bg-white/10 px-5 py-4 backdrop-blur">
            <span class="block text-xs font-semibold uppercase tracking-wide text-emerald-50/65">Available listings</span>
            <span class="mt-1 block text-3xl font-extrabold tabular-nums">{pagination.total ?? 0}</span>
          </div>
        </div>
      </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-8 sm:py-10 lg:px-8" aria-labelledby="marketplace-listings-title">
      <form class="rounded-3xl border border-[#e1e9de] bg-white p-4 shadow-sm sm:p-5" onsubmit={submitFilters}>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
          <label class="sm:col-span-2 lg:col-span-2">
            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Search listings</span>
            <input bind:value={search} type="search" maxlength="100" placeholder="Product, farm, or location" class="w-full rounded-xl border border-[#d6e0d8] bg-[#fbfcfa] px-4 py-3 text-sm text-[#173026] outline-none focus:border-[#438150] focus:ring-2 focus:ring-[#438150]/20" />
          </label>
          <label>
            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Category</span>
            <select bind:value={selectedCategory} class="w-full rounded-xl border border-[#d6e0d8] bg-[#fbfcfa] px-3 py-3 text-sm text-[#173026]">
              <option value="">All categories</option>
              {#each categories as category (category)}<option value={category}>{category}</option>{/each}
            </select>
          </label>
          <label>
            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Farm</span>
            <select bind:value={selectedFarm} class="w-full rounded-xl border border-[#d6e0d8] bg-[#fbfcfa] px-3 py-3 text-sm text-[#173026]">
              <option value="">All farms</option>
              {#each farms as farm (farm.id)}<option value={farm.id}>{farm.name}</option>{/each}
            </select>
          </label>
          <label>
            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Sort by</span>
            <select bind:value={sort} class="w-full rounded-xl border border-[#d6e0d8] bg-[#fbfcfa] px-3 py-3 text-sm text-[#173026]">
              <option value="newest">Newest</option>
              <option value="price-low">Price: low to high</option>
              <option value="price-high">Price: high to low</option>
              <option value="name">Name: A to Z</option>
            </select>
          </label>
        </div>
        <div class="mt-3 flex flex-wrap items-end gap-3">
          <label class="w-36">
            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Min price (KES)</span>
            <input bind:value={minPrice} type="number" min="0" step="0.01" placeholder="Any" class="w-full rounded-xl border border-[#d6e0d8] bg-[#fbfcfa] px-3 py-3 text-sm text-[#173026]" />
          </label>
          <label class="w-36">
            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Max price (KES)</span>
            <input bind:value={maxPrice} type="number" min="0" step="0.01" placeholder="Any" class="w-full rounded-xl border border-[#d6e0d8] bg-[#fbfcfa] px-3 py-3 text-sm text-[#173026]" />
          </label>
          <button type="submit" class="min-h-11 rounded-xl bg-[#176b3b] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#0b482b]">Apply filters</button>
          {#if search || selectedCategory || selectedFarm || minPrice || maxPrice || sort !== "newest"}
            <button type="button" class="min-h-11 rounded-xl border border-[#d6e0d8] px-5 py-3 text-sm font-bold text-[#315940] hover:bg-[#f4f8f5]" onclick={clearFilters}>Clear</button>
          {/if}
        </div>
      </form>

      <div class="mt-8 flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 id="marketplace-listings-title" class="text-2xl font-extrabold tracking-tight text-[#173026]">Available products</h2>
          <p class="mt-1 text-sm text-slate-500" aria-live="polite">{pagination.total ?? 0} product{(pagination.total ?? 0) === 1 ? "" : "s"} available from active local farms</p>
        </div>
        <p class="text-xs font-semibold text-slate-500">Listings update as producers change stock.</p>
      </div>

      {#if products.length}
        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          {#each products as product (product.id)}
            <article class="group overflow-hidden rounded-3xl border border-[#e1e9de] bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
              <Link href={`/products/${product.id}`} class="block">
                <div class="relative h-52 overflow-hidden bg-[#edf5e7]">
                  <ProductImage src={product.image} name={product.name} category={product.category} className="h-full w-full" imageClassName="transition duration-500 group-hover:scale-105" />
                  <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-[#176b3b] shadow">Available</span>
                </div>
                <div class="p-4">
                  <p class="text-xs font-bold uppercase tracking-wide text-[#568268]">{product.category}</p>
                  <h3 class="mt-1 truncate text-lg font-extrabold text-[#173026]">{product.name}</h3>
                  <p class="mt-1 truncate text-sm text-slate-500">{product.farm.name}{product.farm.county ? ` · ${product.farm.county}` : product.farm.location ? ` · ${product.farm.location}` : ""}</p>
                  <div class="mt-4 flex items-end justify-between gap-2">
                    <p class="font-extrabold text-[#173f2a]">{currency.format(product.price)} <span class="text-xs font-semibold text-slate-500">/ {product.unit}</span></p>
                    <span class="text-xs font-semibold text-slate-500">{product.quantity_remaining} {product.unit} left</span>
                  </div>
                </div>
              </Link>
              <div class="px-4 pb-4">
                <Link href={`/products/${product.id}`} class="inline-flex w-full items-center justify-center rounded-xl border border-[#cfe0d0] px-4 py-2.5 text-sm font-bold text-[#176b3b] transition hover:bg-[#f2f8ef]">View product</Link>
              </div>
            </article>
          {/each}
        </div>
        <DashboardPagination pagination={paginationProps} pageKey="products_page" label="Marketplace products" only={["products", "categories", "farms", "filters", "pagination"]} />
      {:else}
        <div class="mt-5 rounded-3xl border border-dashed border-[#cbd9ce] bg-white px-6 py-16 text-center">
          <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-[#e8f3e4] text-3xl" aria-hidden="true">🌱</span>
          <h3 class="mt-4 text-lg font-extrabold text-[#173026]">No matching products</h3>
          <p class="mt-2 text-sm text-slate-500">Try a different search or remove a filter to see more listings.</p>
          <button type="button" class="mt-5 rounded-xl bg-[#176b3b] px-5 py-3 text-sm font-bold text-white hover:bg-[#0b482b]" onclick={clearFilters}>Show all available products</button>
        </div>
      {/if}
    </section>
  </main>
  <SiteFooter />
</div>
