<script>
  import { onDestroy, onMount } from "svelte";
  import Chart from "chart.js/auto";

  let { data = [], range = 7 } = $props();
  let canvas;
  let chart;
  let themeObserver;

  const dateLabel = (date) => new Intl.DateTimeFormat("en-KE", {
    day: "numeric",
    month: "short",
  }).format(new Date(`${date}T00:00:00`));

  const chartData = () => ({
    labels: data.map((point) => dateLabel(point.date)),
    datasets: [
      {
        label: "Landing-page visits",
        data: data.map((point) => Number(point.visits)),
        borderColor: "#34765b",
        backgroundColor: "rgba(52, 118, 91, .12)",
        pointBackgroundColor: "#34765b",
        yAxisID: "count",
        tension: 0.3,
      },
      {
        label: "Customer orders",
        data: data.map((point) => Number(point.orders)),
        borderColor: "#df8b2c",
        backgroundColor: "rgba(223, 139, 44, .12)",
        pointBackgroundColor: "#df8b2c",
        yAxisID: "count",
        tension: 0.3,
      },
      {
        label: "Revenue (KES)",
        data: data.map((point) => Number(point.revenue)),
        borderColor: "#4864a5",
        backgroundColor: "rgba(72, 100, 165, .1)",
        pointBackgroundColor: "#4864a5",
        yAxisID: "revenue",
        tension: 0.3,
      },
    ],
  });

  function syncChartTheme() {
    if (!chart) return;

    const dark = document.documentElement.dataset.dashboardTheme === "dark";
    const textColor = dark ? "#c4d2c7" : "#64748b";
    const gridColor = dark ? "rgba(228, 238, 230, .12)" : "rgba(23, 48, 38, .08)";

    chart.options.color = textColor;
    chart.options.plugins.legend.labels.color = textColor;
    for (const scale of Object.values(chart.options.scales)) {
      scale.ticks.color = textColor;
      scale.title.color = textColor;
      scale.grid.color = gridColor;
    }
    chart.update("none");
  }

  onMount(() => {
    chart = new Chart(canvas, {
      type: "line",
      data: chartData(),
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: "index", intersect: false },
        plugins: {
          legend: {
            position: "bottom",
            labels: { usePointStyle: true, padding: 18 },
          },
          tooltip: {
            callbacks: {
              label: (context) => {
                const value = Number(context.raw ?? 0);
                return context.dataset.yAxisID === "revenue"
                  ? `${context.dataset.label}: ${new Intl.NumberFormat("en-KE", { style: "currency", currency: "KES", maximumFractionDigits: 0 }).format(value)}`
                  : `${context.dataset.label}: ${new Intl.NumberFormat("en-KE").format(value)}`;
              },
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { maxTicksLimit: range === 7 ? 7 : range === 30 ? 10 : 12 },
          },
          count: {
            type: "linear",
            position: "left",
            beginAtZero: true,
            title: { display: true, text: "Visits and orders" },
            ticks: { precision: 0 },
          },
          revenue: {
            type: "linear",
            position: "right",
            beginAtZero: true,
            title: { display: true, text: "Revenue (KES)" },
            grid: { drawOnChartArea: false },
          },
        },
      },
    });

    syncChartTheme();
    themeObserver = new MutationObserver(syncChartTheme);
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ["data-dashboard-theme"] });
  });

  $effect(() => {
    const nextData = chartData();
    const currentRange = range;
    if (!chart) return;
    chart.data = nextData;
    chart.options.scales.x.ticks.maxTicksLimit = currentRange === 7 ? 7 : currentRange === 30 ? 10 : 12;
    chart.update();
  });

  onDestroy(() => {
    themeObserver?.disconnect();
    chart?.destroy();
  });
</script>

<div class="relative h-72 w-full sm:h-80" role="img" aria-label={`Daily landing page visits, customer orders, and revenue for the last ${range} days`}>
  <canvas bind:this={canvas} aria-hidden="true"></canvas>
</div>
<table class="sr-only">
  <caption>Daily landing-page visits, customer orders, and revenue</caption>
  <thead><tr><th>Date</th><th>Visits</th><th>Orders</th><th>Revenue in KES</th></tr></thead>
  <tbody>
    {#each data as point (point.date)}
      <tr><th>{dateLabel(point.date)}</th><td>{point.visits}</td><td>{point.orders}</td><td>{point.revenue}</td></tr>
    {/each}
  </tbody>
</table>
