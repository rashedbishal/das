<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import ArrowUpRight from '@lucide/svelte/icons/arrow-up-right';
    import Headphones from '@lucide/svelte/icons/headphones';
    import Layers3 from '@lucide/svelte/icons/layers';
    import MessagesSquare from '@lucide/svelte/icons/messages-square';
    import ScanLine from '@lucide/svelte/icons/scan-line';
    import Sparkles from '@lucide/svelte/icons/sparkles';
    import Tag from '@lucide/svelte/icons/tag';
    import { buttonClass } from '@/components/storefront/button';
    import CategoryTiles from '@/components/storefront/CategoryTiles.svelte';
    import ContactBanner from '@/components/storefront/ContactBanner.svelte';
    import HeroBanners, {
        type Banner,
    } from '@/components/storefront/HeroBanners.svelte';
    import PageMeta from '@/components/storefront/PageMeta.svelte';
    import ProductCard from '@/components/storefront/ProductCard.svelte';
    import ProductGrid from '@/components/storefront/ProductGrid.svelte';
    import SectionHeading from '@/components/storefront/SectionHeading.svelte';
    import TrustStrip from '@/components/storefront/TrustStrip.svelte';
    import { revealOnView } from '@/lib/motion.svelte';
    import { brands, loadBrands, mapProductCard, type RawProductCard } from '@/data/catalogue';
    import { brands as brandsRoute, catalogue, home } from '@/routes';
    import { index as categoriesIndex } from '@/routes/categories';

    let {
        banners = [],
        featuredProducts: rawFeatured = [],
        newProducts: rawNew = [],
        saleProducts: rawSale = [],
    }: {
        banners?: Banner[];
        featuredProducts?: RawProductCard[];
        newProducts?: RawProductCard[];
        saleProducts?: RawProductCard[];
    } = $props();

    // With no banner set up in the CMS, the carousel shows one image-less
    // slide, so the hero keeps the same layout on every device.
    const defaultBanner: Banner = {
        id: 0,
        title: 'Precision Equipment. Better Dental Care.',
        subtitle:
            'Professional dental equipment and clinical essentials for modern practices.',
        link_url: catalogue.url(),
        link_label: 'Explore Equipment',
        show_text: true,
        images: { desktop: null, tablet: null, mobile: null },
    };

    // Decorative sections: if these fail, they simply stay empty.
    loadBrands().catch(() => {});

    // Rendered server-side so the product links are in the HTML.
    const featuredProducts = $derived(rawFeatured.map(mapProductCard));

    // Picked with the "New product" / "On sale" flags on each product.
    const offerHalves = $derived([
        {
            key: 'new',
            icon: Sparkles,
            eyebrow: 'Just in',
            title: 'New Arrivals',
            subtitle: 'The latest additions to our range.',
            empty: 'New products coming soon.',
            href: catalogue.url({ query: { new: '1' } }),
            items: rawNew.map(mapProductCard),
        },
        {
            key: 'sale',
            icon: Tag,
            eyebrow: 'Limited offers',
            title: 'On Sale',
            subtitle: 'Special pricing on selected equipment.',
            empty: 'No offers right now — check back soon.',
            href: catalogue.url({ query: { sale: '1' } }),
            items: rawSale.map(mapProductCard),
        },
    ]);

    const reasons = [
        {
            icon: Layers3,
            title: 'A Curated Product Range',
            text: 'Explore a focused range of clinical equipment, instruments and everyday essentials.',
        },
        {
            icon: ScanLine,
            title: 'Clear Product Information',
            text: 'Find the specifications and details you need to make a more informed decision.',
        },
        {
            icon: Headphones,
            title: 'Professional Buying Assistance',
            text: 'Talk through your requirements and explore options suited to your clinical workflow.',
        },
        {
            icon: MessagesSquare,
            title: 'Direct Access to Our Sales Team',
            text: 'Get a human perspective on your next equipment investment. Just call or get in touch.',
        },
    ];
</script>

<!-- Home uses the CMS defaults (Settings → Catalog & SEO) when they are set. -->
<PageMeta
    title={page.props.seo.defaultTitle?.trim() || `Professional Dental Equipment | ${page.props.siteSettings.name}`}
    exactTitle
    description={page.props.seo.defaultDescription?.trim() ||
        'Discover precision dental equipment, clinical essentials and personal product guidance for your practice.'}
    canonical={home.url()}
/>

<HeroBanners banners={banners.length > 0 ? banners : [defaultBanner]} />

<TrustStrip />

<section
    class="practice-needs sf-own-motion container-wide section-space"
    {@attach revealOnView}
>
    <SectionHeading
        eyebrow="Explore the collection"
        title="Everything Your Practice Needs"
        description="From everyday essentials to your next clinical investment."
        href={categoriesIndex.url()}
        label="Explore all categories"
    />
    <CategoryTiles limit={10} phoneLimit={6} />
    <Link
        href={categoriesIndex.url()}
        class="practice-needs-more mt-7 flex items-center justify-center gap-2 text-xs text-primary sm:hidden"
    >
        Explore all categories
        <ArrowUpRight class="size-4" />
    </Link>
</section>

<section class="border-y bg-secondary">
    <div class="container-wide section-space">
        <SectionHeading
            eyebrow="Selected for your practice"
            title="Featured Equipment"
            description="Explore carefully selected equipment for modern dental practices."
            href={catalogue.url()}
        />
        <ProductGrid items={featuredProducts.slice(0, 8)} />
        <div class="mt-9 text-center">
            <Link
                href={catalogue.url()}
                class={buttonClass({
                    variant: 'outline',
                    class: 'h-11 bg-transparent px-7 text-xs shadow-none',
                })}
            >
                Discover the Full Catalogue
                <ArrowRight class="ml-3" />
            </Link>
        </div>
    </div>
</section>

{#snippet offerPanel(half: (typeof offerHalves)[number])}
    <div class="offer-panel offer-panel--{half.key}">
        <div class="offer-head">
            <span class="offer-chip" aria-hidden="true">
                <half.icon class="size-5" strokeWidth={1.8} />
            </span>
            <div class="min-w-0 flex-1">
                <p class="eyebrow offer-eyebrow">{half.eyebrow}</p>
                <h2 class="offer-title">{half.title}</h2>
                <p class="offer-subtitle">{half.subtitle}</p>
            </div>
            {#if half.items.length > 0}
                <Link href={half.href} class="offer-pill">
                    View all
                    <ArrowUpRight class="size-3.5" />
                </Link>
            {/if}
        </div>
        {#if half.items.length > 0}
            <div class="offer-cards grid grid-cols-2 gap-3 sm:gap-4 lg:gap-5">
                {#each half.items as p (p.id)}
                    <ProductCard product={p} showDiscount={half.key === 'sale'} />
                {/each}
            </div>
        {:else}
            <div class="offer-empty">
                <half.icon class="mx-auto mb-3 size-7" strokeWidth={1.4} />
                <p>{half.empty}</p>
            </div>
        {/if}
    </div>
{/snippet}

<!-- New Arrivals | On Sale: two coloured panels with a divider between. -->
<section
    class="offers sf-own-motion container-wide section-space"
    {@attach revealOnView}
>
    <div class="offers-grid">
        {@render offerPanel(offerHalves[0])}
        <div class="offers-divider" aria-hidden="true">
            <span class="offers-divider-badge"></span>
        </div>
        {@render offerPanel(offerHalves[1])}
    </div>
</section>

<section class="container-wide border-b py-14 lg:py-16">
    <div
        class="sf-reveal mb-9 flex flex-col justify-between gap-3 md:flex-row md:items-center"
    >
        <div>
            <p class="eyebrow mb-2">Distinct expertise. Shared purpose.</p>
            <h2 class="text-xl">A considered selection of brands.</h2>
        </div>
        <Link
            href={brandsRoute.url()}
            class="flex items-center gap-2 text-[11px] text-muted-foreground"
        >
            Meet the brands
            <ArrowUpRight class="size-4" />
        </Link>
    </div>
    <div
        class="sf-reveal grid grid-cols-2 items-center gap-x-6 gap-y-8 sm:grid-cols-3 lg:grid-cols-6 lg:gap-x-10"
    >
        {#each $brands as b (b.id)}
            <!-- The logo alone when there is one (its alt text names the
                 brand); otherwise the name in small text. -->
            <Link
                href={catalogue.url({ query: { brand: b.slug } })}
                class="flex h-16 min-w-0 items-center justify-center text-center opacity-85 transition-opacity hover:opacity-100 lg:h-20"
            >
                {#if b.logo}
                    <img
                        src={b.logo}
                        alt={b.name}
                        loading="lazy"
                        decoding="async"
                        class="size-full object-contain"
                    />
                {:else}
                    <span
                        class="w-full truncate text-xs font-semibold text-muted-foreground"
                    >
                        {b.name}
                    </span>
                {/if}
            </Link>
        {/each}
    </div>
</section>

<section
    class="better-way sf-own-motion container-wide section-space"
    {@attach revealOnView}
>
    <SectionHeading
        eyebrow="More than equipment"
        title="A Better Way to Source Dental Equipment"
        description="Considered choices. Clear information. A conversation that puts your practice first."
    />
    <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-9">
        {#each reasons as { icon: Icon, title, text }, i (title)}
            <div class="better-way-card relative border-t pt-6">
                <div class="mb-5 flex items-center justify-between">
                    <Icon class="size-7 text-primary" strokeWidth={1.3} />
                    <span class="better-way-num text-[10px] text-muted-foreground"
                        >0{i + 1}</span
                    >
                </div>
                <h3 class="text-sm leading-6">{title}</h3>
                <p class="mt-3 text-[11px] leading-7 text-muted-foreground">
                    {text}
                </p>
            </div>
        {/each}
    </div>
</section>

<ContactBanner />
