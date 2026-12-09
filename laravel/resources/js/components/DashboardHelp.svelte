<script>
  import { Link } from "@inertiajs/svelte";

  let { role = "customer" } = $props();

  const guides = [
    { title: "Buyer guide", description: "Learn how ordering, delivery quotes, and order tracking work.", href: "/buyer-guide", roles: ["customer", "admin"] },
    { title: "Producer guide", description: "Set up a farm, keep listings current, and manage new orders.", href: "/producer-guide", roles: ["producer", "admin"] },
    { title: "Marketplace standards", description: "Review expectations for listings, messages, and customer reviews.", href: "/marketplace-standards", roles: ["customer", "producer", "admin"] },
    { title: "Marketplace policies", description: "Read the current draft terms, order guidance, and privacy summary.", href: "/policies", roles: ["customer", "producer", "admin"] },
  ];

  let availableGuides = $derived(guides.filter((guide) => guide.roles.includes(role)));
</script>

<section class="mt-8">
  <div>
    <h2 class="text-2xl font-bold tracking-tight">Help & guides</h2>
    <p class="mt-1 text-sm text-slate-500">Quick answers and marketplace expectations for your account.</p>
  </div>
  <div class="mt-5 grid gap-4 sm:grid-cols-2">
    {#each availableGuides as guide}
      <Link href={guide.href} class="group rounded-2xl border border-[#e1e9de] bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-[#b8cbb8] hover:shadow-lg">
        <h3 class="font-bold text-[#173f2a] group-hover:underline">{guide.title} <span aria-hidden="true">→</span></h3>
        <p class="mt-2 text-sm leading-6 text-slate-600">{guide.description}</p>
      </Link>
    {/each}
  </div>
</section>
