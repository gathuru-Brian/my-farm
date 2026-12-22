<script>
  import { Link } from "@inertiajs/svelte";
  import PublicPageLayout from "../components/PublicPageLayout.svelte";

  let { auth } = $props();

  const sections = [
    {
      id: "agreement-and-eligibility",
      title: "1. Agreement and eligibility",
      paragraphs: [
        "These Terms and Conditions apply when you access or use the Modern Farms website, marketplace, dashboards, and related services (the “Platform”). By creating an account, signing in after accepting these terms, or placing an order, you agree to follow them. If you do not agree, do not use account-only features.",
        "You must be legally able to enter into an agreement. If you are under 18, you may use the Platform only with the involvement and permission of a parent or legal guardian, where the law allows. Keep your account details accurate and protect your password. You are responsible for activity carried out through your account unless applicable law provides otherwise."
      ]
    },
    {
      id: "marketplace-role",
      title: "2. Modern Farms marketplace role",
      paragraphs: [
        "Modern Farms provides tools for independent producers to publish farm and product listings and for customers to discover products, place orders, communicate, and follow fulfilment. Unless a listing expressly says otherwise, the producer is the seller and the customer buys directly from that producer. Modern Farms is not the grower, seller, delivery provider, payment institution, or agent of either party, and does not take ownership of listed goods.",
        "A listing, order status, message, or payment reference shown in the Platform is information supplied by a user or service provider. We work to keep the Platform useful, but do not guarantee that every listing is current, accurate, available, or suitable for a particular purpose."
      ]
    },
    {
      id: "orders-and-delivery",
      title: "3. Orders, prices, and delivery",
      paragraphs: [
        "Check the product, quantity, price, unit, delivery method, and total before placing an order. Sending an order is a request to buy; it does not guarantee stock or producer acceptance. The producer is responsible for confirming availability and preparing the order.",
        "For delivery orders, the producer may propose a delivery fee. The fee is not agreed until the customer accepts the quote in the Platform. Pickup has no delivery fee. The producer and customer should use the order details and Messages to clarify arrangements. Delivery timing, product condition, and handover are primarily the responsibility of the producer and customer.",
        "Prices and totals are displayed in Kenyan shillings unless stated otherwise. Delivery charges, where accepted, are included in the amount due. VAT is currently shown as uncalculated; Platform receipts and reports are not tax invoices. Each party remains responsible for its own legal and tax obligations."
      ]
    },
    {
      id: "payments-and-concerns",
      title: "4. Payments, cancellations, and order concerns",
      paragraphs: [
        "The Platform may support payment on delivery and direct M-Pesa payment to a producer's Till or Paybill. For direct payment, follow the producer's displayed instructions and submit the transaction reference in the order. The producer verifies that reference. Modern Farms does not hold customer funds or guarantee a payment provider's service.",
        "The order page shows when cancellation is available. If an order can no longer be cancelled in the Platform, contact the producer through Messages. Refunds, reversals, substitutions, and complaints about product quality should first be raised promptly with the producer and, where relevant, the payment provider. Modern Farms may help users communicate but does not promise or process an automatic refund.",
        "Keep your payment confirmation and order details. Never share your M-Pesa PIN, password, or one-time security code with another user or through a message."
      ]
    },
    {
      id: "producer-responsibilities",
      title: "5. Additional terms for producers",
      paragraphs: [
        "When you list or sell products, you confirm that you are entitled to offer them and that your descriptions, prices, quantities, photos, availability, and delivery information are accurate and kept up to date. Do not list goods that you cannot lawfully sell or supply.",
        "You are responsible for the quality, safety, packaging, lawful production and sale, fulfilment, customer communication, and delivery arrangements for your products, including any licences or permits required for your business. Do not mark an order paid until you have verified the payment. Do not change an agreed delivery quote after the customer submits a payment reference or payment is confirmed.",
        "You are responsible for protecting customer information you receive and using it only to handle the order or as otherwise permitted by law. Do not use customer contact details for unrelated marketing without an appropriate legal basis."
      ]
    },
    {
      id: "communications-and-reviews",
      title: "6. Messages, reviews, and user content",
      paragraphs: [
        "Use Messages and reviews honestly and respectfully. Reviews should relate to a genuine completed order. Do not post threats, harassment, discriminatory material, false claims, another person's private information, unlawful content, or spam.",
        "You keep ownership of the content you submit. You give Modern Farms permission to host, display, and use that content as needed to operate and promote the relevant Platform features. You confirm that you have the rights needed to submit it. We may remove or restrict content that breaches these terms or creates a safety, legal, or operational concern."
      ]
    },
    {
      id: "acceptable-use",
      title: "7. Acceptable use and account action",
      paragraphs: [
        "Do not misuse the Platform, interfere with its security or operation, impersonate another person, evade account restrictions, scrape or copy listings at scale, upload malicious material, or use another person's account without permission.",
        "We may investigate reports and limit, suspend, or close an account or listing when reasonably needed to protect users, comply with law, address suspected fraud or abuse, or maintain the Platform. Where practical, we will explain the action and provide a way to contact us. You may stop using the Platform at any time; obligations connected to completed orders and applicable record-keeping may continue."
      ]
    },
    {
      id: "privacy",
      title: "8. Personal information and privacy",
      paragraphs: [
        "Modern Farms uses account, profile, order, delivery, message, review, and contact details to provide the Platform, connect customers and producers, support orders, protect the service, and respond to enquiries. Relevant order details are shared with the other party so they can arrange and fulfil the transaction. Service providers may process information for hosting, communications, payments, or other Platform operations.",
        "The separate privacy information on this page is a summary. You may contact Modern Farms to ask about access to or correction of account information. Personal information is handled subject to applicable data protection law. Do not include sensitive personal information in public listings or ordinary messages unless it is necessary and you are comfortable sharing it."
      ]
    },
    {
      id: "service-and-liability",
      title: "9. Platform availability and responsibility",
      paragraphs: [
        "We may update, suspend, or discontinue Platform features, and brief interruptions can occur. We will take reasonable steps to protect the service, but cannot promise uninterrupted or error-free access.",
        "To the extent permitted by law, Modern Farms is not responsible for a producer's goods, statements, fulfilment, delivery, or conduct, or for a customer's conduct or failure to complete an order. Nothing in these terms removes any responsibility or consumer right that cannot lawfully be excluded or limited."
      ]
    },
    {
      id: "disputes-and-changes",
      title: "10. Disputes, governing law, and changes",
      paragraphs: [
        "If you have a concern, contact the other party through the order or Messages and contact Modern Farms through the Contact page if you need help. These steps do not prevent you from using any legal remedy available to you. These terms are governed by the laws of Kenya, subject to mandatory rights and the jurisdiction of competent courts.",
        "We may revise these terms as the Platform or law changes. The current version and its date will be published here. If a change needs renewed acceptance, we will ask you to accept the new version before you sign in. If one provision cannot be applied, the remaining provisions continue to the extent allowed by law."
      ]
    }
  ];
</script>

<PublicPageLayout
  {auth}
  title="Terms and Conditions"
  description="Terms for using the Modern Farms marketplace as a customer or producer."
  eyebrow="Marketplace policies"
  heading="Terms and Conditions"
  intro="These terms explain how customers, producers, and Modern Farms use the marketplace. Read them before creating an account or signing in."
  image="/images/soil.jpg"
  imageAlt="Healthy soil prepared for growing"
>
  {#snippet children()}
    <section class="mx-auto max-w-4xl px-5 py-12 sm:py-16 lg:px-8">
      <div class="mb-8 rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm leading-6 text-amber-950">
        <strong>Draft for owner and Kenyan legal review:</strong> These terms are prepared from the current Platform workflows and are not legal advice. Confirm the operating entity, contact details, privacy disclosures, and final wording with a qualified Kenyan lawyer before relying on them as binding terms.
        <p class="mt-2">Version 2026-12-16 · Updated 16 December 2026</p>
      </div>
      <nav class="mb-8 rounded-2xl border border-[#e1e9de] bg-[#f7faf5] p-5" aria-label="Terms sections">
        <p class="font-bold text-[#173f2a]">On this page</p>
        <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-[#28623a]">
          {#each sections as section}
            <li><a href={`#${section.id}`} class="underline decoration-[#abc6ad] underline-offset-4 hover:text-[#173f2a]">{section.title}</a></li>
          {/each}
        </ul>
      </nav>
      <div class="space-y-5">
        {#each sections as section}
          <section id={section.id} class="scroll-mt-24 rounded-3xl border border-[#e1e9de] bg-white p-6 sm:p-8">
            <h2 class="text-xl font-extrabold text-[#173f2a]">{section.title}</h2>
            {#each section.paragraphs as paragraph}
              <p class="mt-4 leading-7 text-slate-600">{paragraph}</p>
            {/each}
          </section>
        {/each}
      </div>
      <p class="mt-8 text-sm leading-6 text-slate-500">Questions about these terms? <Link href="/contact" class="font-bold text-[#28623a] underline underline-offset-2">Contact Modern Farms</Link>.</p>
    </section>
  {/snippet}
</PublicPageLayout>
