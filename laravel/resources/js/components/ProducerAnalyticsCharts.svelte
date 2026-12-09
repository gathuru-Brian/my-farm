<script>
  import { onDestroy, onMount } from "svelte";
  import Chart from "chart.js/auto";

  let { data = [], products = [] } = $props();
  let revenueCanvas;
  let inventoryCanvas;
  let range = $state(30);
  let revenueChart;
  let inventoryChart;
  let themeObserver;

  let visibleData = $derived(data.slice(-range));
  const inventoryLabels = ["Healthy stock", "Low stock", "Unavailable"];
  let inventoryCounts = $derived([
    products.filter((product) => product.status === "available" && Number(product.quantity_remaining) > 5).length,
    products.filter((product) => product.status === "available" && Number(product.quantity_remaining) <= 5 && Number(product.quantity_remaining) > 0).length,
    products.filter((product) => product.status !== "available" || Number(product.quantity_remaining) <= 0).length,
  ]);
  const dateLabel = (date) => new Intl.DateTimeFormat("en-KE", { day: "numeric", month: "short" }).format(new Date(`${date}T00:00:00`));

  function syncChartTheme() {
    const dark = document.documentElement.dataset.dashboardTheme === "dark";
    const textColor = dark ? "#c4d2c7" : "#64748b";
    const gridColor = dark ? "rgba(228, 238, 230, .12)" : "rgba(23, 48, 38, .08)";

    for (const chart of [revenueChart, inventoryChart]) {
      if (!chart) continue;
      chart.options.color = textColor;
      chart.options.plugins.legend.labels.color = textColor;
      chart.update("none");
    }

    if (revenueChart) {
      for (const scale of Object.values(revenueChart.options.scales)) {
        scale.ticks.color = textColor;
        scale.title.color = textColor;
        scale.grid.color = gridColor;
      }
    }
  }

  onMount(() => {
    revenueChart = new Chart(revenueCanvas, {
      type: "line",
      data: {
        labels: visibleData.map((point) => dateLabel(point.date)),
        datasets: [
          {
            label: "Revenue (KES)",
            data: visibleData.map((point) => Number(point.revenue)),
            borderColor: "#a84c2d",
            backgroundColor: "rgba(168, 76, 45, .12)",
            fill: true,
            tension: 0.3,
            yAxisID: "revenue",
          },
          {
            label: "Orders",
            data: visibleData.map((point) => Number(point.orders)),
            borderColor: "#2f754b",
            backgroundColor: "rgba(47, 117, 75, .1)",
            tension: 0.3,
            yAxisID: "orders",
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: "index", intersect: false },
        plugins: { legend: { position: "bottom", labels: { usePointStyle: true, padding: 18 } } },
        scales: {
          x: { grid: { display: false }, ticks: { maxTicksLimit: range === 7 ? 7 : range === 30 ? 10 : 12 } },
          revenue: { type: "linear", position: "left", beginAtZero: true, title: { display: true, text: "Revenue (KES)" } },
          orders: { type: "linear", position: "right", beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: "Orders" }, grid: { drawOnChartArea: false } },
        },
      },
    });

    inventoryChart = new Chart(inventoryCanvas, {
      type: "doughnut",
      data: {
        labels: inventoryLabels,
        datasets: [{ data: inventoryCounts, backgroundColor: ["#2f754b", "#d99a3b", "#94a3b8"], borderWidth: 0 }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: "68%",
        plugins: { legend: { position: "bottom", labels: { usePointStyle: true, padding: 16 } } },
      },
    });

    syncChartTheme();
    themeObserver = new MutationObserver(syncChartTheme);
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ["data-dashboard-theme"] });
  });

  $effect(() => {
    const labels = visibleData.map((point) => dateLabel(point.date));
    const revenue = visibleData.map((point) => Number(point.revenue));
    const orders = visibleData.map((point) => Number(point.orders));
    const tickLimit = range === 7 ? 7 : range === 30 ? 10 : 12;
    if (revenueChart) {
      revenueChart.data.labels = labels;
      revenueChart.data.datasets[0].data = revenue;
      revenueChart.data.datasets[1].data = orders;
      revenueChart.options.scales.x.ticks.maxTicksLimit = tickLimit;
      revenueChart.update();
    }

    if (inventoryChart) {
      inventoryChart.data.datasets[0].data = inventoryCounts;
      inventoryChart.update();
    }
  });

  onDestroy(() => {
    themeObserver?.disconnect();
    revenueChart?.destroy();
    inventoryChart?.destroy();
  });
</script>

<section class="grid gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(260px,1fr)]" aria-label="Sales and inventory charts">
  <article class="rounded-2xl border border-[#e3ebe5] bg-white p-5 sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div><h3 class="font-bold">Sales and orders</h3><p class="mt-1 text-sm text-slate-500">Daily revenue from your products and order volume.</p></div>
      <div class="flex gap-1 rounded-xl bg-[#f1f5ef] p-1" role="group" aria-label="Sales chart range">
        {#each [7, 30, 90] as days}
          <button type="button" aria-pressed={range === days} class={`rounded-lg px-2.5 py-1.5 text-xs font-bold ${range === days ? "bg-white text-[#174b32] shadow-sm" : "text-slate-500"}`} onclick={() => (range = days)}>{days}D</button>
        {/each}
      </div>
    </div>
    <div class="relative mt-5 h-72 w-full" role="img" aria-label={`Revenue and orders for the last ${range} days`}>
      <canvas bind:this={revenueCanvas} aria-hidden="true"></canvas>
    </div>
  </article>
  <article class="rounded-2xl border border-[#e3ebe5] bg-white p-5 sm:p-6">
    <h3 class="font-bold">Inventory health</h3>
    <p class="mt-1 text-sm text-slate-500">Listings grouped by current stock status.</p>
    <div class="relative mx-auto mt-5 h-64 max-w-sm" role="img" aria-label="Inventory breakdown: healthy stock, low stock and unavailable products">
      <canvas bind:this={inventoryCanvas} aria-hidden="true"></canvas>
    </div>
    <ul class="sr-only">
      {#each inventoryLabels as label, index}
        <li>{label}: {inventoryCounts[index]} products</li>
      {/each}
    </ul>
    <p class="mt-2 text-center text-xs text-slate-500">Low stock means five or fewer units remain.</p>
  </article>
</section>
<table class="sr-only">
  <caption>Daily sales and orders</caption>
  <thead><tr><th>Date</th><th>Revenue in KES</th><th>Orders</th></tr></thead>
  <tbody>
    {#each visibleData as point (point.date)}
      <tr><th>{dateLabel(point.date)}</th><td>{point.revenue}</td><td>{point.orders}</td></tr>
    {/each}
  </tbody>
</table>
