<script>
  import { Link } from "@inertiajs/svelte";
  import PublicPageLayout from "../components/PublicPageLayout.svelte";

  let { auth } = $props();

  const steps = [
    { number: "01", title: "Create a producer account", text: "Register with your contact details and choose the producer account type. Account access may require marketplace review." },
    { number: "02", title: "Set up your farm profile", text: "Add farm name, location, contact information, and a clear description so buyers can understand where your produce comes from." },
    { number: "03", title: "List available produce", text: "Add accurate product names, categories, prices, units, quantities, and current photos. Keep availability up to date as stock changes." },
    { number: "04", title: "Manage orders and communication", text: "Review incoming orders, respond to customer messages, provide a delivery quote when needed, and update order progress from your dashboard." }
  ];
</script>

<PublicPageLayout
  {auth}
  title="Producer guide"
  description="Learn how producers can set up a farm profile, list produce, communicate with buyers, and manage orders."
  eyebrow="Producer onboarding"
  heading="Bring your harvest to more customers."
  intro="A practical guide to getting started as a producer on Modern Farms and keeping your marketplace listings useful and current."
  image="/images/farm-hero.jpg"
  imageAlt="A view across a working farm"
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
      <div class="mt-8 rounded-3xl bg-[#102d20] p-7 text-white sm:p-9">
        <h2 class="text-2xl font-extrabold">Start with the details customers rely on</h2>
        <p class="mt-3 max-w-3xl leading-7 text-green-50/80">Keep prices, stock, product descriptions, and delivery information accurate. For delivery orders, customers must accept your quote before the order can be confirmed.</p>
        <Link href={auth?.user ? "/dashboard" : "/register"} class="mt-6 inline-flex rounded-xl bg-[#d8e9b8] px-5 py-3 font-bold text-[#173b29] transition hover:bg-[#e5f0ce]">{auth?.user ? "Open producer dashboard" : "Create a producer account"}</Link>
      </div>
    </section>
  {/snippet}
</PublicPageLayout>
