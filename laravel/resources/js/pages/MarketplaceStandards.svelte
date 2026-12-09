<script>
  import { Link } from "@inertiajs/svelte";
  import PublicPageLayout from "../components/PublicPageLayout.svelte";

  let { auth } = $props();

  const standards = [
    { title: "Accurate listings", text: "Producers should use clear product names, descriptions, units, prices, and current availability. Do not claim certifications or qualities that cannot be substantiated." },
    { title: "Clear order communication", text: "Buyers and producers should use respectful, relevant messages to clarify product availability, delivery arrangements, and order questions." },
    { title: "Transparent delivery quotes", text: "For delivery orders, producers provide a fee and customers can review and accept it before submitting an M-Pesa reference. Do not represent an unaccepted quote as an agreed total." },
    { title: "Honest reviews", text: "Service reviews are intended for customers with delivered orders. Keep feedback relevant to the transaction and avoid sharing personal or sensitive information." },
    { title: "Protect account information", text: "Use a unique password, keep login codes private, and share only the contact or delivery details needed to complete an order." },
    { title: "Raise issues through support", text: "If an order or listing concerns you, contact the producer through Messages or send the Modern Farms team a report with relevant details." }
  ];
</script>

<PublicPageLayout
  {auth}
  title="Marketplace standards"
  description="Review practical standards for accurate listings, clear communication, delivery quotes, and customer reviews."
  eyebrow="Trust & safety"
  heading="A marketplace works better when expectations are clear."
  intro="These baseline standards help buyers and producers communicate clearly and use Modern Farms responsibly."
  image="/images/marketplace-maize.jpg"
  imageAlt="A field crop growing on a farm"
>
  {#snippet children()}
    <section class="mx-auto max-w-6xl px-5 py-14 sm:py-20 lg:px-8">
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {#each standards as standard}
          <article class="rounded-3xl border border-[#e1e9de] bg-white p-6 shadow-sm">
            <span class="grid size-10 place-items-center rounded-xl bg-[#eaf1e3] font-bold text-[#28623a]" aria-hidden="true">✓</span>
            <h2 class="mt-4 text-lg font-bold text-[#173f2a]">{standard.title}</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">{standard.text}</p>
          </article>
        {/each}
      </div>
      <div class="mt-8 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-950">
        These standards are a starting point for responsible marketplace use. They do not replace applicable food-safety requirements or professional advice.
        <Link href="/contact" class="ml-1 font-bold underline underline-offset-2">Contact the team</Link> if you need to report a concern.
      </div>
    </section>
  {/snippet}
</PublicPageLayout>
