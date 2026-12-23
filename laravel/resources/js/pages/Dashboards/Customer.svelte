<script>
  import { router, useForm } from "@inertiajs/svelte";
  import DashboardHelp from "../../components/DashboardHelp.svelte";
  import DashboardPagination from "../../components/DashboardPagination.svelte";
  import DashboardTabs from "../../components/DashboardTabs.svelte";
  import DashboardWelcome from "../../components/DashboardWelcome.svelte";
  import MessageInbox from "../../components/MessageInbox.svelte";
  import PortalLayout from "../../components/PortalLayout.svelte";
  import ProductImage from "../../components/ProductImage.svelte";
  import ProfileForm from "../../components/ProfileForm.svelte";
  import ReportPanel from "../../components/ReportPanel.svelte";
  import postalAddressData from "../../../data/kenya-postal-addresses.json";

  let { auth, access = {}, products = [], productPagination = {}, marketplaceFilters = {}, favoriteProductIds = [], orders = [], orderPagination = {}, orderStats = {}, producers = [], conversations = [], payments = [], flash } = $props();
  let activeView = $state("marketplace");
  let savedProductIds = $state(new Set());
  let favoriteRequests = $state({});
  let cartProductDetails = $state({});
  let selectedCategory = $state("all");
  let selectedFarm = $state("all");
  let priceRange = $state("all");
  let availability = $state("all");
  let sortBy = $state("popular");
  let productSearch = $state("");
  let cart = $state({});
  let orderForm = useForm({ items: [], delivery_address: "", delivery_postal_choice: "", payment_method: "mpesa_direct", payment_phone: "", delivery_mode: "standard" });
  let paymentPhonePrefilled = false;
  $effect(() => {
    if (!paymentPhonePrefilled && auth.user.phone) {
      orderForm.payment_phone = auth.user.phone;
      paymentPhonePrefilled = true;
    }
  });
  let postalAddressSearch = $state("");
  let filteredPostalAddresses = $derived(postalAddressData.addresses.filter((address) => `${address.office} ${address.code}`.toLowerCase().includes(postalAddressSearch.trim().toLowerCase())));
  let paymentReferenceForms = $state({});
  let referenceSubmitting = $state({});
  let acceptingQuotes = $state({});
  let quoteErrors = $state({});
  let reviewForms = $state({});
  let emailInquiryForm = useForm({ product_id: "", quantity: 1, message: "" });

  $effect(() => {
    savedProductIds = new Set(favoriteProductIds.map(String));
  });

  $effect(() => {
    for (const order of orders) {
      if (!paymentReferenceForms[order.id]) {
        paymentReferenceForms[order.id] = useForm({ reference: order.manual_payment_reference ?? "" });
      } else if (order.manual_payment_reference) {
        paymentReferenceForms[order.id].reference = order.manual_payment_reference;
      }

      if (!reviewForms[order.id]) {
        reviewForms[order.id] = useForm({
          rating: order.service_review?.rating ?? 5,
          comment: order.service_review?.comment ?? "",
        });
      } else if (order.service_review) {
        reviewForms[order.id].rating = order.service_review.rating;
        reviewForms[order.id].comment = order.service_review.comment;
      }
    }
  });
  let selectedProduct = $state(null);
  let selectedOrderId = $state(null);
  let productDialog = $state(null);
  let productTrigger = $state(null);
  let cartItems = $derived(Object.entries(cart)
    .filter(([productId, quantity]) => Number(quantity) > 0 && cartProductDetails[productId])
    .map(([productId, quantity]) => ({ ...cartProductDetails[productId], quantity: Number(quantity) })));
  let cartTotal = $derived(cartItems.reduce((total, item) => total + item.price * item.quantity, 0));
  let categories = $derived(marketplaceFilters.categories ?? [...new Set(products.map((product) => product.category).filter(Boolean))].sort((a, b) => a.localeCompare(b)));
  let visibleCategories = $derived(categories.slice(0, 5));
  let moreCategories = $derived(categories.slice(5));
  let farms = $derived(marketplaceFilters.farms ??
    [...new Map(products
      .filter((product) => product.farm_id)
      .map((product) => [String(product.farm_id), { id: String(product.farm_id), name: product.farm_name ?? "Local farm" }]))
      .values()]
        .sort((a, b) => a.name.localeCompare(b.name))
      );
  let filteredProducts = $derived.by(() => {
    const search = productSearch.trim().toLowerCase();
    const matchingProducts = products.filter((product) => {
      const matchesCategory = selectedCategory === "all" || product.category === selectedCategory;
      const matchesFarm = selectedFarm === "all" || String(product.farm_id) === selectedFarm;
      const matchesSaved = activeView !== "saved" || savedProductIds.has(String(product.id));
      const matchesSearch = `${product.name} ${product.category} ${product.farm_name ?? ""} ${product.producer_name ?? ""}`.toLowerCase().includes(search);
      const matchesPrice = priceRange === "under-100"
        ? product.price < 100
        : priceRange === "100-500"
          ? product.price >= 100 && product.price <= 500
          : priceRange === "over-500"
            ? product.price > 500
            : true;
      const matchesAvailability = availability === "well-stocked"
        ? product.quantity_remaining >= 10
        : availability === "low-stock"
          ? product.quantity_remaining < 10
          : true;

      return matchesCategory && matchesFarm && matchesSaved && matchesSearch && matchesPrice && matchesAvailability;
    });

    return matchingProducts.sort((first, second) => {
      if (sortBy === "price-low") return first.price - second.price;
      if (sortBy === "price-high") return second.price - first.price;
      if (sortBy === "name") return first.name.localeCompare(second.name);
      if (sortBy === "newest") return new Date(second.created_at ?? 0) - new Date(first.created_at ?? 0);
      return Number(second.quantity_sold ?? 0) - Number(first.quantity_sold ?? 0);
    });
  });

  // Small insights from data the page already receives
  let activeOrders = $derived(orderStats.active ?? orders.filter((o) => !["delivered", "cancelled"].includes(o.status)).length);
  let totalSpent = $derived(orderStats.total_spent ?? orders.filter((o) => o.status !== "cancelled").reduce((sum, o) => sum + Number(o.total_amount || 0), 0));
  let unreadMessages = $derived(conversations.reduce((total, conversation) => total + Number(conversation.unread_count || 0), 0));
  let notifications = $derived([
    ...orders.filter((order) => order.delivery_fee_quoted_at && !order.delivery_fee_accepted_at && order.status !== "cancelled").slice(0, 3).map((order) => ({
      id: `delivery-quote-${order.id}`,
      title: `Review delivery quote for order #${order.id}`,
      detail: `The quoted total is ${currency.format(Number(order.total_amount) + Number(order.delivery_fee))}. Accept it before confirming the order.`,
      view: "orders",
    })),
    ...orders.filter((order) => !["delivered", "cancelled"].includes(order.status)).slice(0, 3).map((order) => ({
      id: `order-${order.id}`,
      title: `Order #${order.id} is ${order.status.replaceAll("_", " ")}`,
      detail: order.payment_status === "awaiting_producer_confirmation" ? "Waiting for the producer to confirm your payment." : "Open your orders to see the latest details.",
      view: "orders",
    })),
  ]);
  let firstName = $derived((auth.user.full_name ?? "").trim().split(/\s+/)[0] || "there");
  let initials = $derived((auth.user.full_name ?? "?").split(" ").map((part) => part[0]).slice(0, 2).join("").toUpperCase());

  const currency = new Intl.NumberFormat("en-KE", { style: "currency", currency: "KES", maximumFractionDigits: 2 });

  const progress = ["pending", "confirmed", "processing", "ready", "shipped", "delivered"];
  const badge = {
    pending: "bg-amber-100 text-amber-800", confirmed: "bg-blue-100 text-blue-800", processing: "bg-indigo-100 text-indigo-800",
    ready: "bg-teal-100 text-teal-800", shipped: "bg-sky-100 text-sky-800", delivered: "bg-green-100 text-green-800", cancelled: "bg-red-100 text-red-700"
  };
  const badgeClass = (s) => badge[s] ?? "bg-slate-100 text-slate-700";

  const card = "rounded-2xl border border-[#e3ebe5] bg-white shadow-[0_8px_30px_-22px_rgba(24,69,42,.35)]";
  const btnPrimary = "rounded-xl bg-[#176b3b] px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#0b482b] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#176b3b] disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none";
  const field = "w-full rounded-xl border border-[#d6e0d8] bg-white px-4 py-2.5 text-sm placeholder:text-slate-400 focus:border-[#438150] focus:outline-none focus:ring-2 focus:ring-[#438150]/25";

  let tabs = $derived([
    { view: "marketplace", label: "Marketplace", icon: "▦", badge: cartItems.length || null },
    { view: "saved", label: "Saved", icon: "♡", count: savedProductIds.size },
    { view: "orders", label: "My orders", icon: "📦", count: orderPagination.total ?? orders.length },
    { view: "reports", label: "Reports", icon: "▤" },
    { view: "messages", label: "Messages", icon: "✉", count: unreadMessages || undefined },
    { view: "profile", label: "Account", icon: "♙" },
    { view: "help", label: "Help & guides", icon: "?" },
  ].filter((tab) => {
    if (["marketplace", "orders", "profile", "help"].includes(tab.view)) return true;
    if (tab.view === "saved") return access.favorites;
    if (tab.view === "messages") return access.messages;
    if (tab.view === "reports") return access.payments;
    return true;
  }));

  function resetFilters() {
    selectedCategory = "all";
    selectedFarm = "all";
    priceRange = "all";
    availability = "all";
    sortBy = "popular";
    productSearch = "";
  }

  function toggleFavorite(product) {
    const productId = String(product.id);
    if (favoriteRequests[productId]) return;

    favoriteRequests[productId] = true;
    const isSaved = savedProductIds.has(productId);
    const complete = () => { delete favoriteRequests[productId]; };

    if (isSaved) {
      router.delete(`/dashboard/favorites/${product.id}`, {
        preserveScroll: true,
        onFinish: complete,
      });
    } else {
      router.post(`/dashboard/favorites/${product.id}`, {}, {
        preserveScroll: true,
        onFinish: complete,
      });
    }
  }

  function addToCart(product) {
    const current = Number(cart[product.id] ?? 0);
    cartProductDetails[product.id] = product;
    cart[product.id] = Math.min(current + 1, product.quantity_remaining);
  }

  function whatsappOrderUrl(product) {
    let phone = String(product.producer_phone ?? "").replace(/\D/g, "");
    if (phone.startsWith("0")) phone = `254${phone.slice(1)}`;
    else if (/^[17]/.test(phone) && phone.length === 9) phone = `254${phone}`;
    const message = `Hello ${product.producer_name ?? "producer"}, I would like to order ${product.name} from ${product.farm_name ?? "your farm"}. Please confirm availability and delivery options. Listed price: ${currency.format(product.price)} per ${product.unit}.`;
    return `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
  }

  function visitPage(pageKey, page, only) {
    const url = new URL(window.location.href);
    url.searchParams.set(pageKey, String(page));
    router.get(url.toString(), {}, { only, preserveScroll: true, preserveState: true, replace: true });
  }

  function closeProductDetails() {
    selectedProduct = null;
    const trigger = productTrigger;
    productTrigger = null;
    window.requestAnimationFrame(() => trigger?.focus());
  }

  function openProductDetails(product, event) {
    productTrigger = event.currentTarget;
    emailInquiryForm.resetAndClearErrors();
    selectedProduct = product;
  }

  $effect(() => {
    if (selectedProduct && productDialog) {
      productDialog.focus();
    }
  });

  function setQuantity(product, value) {
    const quantity = Number(value);
    if (!Number.isFinite(quantity) || quantity <= 0) {
      delete cart[product.id];
      return;
    }
    cartProductDetails[product.id] = product;
    cart[product.id] = Math.min(quantity, product.quantity_remaining);
  }

  function placeOrder() {
    orderForm.items = cartItems.map((item) => ({ product_id: item.id, quantity: item.quantity }));
    orderForm.post("/dashboard/orders", {
      preserveScroll: true,
      onSuccess: () => {
        cart = {};
        cartProductDetails = {};
        orderForm.resetAndClearErrors();
        activeView = "orders";
      },
    });
  }

  function submitPaymentReference(order) {
    const form = paymentReferenceForms[order.id];
    if (!form || referenceSubmitting[order.id]) return;

    referenceSubmitting[order.id] = true;
    form.post(`/dashboard/orders/${order.id}/payment-reference`, {
      preserveScroll: true,
      onFinish: () => { delete referenceSubmitting[order.id]; },
    });
  }

  function acceptDeliveryQuote(order) {
    if (acceptingQuotes[order.id] || !order.delivery_fee_quoted_at || order.delivery_fee_accepted_at) return;

    acceptingQuotes[order.id] = true;
    delete quoteErrors[order.id];
    router.post(`/dashboard/orders/${order.id}/delivery-quote/accept`, {}, {
      preserveScroll: true,
      onError: (errors) => {
        quoteErrors[order.id] = Object.values(errors)[0] ?? "The delivery quote could not be accepted.";
      },
      onFinish: () => { delete acceptingQuotes[order.id]; },
    });
  }

  function emailProducerInquiry(event) {
    event.preventDefault();
    if (!selectedProduct?.producer_id || emailInquiryForm.processing) return;

    emailInquiryForm.product_id = selectedProduct.id;
    emailInquiryForm.quantity = Math.max(1, Number(cart[selectedProduct.id] ?? 1));
    emailInquiryForm.post(`/dashboard/producers/${selectedProduct.producer_id}/inquiries`, {
      preserveScroll: true,
      onSuccess: () => {
        closeProductDetails();
        activeView = "messages";
        emailInquiryForm.resetAndClearErrors();
      },
    });
  }

  function submitServiceReview(order) {
    const form = reviewForms[order.id];
    if (!form || form.processing) return;

    form.post(`/dashboard/orders/${order.id}/review`, { preserveScroll: true });
  }

  let checkingPayments = $state({});
  let retryingPayments = $state({});
  let paymentErrors = $state({});

  function queryMpesaPayment(payment) {
    if (checkingPayments[payment.id]) return;
    checkingPayments[payment.id] = true;
    delete paymentErrors[payment.id];
    router.post(`/dashboard/payments/${payment.id}/mpesa/query`, {}, {
      preserveScroll: true,
      preserveState: true,
      onError: (errors) => {
        paymentErrors[payment.id] = Object.values(errors).find(Boolean) ?? "Payment status could not be checked. Please try again shortly.";
      },
      onFinish: () => { delete checkingPayments[payment.id]; },
    });
  }

  function retryMpesaPayment(payment) {
    if (retryingPayments[payment.id]) return;
    retryingPayments[payment.id] = true;
    delete paymentErrors[payment.id];
    router.post(`/dashboard/payments/${payment.id}/mpesa/retry`, { phone: payment.phone }, {
      preserveScroll: true,
      onError: (errors) => {
        paymentErrors[payment.id] = Object.values(errors).find(Boolean) ?? "M-Pesa could not start this payment. Please try again.";
      },
      onFinish: () => { delete retryingPayments[payment.id]; },
    });
  }

  let cancelling = $state({});

  function cancelOrder(order) {
    if (cancelling[order.id]) return; // ignore repeat clicks while a request is in flight
    cancelling[order.id] = true;
    router.post(`/dashboard/orders/${order.id}/cancel`, {}, {
      preserveScroll: true,
      onFinish: () => delete cancelling[order.id],
    });
  }

  function formatDate(value) {
    return value ? new Intl.DateTimeFormat("en-KE", { dateStyle: "medium" }).format(new Date(value)) : "";
  }
</script>

<PortalLayout title="Customer dashboard" user={auth.user} {notifications} searchPlaceholder="Search products, farms, or categories..." onSearch={(query) => { productSearch = query; activeView = "marketplace"; }} onNavigate={(view) => (activeView = view)}>
  <section class="dashboard-shell mx-0 w-full max-w-none space-y-5 px-4 py-5 sm:px-6 lg:px-8 xl:px-10 lg:py-8" data-dashboard-role="customer">
    <DashboardWelcome accent="customer" eyebrow="Customer portal" title={`Welcome back, ${firstName}`} description="Fresh produce sourced directly from trusted farms.">
      {#snippet children()}
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
          <button type="button" class="rounded-2xl border border-white/15 bg-white/[0.09] px-3.5 py-3 text-left backdrop-blur transition hover:bg-white/[0.15]" onclick={() => (activeView = "orders")}>
            <span class="block text-[11px] font-semibold uppercase tracking-wide text-green-50/70">Active orders</span>
            <span class="mt-1 block text-xl font-extrabold tabular-nums">{activeOrders}</span>
          </button>
          <div class="rounded-2xl border border-white/15 bg-white/[0.09] px-3.5 py-3 backdrop-blur">
            <span class="block text-[11px] font-semibold uppercase tracking-wide text-green-50/70">Total spent</span>
            <span class="mt-1 block truncate text-xl font-extrabold tabular-nums">{currency.format(totalSpent).replace(".00", "")}</span>
          </div>
          <button type="button" class="col-span-2 rounded-2xl border border-white/15 bg-white/[0.09] px-3.5 py-3 text-left backdrop-blur transition hover:bg-white/[0.15] sm:col-span-1" onclick={() => (activeView = "marketplace")}>
            <span class="block text-[11px] font-semibold uppercase tracking-wide text-green-50/70">Products</span>
            <span class="mt-1 block text-xl font-extrabold tabular-nums">{productPagination.total ?? products.length}</span>
          </button>
        </div>
      {/snippet}
    </DashboardWelcome>

    <div class="grid items-start gap-5 lg:grid-cols-[220px_minmax(0,1fr)] xl:gap-6">
      <DashboardTabs
        tabs={tabs}
        activeView={activeView}
        onSelect={(view) => (activeView = view)}
        label="Customer dashboard sections"
        heading="Your account"
        description="Shop and manage your orders"
        accent="customer"
      />

      <div class="min-w-0">

        {#if flash?.status}
          <p class="mb-5 flex items-center gap-3 rounded-2xl border border-green-200 bg-green-50 px-5 py-3.5 text-sm font-medium text-green-900" role="status"><span aria-hidden="true">✓</span> {flash.status}</p>
        {/if}

        {#if activeView === "marketplace" || activeView === "saved"}
          <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
            <div class="min-w-0">
              <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                  <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#568268]">{activeView === "saved" ? "Your collection" : "Marketplace"}</p>
                  <h2 class="mt-1 text-xl font-extrabold tracking-tight text-[#173f32] sm:text-2xl">{activeView === "saved" ? "Saved products" : "Shop fresh from local farms"}</h2>
                </div>
                <p class="text-sm text-slate-500">{productPagination.total ?? products.length} fresh products</p>
              </div>

              <div class="mt-4 flex gap-2 overflow-x-auto pb-2" role="group" aria-label="Filter by category">
                <button type="button" aria-pressed={selectedCategory === "all"} class={`whitespace-nowrap rounded-full px-4 py-2 text-sm font-semibold transition ${selectedCategory === "all" ? "bg-[#176b4a] text-white shadow-sm" : "border border-[#dce7df] bg-white text-slate-600 hover:border-[#438150]"}`} onclick={() => (selectedCategory = "all")}>All products</button>
                {#each visibleCategories as category (category)}
                  <button type="button" aria-pressed={selectedCategory === category} class={`whitespace-nowrap rounded-full px-4 py-2 text-sm font-semibold transition ${selectedCategory === category ? "bg-[#176b4a] text-white shadow-sm" : "border border-[#dce7df] bg-white text-slate-600 hover:border-[#438150]"}`} onclick={() => (selectedCategory = category)}>{category}</button>
                {/each}
                {#if moreCategories.length > 0}
                  <label class="sr-only" for="more-categories">More product categories</label>
                  <select id="more-categories" class={`${field} w-auto min-w-28 rounded-full py-2`} value={moreCategories.includes(selectedCategory) ? selectedCategory : "more"} onchange={(event) => {
                    if (event.currentTarget.value !== "more") selectedCategory = event.currentTarget.value;
                  }}>
                    <option value="more" disabled>More categories</option>
                    {#each moreCategories as category (category)}
                      <option value={category}>{category}</option>
                    {/each}
                  </select>
                {/if}
              </div>

              <div class="mt-2 grid gap-2 rounded-2xl border border-[#e3ebe5] bg-white p-3 sm:grid-cols-2 xl:grid-cols-4">
                <label class="min-w-0">
                  <span class="sr-only">Filter by farm</span>
                  <select bind:value={selectedFarm} aria-label="Filter by farm" class={`${field} py-2.5`}>
                    <option value="all">All farms</option>
                    {#each farms as farm (farm.id)}
                      <option value={farm.id}>{farm.name}</option>
                    {/each}
                  </select>
                </label>
                <label class="min-w-0">
                  <span class="sr-only">Filter by price range</span>
                  <select bind:value={priceRange} aria-label="Filter by price range" class={`${field} py-2.5`}>
                    <option value="all">Any price</option>
                    <option value="under-100">Under KSh 100</option>
                    <option value="100-500">KSh 100–500</option>
                    <option value="over-500">Over KSh 500</option>
                  </select>
                </label>
                <label class="min-w-0">
                  <span class="sr-only">Filter by availability</span>
                  <select bind:value={availability} aria-label="Filter by availability" class={`${field} py-2.5`}>
                    <option value="all">Any availability</option>
                    <option value="well-stocked">10+ available</option>
                    <option value="low-stock">Low stock (under 10)</option>
                  </select>
                </label>
                <label class="min-w-0">
                  <span class="sr-only">Sort products</span>
                  <select bind:value={sortBy} aria-label="Sort products" class={`${field} py-2.5`}>
                    <option value="popular">Most popular</option>
                    <option value="newest">Recently added</option>
                    <option value="price-low">Price: low to high</option>
                    <option value="price-high">Price: high to low</option>
                    <option value="name">Name: A to Z</option>
                  </select>
                </label>
              </div>

              <div class="relative mt-3">
                <svg class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="M20 20l-4-4" /></svg>
                <input bind:value={productSearch} type="search" aria-label="Search products, farms, or categories" placeholder="Search fresh produce, farms, or categories" class={`${field} py-3 pl-11`} />
              </div>
              <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm text-slate-500">
                <p aria-live="polite">Showing {filteredProducts.length} matching products on this page; {productPagination.total ?? products.length} total</p>
                {#if selectedCategory !== "all" || selectedFarm !== "all" || priceRange !== "all" || availability !== "all" || sortBy !== "popular" || productSearch}
                  <button type="button" class="font-semibold text-[#176b4a] hover:underline" onclick={resetFilters}>Clear filters</button>
                {/if}
              </div>

          {#if (productPagination.total ?? products.length) === 0}
            <div class="mt-5 rounded-2xl border border-dashed border-[#cbd9ce] bg-white p-12 text-center">
              <p class="font-semibold">No products are available right now.</p>
              <p class="mt-2 text-sm text-slate-600">Please check back soon.</p>
            </div>
          {:else if filteredProducts.length === 0}
            <div class="mt-5 rounded-2xl border border-dashed border-[#cbd9ce] bg-white p-10 text-center">
              <p class="font-semibold text-[#173f32]">{activeView === "saved" ? "You have not saved any products yet." : "No products match these filters."}</p>
              <p class="mt-1 text-sm text-slate-500">{activeView === "saved" ? "Tap the heart on a marketplace listing to save it here." : "Try a different search or clear the selected filters."}</p>
              <button type="button" class={`${btnPrimary} mt-4`} onclick={resetFilters}>Clear filters</button>
            </div>
          {:else}
            <div class="mt-3 grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
              {#each filteredProducts as product (product.id)}
                {@const inBasket = Number(cart[product.id] ?? 0)}
                <article class={`${card} group overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-xl ${inBasket > 0 ? "ring-2 ring-[#176b3b]/40" : ""}`}>
                  <div class="relative overflow-hidden bg-[#edf4ee]">
                    <ProductImage src={product.image} name={product.name} category={product.category} className="h-36 w-full sm:h-40" imageClassName="transition duration-500 group-hover:scale-105" />
                    <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-[#176b4a] shadow">✓ {product.farm_name ?? "Local farm"}</span>
                    {#if product.quantity_remaining <= 10}
                      <span class="absolute right-3 top-3 rounded-full bg-amber-300 px-3 py-1 text-xs font-bold text-amber-950 shadow">Only {product.quantity_remaining} left</span>
                    {/if}
                  </div>
                  <div class="flex min-h-[230px] flex-col p-4">
                    <div class="flex items-start justify-between gap-2">
                      <h3 class="text-base font-extrabold text-[#1b3527]">
                        <button type="button" class="text-left hover:underline" onclick={(event) => openProductDetails(product, event)}>{product.name}</button>
                      </h3>
                      <span class="shrink-0 rounded-full bg-[#f0f6f1] px-2.5 py-1 text-[11px] font-semibold text-[#416650]">{product.category}</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{product.farm_name ?? "Local farm"}{product.producer_name ? ` · ${product.producer_name}` : ""}</p>
                    {#if product.producer_rating}
                      <p class="mt-1 text-xs font-semibold text-amber-700" aria-label={`${product.producer_rating} out of 5 stars from ${product.producer_review_count} service reviews`}>★ {product.producer_rating} · {product.producer_review_count} service review{product.producer_review_count === 1 ? "" : "s"}</p>
                    {:else}
                      <p class="mt-1 text-xs text-slate-500">No service reviews yet</p>
                    {/if}
                    {#if product.farm_location || product.farm_county}
                      <p class="mt-1 text-xs text-slate-500">⌖ {[product.farm_location, product.farm_county].filter(Boolean).join(", ")}</p>
                    {/if}
                    {#if product.description}
                      <p class="mt-3 line-clamp-2 text-xs leading-5 text-slate-600">{product.description}</p>
                    {/if}
                    <div class="mt-auto pt-4">
                      <p class="text-lg font-extrabold text-[#173f2a]">{currency.format(product.price)} <span class="text-xs font-medium text-slate-500">/ {product.unit}</span></p>
                      <p class="mt-1 text-xs text-slate-500">{product.quantity_remaining} {product.unit} available</p>
                      <div class="mt-3 grid grid-cols-[auto_auto_minmax(0,1fr)] gap-2">
                        <button type="button" class="rounded-xl border border-[#d6e0d8] px-3 py-2 text-sm font-semibold text-[#315940] hover:bg-[#f4f8f5]" aria-label={`View details for ${product.name}`} onclick={(event) => openProductDetails(product, event)}>Details</button>
                        {#if access.favorites}
                          <button type="button" class="rounded-xl border border-[#d6e0d8] px-3 py-2 text-sm font-semibold text-[#315940] hover:bg-[#f4f8f5] disabled:opacity-50" aria-pressed={savedProductIds.has(String(product.id))} aria-label={`${savedProductIds.has(String(product.id)) ? "Remove" : "Save"} ${product.name} ${savedProductIds.has(String(product.id)) ? "from" : "to"} favorites`} disabled={favoriteRequests[String(product.id)]} onclick={() => toggleFavorite(product)}>{savedProductIds.has(String(product.id)) ? "♥" : "♡"}</button>
                        {/if}
                        {#if access.ordering}
                          <button type="button" class={btnPrimary} disabled={inBasket >= product.quantity_remaining} onclick={() => addToCart(product)}>
                            {inBasket > 0 ? `In basket · Add more (${inBasket})` : "Add to basket"}
                          </button>
                        {:else}
                          <span class="rounded-xl bg-slate-100 px-3 py-2 text-center text-xs font-semibold text-slate-500">Ordering disabled</span>
                        {/if}
                      </div>
                      {#if product.producer_phone}
                        <a href={whatsappOrderUrl(product)} target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-[#b9ddc1] bg-[#f0faf2] px-3 py-2 text-sm font-bold text-[#176b3b] transition hover:bg-[#e2f5e6]">
                          <span aria-hidden="true">◉</span> Order via WhatsApp
                        </a>
                      {/if}
                    </div>
                  </div>
                </article>
              {/each}
            </div>
          {/if}
          <DashboardPagination
            pagination={productPagination}
            pageKey="products_page"
            label="Marketplace products"
            only={["products", "productPagination"]}
          />
        </div>

        <!-- Basket -->
        <aside class={`${card} p-4 xl:sticky xl:top-24`}>
          <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold">Your basket</h2>
            <span class="rounded-full bg-[#edf5e7] px-3 py-1 text-xs font-bold text-[#176b3b]">{cartItems.length} item{cartItems.length === 1 ? "" : "s"}</span>
          </div>
          {#if orderForm.errors.items}
            <p class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-800" role="alert">{orderForm.errors.items}</p>
          {/if}
          {#if cartItems.length === 0}
            <div class="mt-5 rounded-xl bg-[#f4f8f5] p-8 text-center">
              <span class="mx-auto grid size-12 place-items-center rounded-full bg-[#e7f3df]" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#176b3b" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.4 11h10.2L20 7H6.5M9 20h.01M17 20h.01" /></svg>
              </span>
              <p class="mt-3 font-semibold">Your basket is empty</p>
              <p class="mt-1 text-sm text-slate-500">Add products to start an order.</p>
            </div>
          {:else}
            <ul class="mt-3 divide-y divide-slate-100">
              {#each cartItems as item (item.id)}
                <li class="flex items-center gap-2.5 py-3">
                  <ProductImage src={item.image} name={item.name} category={item.category} className="size-14 shrink-0 rounded-xl" showLabel={false} />
                  <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{item.name}</p>
                    <p class="truncate text-xs text-slate-500">{item.farm_name ?? "Local farm"}</p>
                    <p class="mt-1 text-xs font-semibold text-[#315940]">{currency.format(item.price)} / {item.unit}</p>
                  </div>
                  <div class="flex shrink-0 items-center rounded-full border border-[#e0e9e1]">
                    <button type="button" class="grid size-8 place-items-center rounded-full text-slate-600 hover:bg-[#f1f6f1]" aria-label={`Remove one ${item.name}`} onclick={() => setQuantity(item, Number(cart[item.id]) - 1)}>−</button>
                    <input aria-label={`Quantity of ${item.name}`} class="w-9 border-0 bg-transparent p-0 text-center text-xs font-semibold focus:outline-none focus:ring-0" type="number" min="0.01" step="0.01" max={item.quantity_remaining} value={item.quantity} onchange={(event) => setQuantity(item, event.currentTarget.value)} />
                    <button type="button" class="grid size-8 place-items-center rounded-full text-slate-600 hover:bg-[#f1f6f1] disabled:cursor-not-allowed disabled:opacity-40" aria-label={`Add one ${item.name}`} disabled={item.quantity >= item.quantity_remaining} onclick={() => addToCart(item)}>+</button>
                  </div>
                </li>
              {/each}
            </ul>
            <div class="mt-3 border-t border-slate-200 pt-4">
              <div class="flex items-center justify-between gap-2"><span class="text-sm font-semibold text-slate-600">Subtotal</span><span class="text-sm font-semibold text-[#173f2a]">{currency.format(cartTotal)}</span></div>
              <div class="mt-2 flex items-center justify-between gap-2"><span class="text-sm font-semibold text-slate-600">Delivery fee</span><span class="text-sm font-semibold text-[#173f2a]">Producer quote after ordering</span></div>
              <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-200 pt-3"><span class="font-bold text-[#173f2a]">Product total</span><span class="text-xl font-extrabold text-[#173f2a]">{currency.format(cartTotal)}</span></div>
              <p class="mt-2 text-xs leading-5 text-slate-500">VAT is not calculated while verified Kenyan product tax categories and rates are pending.</p>
              <label for="delivery-postal-search" class="mt-5 block text-sm font-semibold">Find your Kenya postal town</label>
              <input id="delivery-postal-search" bind:value={postalAddressSearch} type="search" class={`${field} mt-1.5`} placeholder="Search by town, post office, or postal code" />
              <label for="delivery-postal-choice" class="mt-3 block text-sm font-semibold">Postal town / post office</label>
              <select id="delivery-postal-choice" bind:value={orderForm.delivery_postal_choice} class={`${field} mt-1.5`} required aria-invalid={orderForm.errors.delivery_postal_choice ? "true" : undefined} aria-describedby={orderForm.errors.delivery_postal_choice ? "delivery-postal-error" : undefined}>
                <option value="">Choose a Kenyan postal office</option>
                {#each filteredPostalAddresses as address (address.id)}
                  <option value={address.id}>{address.office} — {address.code}</option>
                {/each}
              </select>
              <p class="mt-1 text-xs text-slate-500">Choose the nearest postal town, then enter your actual street or estate details below.</p>
              {#if orderForm.errors.delivery_postal_choice}<p id="delivery-postal-error" class="mt-1 text-sm text-red-700" role="alert">{orderForm.errors.delivery_postal_choice}</p>{/if}
              <label for="delivery-address" class="mt-3 block text-sm font-semibold">Street, estate, building, and directions in Kenya</label>
              <textarea id="delivery-address" bind:value={orderForm.delivery_address} rows="3" maxlength="180" class={`${field} mt-1.5`} placeholder="House or building, street, estate, landmark" required aria-invalid={orderForm.errors.delivery_address ? "true" : undefined} aria-describedby={orderForm.errors.delivery_address ? "delivery-address-error" : undefined}></textarea>
              {#if orderForm.errors.delivery_address}
                <p id="delivery-address-error" class="mt-1 text-sm text-red-700" role="alert">{orderForm.errors.delivery_address}</p>
              {/if}
              <fieldset class="mt-5">
                <legend class="text-sm font-semibold">Delivery mode</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-3">
                  {#each [["standard", "Standard"], ["express", "Express"], ["pickup", "Pickup"]] as [value, label]}
                    <label class={`flex cursor-pointer items-center gap-2 rounded-xl border p-3 text-sm ${orderForm.delivery_mode === value ? "border-[#176b3b] bg-[#edf5e7]" : "border-slate-200 bg-white"}`}>
                      <input type="radio" bind:group={orderForm.delivery_mode} value={value} class="accent-[#176b3b]" />
                      <span class="font-semibold">{label}</span>
                    </label>
                  {/each}
                </div>
                {#if orderForm.errors.delivery_mode}<p class="mt-1 text-sm text-red-700" role="alert">{orderForm.errors.delivery_mode}</p>{/if}
                <p class="mt-2 text-xs leading-5 text-slate-500">Each producer will confirm availability and quote the delivery fee in your order.</p>
              </fieldset>
              <fieldset class="mt-5">
                <legend class="text-sm font-semibold">Payment method</legend>
                <label for="payment-method" class="mt-2 block text-sm font-semibold">Choose how you’ll pay</label>
                <select id="payment-method" bind:value={orderForm.payment_method} class={`${field} mt-1.5`}>
                  <option value="mpesa_direct">M-Pesa to the producer’s Till or Paybill</option>
                  <option value="pay_on_delivery">Pay on delivery</option>
                </select>
                {#if orderForm.errors.payment_method}<p class="mt-1 text-sm text-red-700" role="alert">{orderForm.errors.payment_method}</p>{/if}
                {#if orderForm.payment_method === "mpesa_direct"}
                  <label for="payment-phone" class="mt-4 block text-sm font-semibold">Your M-Pesa phone number</label>
                  <input id="payment-phone" bind:value={orderForm.payment_phone} type="tel" inputmode="tel" autocomplete="tel" maxlength="30" required placeholder="07xx xxx xxx" class={`${field} mt-1.5`} aria-invalid={orderForm.errors.payment_phone ? "true" : undefined} aria-describedby={orderForm.errors.payment_phone ? "payment-phone-error" : "payment-phone-help"} />
                  <p id="payment-phone-help" class="mt-1 text-xs text-slate-500">Enter the Kenyan number you’ll use to pay. It will be included with the order so the producer can match your transfer.</p>
                  {#if orderForm.errors.payment_phone}<p id="payment-phone-error" class="mt-1 text-sm text-red-700" role="alert">{orderForm.errors.payment_phone}</p>{/if}
                {/if}
              </fieldset>
              {#if access.ordering}
                <button type="button" class={`${btnPrimary} mt-4 w-full py-3.5 text-base`} disabled={!orderForm.delivery_address.trim() || !orderForm.delivery_postal_choice || orderForm.processing} onclick={placeOrder}>{orderForm.processing ? "Placing order…" : "Place order"}</button>
              {:else}
                <p class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900">Ordering is currently disabled for this account.</p>
              {/if}
              <p class="mt-3 text-center text-xs text-slate-500">You can cancel until the farmer starts preparing it.</p>
            </div>
          {/if}
        </aside>
      </div>
    {:else if activeView === "orders"}
      <section class="mt-8" aria-labelledby="orders-title">
        <h2 id="orders-title" class="text-2xl font-bold tracking-tight">Your orders</h2>
        <p class="mt-1 text-sm text-slate-500">Track every order from the farm to your door.</p>
        {#if (orderPagination.total ?? orders.length) === 0}
          <div class="mt-5 rounded-2xl border border-dashed border-[#cbd9ce] bg-white p-12 text-center">
            <p class="font-semibold">You have not placed an order yet.</p>
            <button type="button" class={`${btnPrimary} mt-5`} onclick={() => (activeView = "marketplace")}>Browse the marketplace</button>
          </div>
        {:else}
          <div class="mt-5 space-y-5">
            {#each orders as order (order.id)}
              {#if selectedOrderId === null}
                <button type="button" class={`${card} flex w-full flex-wrap items-center justify-between gap-4 p-5 text-left transition hover:border-[#9dbda5] hover:shadow-md`} onclick={() => (selectedOrderId = order.id)}>
                  <span class="min-w-0"><span class="block font-bold text-[#173f2a]">Order #{order.id}</span><span class="mt-1 block truncate text-sm text-slate-500">{formatDate(order.created_at)} · {order.items.length} item{order.items.length === 1 ? "" : "s"} · {order.delivery_address}</span></span>
                  <span class="flex items-center gap-3"><span class={`rounded-full px-3 py-1 text-sm font-bold capitalize ${badgeClass(order.status)}`}>{order.status}</span><span class="font-extrabold text-[#173f2a]">{currency.format(Number(order.total_amount) + (order.delivery_fee_accepted_at ? Number(order.delivery_fee) : 0))}</span><span class="font-bold text-[#176b3b]">View details →</span></span>
                </button>
              {:else if String(selectedOrderId) === String(order.id)}
              {@const step = progress.indexOf(order.status)}
              <article class={`${card} p-6`}>
                <button type="button" class="mb-4 text-sm font-bold text-[#176b3b] hover:underline" onclick={() => (selectedOrderId = null)}>← Back to all orders</button>
                <div class="flex flex-wrap items-start justify-between gap-3">
                  <div>
                    <h3 class="text-lg font-bold">Order #{order.id}</h3>
                    <p class="mt-1 text-sm text-slate-500">Placed {formatDate(order.created_at)} · {order.delivery_address}</p>
                  </div>
                  <span class={`rounded-full px-3 py-1 text-sm font-bold capitalize ${badgeClass(order.status)}`}>{order.status}</span>
                </div>

                {#if order.status !== "cancelled"}
                  <ol class="mt-5 grid grid-cols-6 gap-1" aria-label="Order progress">
                    {#each progress as p, i}
                      <li class="text-center">
                        <span class={`block h-1.5 rounded-full ${i <= step ? "bg-[#176b3b]" : "bg-slate-200"}`}></span>
                        <span class={`mt-1.5 block text-[11px] font-semibold capitalize ${i <= step ? "text-[#176b3b]" : "text-slate-400"}`}>{p}</span>
                      </li>
                    {/each}
                  </ol>
                {/if}

                <ul class="mt-5 divide-y divide-slate-100 rounded-xl bg-[#f8faf7] px-4">
                  {#each order.items as item}
                    <li class="flex flex-wrap justify-between gap-2 py-3 text-sm">
                      <span>{item.quantity} {item.unit} · {item.name}<span class="text-slate-500">{item.farm_name ? ` from ${item.farm_name}` : ""}</span></span>
                      <span class="font-semibold">{currency.format(item.subtotal)}</span>
                    </li>
                  {/each}
                </ul>
                {#if access.reviews && order.status === "delivered" && reviewForms[order.id]}
                  {@const reviewForm = reviewForms[order.id]}
                  <form class="mt-4 rounded-xl border border-[#e3ebe5] bg-white p-4" onsubmit={(event) => { event.preventDefault(); submitServiceReview(order); }}>
                    <fieldset>
                      <legend class="text-sm font-bold">{order.service_review ? "Update your service review" : "Rate this farm’s service"}</legend>
                      <div class="mt-2 flex gap-1" role="group" aria-label="Rate service from 1 to 5 stars">
                        {#each [1, 2, 3, 4, 5] as rating}
                          <button type="button" class="rounded-lg px-2 py-1 text-2xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-500" aria-label={`${rating} ${rating === 1 ? "star" : "stars"}`} aria-pressed={Number(reviewForm.rating) === rating} onclick={() => (reviewForm.rating = rating)}>{Number(reviewForm.rating) >= rating ? "★" : "☆"}</button>
                        {/each}
                      </div>
                    </fieldset>
                    <label class="mt-3 block text-sm font-semibold">Your comments
                      <textarea bind:value={reviewForm.comment} rows="3" maxlength="1500" class={`${field} resize-y`} placeholder="How was the farm’s service?"></textarea>
                    </label>
                    {#if reviewForm.errors.rating}<p class="mt-1 text-sm text-red-700" role="alert">{reviewForm.errors.rating}</p>{/if}
                    {#if reviewForm.errors.comment}<p class="mt-1 text-sm text-red-700" role="alert">{reviewForm.errors.comment}</p>{/if}
                    <button type="submit" class={`${btnPrimary} mt-3`} disabled={reviewForm.processing || !reviewForm.comment.trim()}>{reviewForm.processing ? "Saving…" : order.service_review ? "Update review" : "Submit review"}</button>
                  </form>
                {/if}
                <section class="mt-4 rounded-xl border border-[#e3ebe5] bg-white p-4" aria-label={`Order total for order ${order.id}`}>
                  <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt>Products subtotal</dt><dd class="font-semibold">{currency.format(order.total_amount)}</dd></div>
                    <div class="flex justify-between gap-3"><dt>Delivery fee ({order.delivery_mode})</dt><dd class="font-semibold">{order.delivery_fee_quoted_at ? currency.format(order.delivery_fee) : "Quote pending"}</dd></div>
                    {#if order.delivery_fee_quoted_at}
                      <div class="flex justify-between gap-3 border-t border-[#e3ebe5] pt-2 text-base font-extrabold"><dt>Total due</dt><dd>{currency.format(Number(order.total_amount) + Number(order.delivery_fee))}</dd></div>
                    {/if}
                  </dl>
                  {#if !order.delivery_fee_quoted_at && order.status !== "cancelled"}
                    <p class="mt-3 text-sm text-amber-800">The producer must confirm the delivery fee before you can confirm this order or submit payment.</p>
                  {:else if order.delivery_fee_quoted_at && !order.delivery_fee_accepted_at && order.status !== "cancelled" && order.payment_status !== "paid"}
                    <p class="mt-3 text-sm text-slate-600">Review the quoted fee and total. Accepting confirms that you agree to pay this amount.</p>
                    {#if access.payments}<button type="button" class={`${btnPrimary} mt-3`} disabled={acceptingQuotes[order.id]} onclick={() => acceptDeliveryQuote(order)}>{acceptingQuotes[order.id] ? "Accepting…" : "Accept delivery quote"}</button>{/if}
                    {#if quoteErrors[order.id]}<p class="mt-2 text-sm text-red-700" role="alert">{quoteErrors[order.id]}</p>{/if}
                  {:else if order.delivery_fee_accepted_at}
                    <p class="mt-2 text-xs text-green-800">Delivery quote accepted. The total due includes the quoted fee.</p>
                  {:else if order.payment_status === "paid"}
                    <p class="mt-2 text-xs text-slate-500">This order is already paid. Its delivery quote is shown for record keeping.</p>
                  {/if}
                </section>
                {#if access.payments}
                {#each payments.filter((payment) => payment.status !== "paid" && (payment.order_ids ?? []).map(String).includes(String(order.id))) as payment (payment.id)}
                  <article class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                    <div><p class="text-sm font-bold text-amber-950">M-Pesa payment: {payment.status}</p><p class="mt-0.5 text-xs text-amber-900/70">{payment.result_description ?? "Waiting for confirmation"} · {currency.format(payment.amount)}</p>{#if paymentErrors[payment.id]}<p class="mt-2 text-sm font-semibold text-red-800" role="alert">{paymentErrors[payment.id]}</p>{/if}</div>
                    {#if payment.status === "failed"}<button type="button" class="rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm font-bold text-amber-950 disabled:cursor-wait disabled:opacity-60" disabled={retryingPayments[payment.id]} onclick={() => retryMpesaPayment(payment)}>{retryingPayments[payment.id] ? "Retrying…" : "Retry payment"}</button>{:else}<button type="button" class="rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm font-bold text-amber-950 disabled:cursor-wait disabled:opacity-60" disabled={checkingPayments[payment.id]} onclick={() => queryMpesaPayment(payment)}>{checkingPayments[payment.id] ? "Checking…" : "Check status"}</button>{/if}
                  </article>
                {/each}
                <div class="mt-4 rounded-xl border border-[#e3ebe5] bg-white p-4">
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-bold text-[#173f2a]">Payment</p>
                    <span class={`rounded-full px-3 py-1 text-xs font-bold capitalize ${order.payment_status === "paid" ? "bg-green-100 text-green-800" : "bg-amber-100 text-amber-900"}`}>{order.payment_status.replaceAll("_", " ")}</span>
                  </div>
                  {#if order.payment_method === "mpesa_direct"}
                    <p class="mt-2 text-sm text-slate-600">Pay this farm directly. The producer will check the transaction in their M-Pesa account before confirming payment.</p>
                    {#if order.payment_phone}<p class="mt-2 text-sm font-semibold text-slate-700">Your M-Pesa number: {order.payment_phone}</p>{/if}
                    {#if order.delivery_fee_quoted_at && order.delivery_fee_accepted_at}
                      <p class="mt-2 text-sm font-bold text-[#173f2a]">Send {currency.format(Number(order.total_amount) + Number(order.delivery_fee))} total, including the accepted delivery fee.</p>
                    {/if}
                    {#if order.producer_payment?.business_number}
                      <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">Account type</dt><dd class="mt-1 font-semibold">{order.producer_payment.type === "paybill" ? "Paybill" : order.producer_payment.type === "phone" ? "M-Pesa phone transfer" : "Buy Goods Till"}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{order.producer_payment.type === "phone" ? "M-Pesa phone number" : order.producer_payment.type === "paybill" ? "Paybill number" : "Till number"}</dt><dd class="mt-1 font-semibold">{order.producer_payment.business_number}</dd></div>
                        {#if order.producer_payment.account_number}<div><dt class="text-xs font-semibold uppercase text-slate-500">Account number</dt><dd class="mt-1 font-semibold">{order.producer_payment.account_number}</dd></div>{/if}
                        {#if order.producer_payment.name}<div><dt class="text-xs font-semibold uppercase text-slate-500">Account name</dt><dd class="mt-1 font-semibold">{order.producer_payment.name}</dd></div>{/if}
                      </dl>
                    {:else}
                      <p class="mt-2 text-sm text-red-700" role="alert">This producer has not completed their payment details. Contact them before transferring money.</p>
                    {/if}
                    {#if order.payment_status !== "paid" && order.delivery_fee_quoted_at && order.delivery_fee_accepted_at && paymentReferenceForms[order.id]}
                      {#if !order.manual_payment_reference && order.status === "delivered"}
                        <div class="mt-4 rounded-xl bg-[#f4f8f5] p-3 text-xs leading-5 text-slate-600">
                          <p class="font-bold text-[#173f2a]">After you pay</p>
                          <ol class="mt-1 list-inside list-decimal space-y-1">
                            <li>Send the confirmed total to the producer’s M-Pesa details above.</li>
                            <li>Enter the M-Pesa receipt code below.</li>
                            <li>The producer checks the transfer and confirms the order as paid.</li>
                          </ol>
                        </div>
                      {/if}
                      {#if !order.manual_payment_reference && order.status !== "delivered"}
                        <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm leading-5 text-amber-900">Wait until your produce has shipped and the order is marked delivered. You can submit the M-Pesa receipt code after delivery.</p>
                      {/if}
                      {#if order.status === "delivered"}
                      <label for={`payment-reference-${order.id}`} class="mt-4 block text-sm font-semibold">M-Pesa transaction reference
                        <input id={`payment-reference-${order.id}`} bind:value={paymentReferenceForms[order.id].reference} maxlength="30" autocomplete="off" placeholder="e.g. QGH7..." class={`${field} mt-1.5`} aria-invalid={paymentReferenceForms[order.id].errors.reference ? "true" : undefined} />
                        {#if paymentReferenceForms[order.id].errors.reference}<span class="mt-1 block text-sm font-normal text-red-700" role="alert">{paymentReferenceForms[order.id].errors.reference}</span>{/if}
                      </label>
                      <button type="button" class="mt-3 rounded-xl border border-[#d6e0d8] px-4 py-2 text-sm font-bold text-[#315940] hover:bg-[#f4f8f5] disabled:opacity-50" disabled={referenceSubmitting[order.id] || paymentReferenceForms[order.id].processing || !paymentReferenceForms[order.id].reference.trim()} onclick={() => submitPaymentReference(order)}>{referenceSubmitting[order.id] ? "Submitting…" : order.manual_payment_reference ? "Update reference" : "Submit payment reference"}</button>
                      {/if}
                      {#if order.manual_payment_reference}<p class="mt-2 rounded-xl bg-amber-50 p-3 text-xs leading-5 text-amber-900">Receipt code <span class="font-mono font-bold">{order.manual_payment_reference}</span> submitted{order.manual_payment_submitted_at ? ` on ${formatDate(order.manual_payment_submitted_at)}` : ""}. Your order stays unpaid until the producer verifies the transfer and confirms it.</p>{/if}
                    {/if}
                  {:else if order.payment_method === "pay_on_delivery"}
                    <p class="mt-2 text-sm text-slate-600">Pay on delivery. The producer will confirm receipt after delivering your order.</p>
                    {#if order.delivery_fee_quoted_at && order.delivery_fee_accepted_at}
                      <p class="mt-2 text-sm font-bold text-[#173f2a]">Amount due on delivery: {currency.format(Number(order.total_amount) + Number(order.delivery_fee))}</p>
                    {/if}
                  {:else}
                    <p class="mt-2 text-sm text-slate-600">This order uses the existing M-Pesa gateway. Check the payment status above; do not make a second transfer unless the payment is marked failed.</p>
                  {/if}
                </div>
                {:else}
                  <p class="mt-4 rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-600">Payment management is disabled for this account.</p>
                {/if}
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                  {#if access.ordering && ["pending", "confirmed", "processing"].includes(order.status)}
                    <button type="button" class="rounded-xl border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60" disabled={cancelling[order.id]} onclick={() => cancelOrder(order)}>{cancelling[order.id] ? "Cancelling…" : "Cancel order"}</button>
                  {/if}
                  {#if access.payments}<a href={`/dashboard/orders/${order.id}/receipt`} class="rounded-xl border border-[#d6e0d8] bg-white px-4 py-2 text-sm font-bold text-[#315940] hover:bg-[#f4f8f5]">Download receipt (PDF)</a>{/if}
                </div>
                {#if order.delivery_fee > 0 || order.courier_name || order.tracking_number || order.estimated_delivery_at}
                  <dl class="mt-4 grid gap-3 rounded-xl bg-[#f4f8f5] p-4 text-sm sm:grid-cols-2">
                    {#if order.delivery_fee > 0}
                      <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Quoted delivery fee</dt><dd class="mt-1 font-semibold text-[#173f2a]">{currency.format(order.delivery_fee)} <span class="font-normal text-slate-500">({order.delivery_fee_accepted_at ? "included in total due" : "awaiting your acceptance"})</span></dd></div>
                    {/if}
                    {#if order.courier_name}
                      <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Courier</dt><dd class="mt-1 font-semibold text-[#173f2a]">{order.courier_name}</dd></div>
                    {/if}
                    {#if order.tracking_number}
                      <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tracking number</dt><dd class="mt-1 break-all font-semibold text-[#173f2a]">{order.tracking_number}</dd></div>
                    {/if}
                    {#if order.estimated_delivery_at}
                      <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Estimated delivery</dt><dd class="mt-1 font-semibold text-[#173f2a]">{new Intl.DateTimeFormat("en-KE", { dateStyle: "medium", timeStyle: "short" }).format(new Date(order.estimated_delivery_at))}</dd></div>
                    {/if}
                  </dl>
                {/if}
              </article>
              {/if}
            {/each}
          </div>
          <DashboardPagination
            pagination={orderPagination}
            pageKey="orders_page"
            label="Order history"
            only={["orders", "orderPagination"]}
          />
        {/if}
      </section>
    {:else if activeView === "reports"}
      <section class="mt-8">
        <h2 class="text-2xl font-bold tracking-tight">My reports</h2>
        <ReportPanel accent="customer" />
      </section>
    {:else if activeView === "profile"}
      <section class="mt-8">
        <h2 class="text-2xl font-bold tracking-tight">My profile</h2>
        <ProfileForm user={auth.user} accent="customer" />
      </section>
    {:else if activeView === "messages"}
      <section class="mt-8">
        <h2 class="text-2xl font-bold tracking-tight">Messages with producers</h2>
        <p class="mb-5 mt-1 text-sm text-slate-500">Ask a farmer about their harvest or an order.</p>
        <MessageInbox user={auth.user} {producers} {conversations} {errors} accent="customer" />
      </section>
    {:else if activeView === "help"}
      <DashboardHelp role="customer" />
    {/if}
      </div>
    </div>
  </section>
  {#if selectedProduct}
    <dialog
      bind:this={productDialog}
      open
      aria-labelledby="product-dialog-title"
      onkeydown={(event) => {
        if (event.key === "Escape") {
          closeProductDetails();
        }
      }}
      class="fixed inset-0 z-50 m-0 flex h-full max-h-none w-full max-w-none items-center justify-center overflow-y-auto border-0 bg-black/60 p-4 backdrop:bg-transparent"
    >
      <section class="w-full max-w-xl overflow-hidden rounded-3xl bg-white shadow-2xl">
        <div class="relative bg-[#edf4ee]">
          <ProductImage src={selectedProduct.image} name={selectedProduct.name} category={selectedProduct.category} className="h-56 w-full sm:h-72" />
          <button type="button" class="absolute right-4 top-4 grid size-10 place-items-center rounded-full bg-white/95 text-xl font-bold text-[#173f2a] shadow" aria-label="Close product details" onclick={closeProductDetails}>×</button>
        </div>
        <div class="p-6 sm:p-8">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#568268]">{selectedProduct.category}</p>
              <h2 id="product-dialog-title" class="mt-2 text-2xl font-extrabold text-[#173f2a]">{selectedProduct.name}</h2>
            </div>
            <span class="rounded-full bg-[#f0f6f1] px-3 py-1 text-sm font-semibold text-[#416650]">{selectedProduct.quantity_remaining} {selectedProduct.unit} available</span>
          </div>
          <p class="mt-3 text-lg font-extrabold text-[#173f2a]">{currency.format(selectedProduct.price)} <span class="text-sm font-medium text-slate-500">/ {selectedProduct.unit}</span></p>
          {#if selectedProduct.description}
            <p class="mt-4 whitespace-pre-line leading-7 text-slate-600">{selectedProduct.description}</p>
          {/if}
          <dl class="mt-5 grid gap-3 rounded-2xl bg-[#f4f8f5] p-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Farm</dt><dd class="mt-1 font-semibold text-[#173f2a]">{selectedProduct.farm_name ?? "Local farm"}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Producer</dt><dd class="mt-1 font-semibold text-[#173f2a]">{selectedProduct.producer_name ?? "Local producer"}</dd></div>
            {#if selectedProduct.farm_location || selectedProduct.farm_county}
              <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Location</dt><dd class="mt-1 font-semibold text-[#173f2a]">{[selectedProduct.farm_location, selectedProduct.farm_county].filter(Boolean).join(", ")}</dd></div>
            {/if}
          </dl>
          {#if selectedProduct.producer_rating}
            <p class="mt-4 text-sm font-semibold text-amber-700">Producer service rating: ★ {selectedProduct.producer_rating} / 5 <span class="font-normal text-slate-500">({selectedProduct.producer_review_count} reviews)</span></p>
          {/if}
          <form class="mt-5 rounded-2xl border border-[#e3ebe5] bg-[#fbfcfa] p-4" onsubmit={emailProducerInquiry}>
            <h3 class="font-bold text-[#173f2a]">Order directly from the farm</h3>
            <p class="mt-1 text-sm text-slate-600">Email the producer to ask about availability, bulk quantities, or arranging a direct farm order.</p>
            <label class="mt-3 block text-sm font-semibold">Message to the producer
              <textarea bind:value={emailInquiryForm.message} rows="3" maxlength="2000" class={`${field} resize-y`} placeholder={`Hello, I’m interested in ordering ${selectedProduct.name}. Please contact me about availability and delivery.`}></textarea>
            </label>
            {#if emailInquiryForm.errors.message}<p class="mt-1 text-sm text-red-700" role="alert">{emailInquiryForm.errors.message}</p>{/if}
            {#if emailInquiryForm.errors.product_id}<p class="mt-1 text-sm text-red-700" role="alert">{emailInquiryForm.errors.product_id}</p>{/if}
            <button type="submit" class={`${btnPrimary} mt-3 w-full sm:w-auto`} disabled={!emailInquiryForm.message.trim() || emailInquiryForm.processing}>{emailInquiryForm.processing ? "Sending email…" : "Email producer about direct order"}</button>
          </form>
          <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button type="button" class="rounded-xl border border-[#d6e0d8] px-5 py-3 text-sm font-semibold text-[#315940] hover:bg-[#f4f8f5]" onclick={closeProductDetails}>Continue browsing</button>
            <button
              type="button"
              class={btnPrimary}
              disabled={Number(cart[selectedProduct.id] ?? 0) >= selectedProduct.quantity_remaining}
              onclick={() => addToCart(selectedProduct)}
            >
              {Number(cart[selectedProduct.id] ?? 0) > 0 ? "Add one more to basket" : "Add to basket"}
            </button>
          </div>
        </div>
      </section>
    </dialog>
  {/if}
</PortalLayout>
