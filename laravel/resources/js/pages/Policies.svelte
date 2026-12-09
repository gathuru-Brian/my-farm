<script>
  import { Link } from "@inertiajs/svelte";
  import PublicPageLayout from "../components/PublicPageLayout.svelte";

  let { auth } = $props();

  const policies = [
    {
      id: "marketplace-terms",
      title: "Marketplace terms",
      paragraphs: [
        "Modern Farms provides tools for producers to list produce and for customers to discover listings, place orders, communicate, and follow order progress. Producers remain responsible for their listings, availability, and fulfilment; customers are responsible for reviewing listing and order details before placing an order.",
        "An order can require producer confirmation. For delivery orders, the producer provides the delivery fee and the customer must accept the quote before it is treated as agreed. Order status and available actions are shown in the relevant dashboard.",
        "Use accounts honestly, keep credentials private, and do not use the marketplace to mislead, harass, or interfere with other users. The marketplace may restrict access when necessary to protect users or the service."
      ]
    },
    {
      id: "cancellations-payments",
      title: "Orders, cancellations, and payments",
      paragraphs: [
        "Review the products, quantities, delivery method, and displayed total before submitting an order. The producer may need to confirm availability and provide a delivery quote. Accept the quote before submitting an M-Pesa reference for a delivery order.",
        "Use the cancellation action shown in your dashboard while it is available. If an order has progressed beyond the available cancellation stage, contact the producer through Messages and provide the order number.",
        "Modern Farms does not promise automatic refunds or payment reversals. For payment or fulfilment concerns, contact the producer and the relevant payment provider; contact Modern Farms if you need help reaching the right party."
      ]
    },
    {
      id: "privacy",
      title: "Privacy summary",
      paragraphs: [
        "The service uses account and profile details, order and delivery information, messages, reviews, and contact form submissions to operate the marketplace, connect buyers and producers, and respond to support requests.",
        "Order and contact details may be shown to the other party when needed to arrange or fulfil a transaction. The service may also use infrastructure and communication providers to run the website and deliver notifications.",
        "Keep your profile and delivery details accurate, avoid sending sensitive information in messages, and contact the team to ask about accessing or correcting information associated with your account."
      ]
    },
    {
      id: "reviews-and-content",
      title: "Reviews and user content",
      paragraphs: [
        "Reviews should reflect a genuine completed transaction and remain relevant, respectful, and free of private information. The service may hide or remove content that appears abusive, misleading, or unrelated to the marketplace.",
        "Producers should only publish listings and images they are entitled to use and should keep product information current. Customers should not copy or reuse listing content without permission."
      ]
    }
  ];
</script>

<PublicPageLayout
  {auth}
  title="Marketplace policies"
  description="Read the Modern Farms marketplace terms, order guidance, privacy summary, and content standards."
  eyebrow="Marketplace policies"
  heading="Clear expectations for using Modern Farms."
  intro="These baseline rules explain how the marketplace is intended to work for customers and producers."
  image="/images/soil.jpg"
  imageAlt="Healthy soil prepared for growing"
>
  {#snippet children()}
    <section class="mx-auto max-w-4xl px-5 py-12 sm:py-16 lg:px-8">
      <div class="mb-8 rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm leading-6 text-amber-950">
        <strong>Owner review required:</strong> This is a draft policy summary prepared from the current product workflows. It is not legal advice or a statement of compliance with Kenyan law. Have the final terms and privacy notice reviewed before treating them as binding.
      </div>
      <nav class="mb-8 rounded-2xl border border-[#e1e9de] bg-[#f7faf5] p-5" aria-label="Policy sections">
        <p class="font-bold text-[#173f2a]">On this page</p>
        <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-[#28623a]">
          {#each policies as policy}
            <li><a href={`#${policy.id}`} class="underline decoration-[#abc6ad] underline-offset-4 hover:text-[#173f2a]">{policy.title}</a></li>
          {/each}
        </ul>
      </nav>
      <div class="space-y-5">
        {#each policies as policy}
          <section id={policy.id} class="scroll-mt-24 rounded-3xl border border-[#e1e9de] bg-white p-6 sm:p-8">
            <h2 class="text-xl font-extrabold text-[#173f2a]">{policy.title}</h2>
            {#each policy.paragraphs as paragraph}
              <p class="mt-4 leading-7 text-slate-600">{paragraph}</p>
            {/each}
          </section>
        {/each}
      </div>
      <p class="mt-8 text-sm leading-6 text-slate-500">Questions about these rules? <Link href="/contact" class="font-bold text-[#28623a] underline underline-offset-2">Contact Modern Farms</Link>.</p>
    </section>
  {/snippet}
</PublicPageLayout>
