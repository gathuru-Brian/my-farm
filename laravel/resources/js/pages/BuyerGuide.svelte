<script>
  import { Link } from "@inertiajs/svelte";
  import PublicPageLayout from "../components/PublicPageLayout.svelte";

  let { auth } = $props();

  const steps = [
    { number: "01", title: "Browse real listings", text: "Explore available products, compare prices and units, and open a listing to learn about its farm and producer." },
    { number: "02", title: "Place your order", text: "Create a customer account, add the products and quantities you want, and choose a delivery or pickup option where available." },
    { number: "03", title: "Review delivery and payment", text: "For delivery orders, the producer provides a fee. Review the updated total and accept the quote before submitting an M-Pesa reference." },
    { number: "04", title: "Follow up and review", text: "Track order progress in your dashboard, message the producer if you need help, and leave a service review after delivery." }
  ];
</script>

<PublicPageLayout
  {auth}
  title="Buyer guide"
  description="Learn how to discover produce, place an order, review delivery fees, and follow your purchase on Modern Farms."
  eyebrow="Buyer guide"
  heading="From finding produce to following your order."
  intro="A clear walkthrough of the Modern Farms customer experience, including producer communication and delivery quote acceptance."
  image="/images/marketplace-greens.jpg"
  imageAlt="Fresh local vegetables ready for the marketplace"
>
  {#snippet children()}
    <section class="mx-auto max-w-5xl px-5 py-14 sm:py-20 lg:px-8">
      <ol class="grid gap-5 sm:grid-cols-2">
        {#each steps as step}
          <li class="rounded-3xl border border-[#e1e9de] bg-white p-7 shadow-sm">
            <span class="text-sm font-extrabold tracking-[0.18em] text-[#438150]">{step.number}</span>
            <h2 class="mt-3 text-xl font-bold text-[#173f2a]">{step.title}</h2>
            <p class="mt-3 leading-7 text-slate-600">{step.text}</p>
          </li>
        {/each}
      </ol>
      <div class="mt-8 rounded-3xl bg-[#eaf1e3] p-7 sm:p-9">
        <h2 class="text-2xl font-extrabold text-[#173f2a]">Need to ask a question first?</h2>
        <p class="mt-2 leading-7 text-slate-700">Open a product listing to contact its producer, or get in touch with the Modern Farms team for general support.</p>
        <div class="mt-5 flex flex-wrap gap-3">
          <Link href={auth?.user ? "/dashboard" : "/register"} class="rounded-xl bg-[#173f2a] px-5 py-3 font-bold text-white transition hover:bg-[#1f5236]">Explore the marketplace</Link>
          <Link href="/contact" class="rounded-xl border border-[#b8cbb8] px-5 py-3 font-bold text-[#173f2a] transition hover:bg-white">Contact support</Link>
        </div>
      </div>
    </section>
  {/snippet}
</PublicPageLayout>
