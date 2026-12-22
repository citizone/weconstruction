<template>
  <div class="we-app font-pair-be-vietnam-inter">
    <NuxtLoadingIndicator color="#D4AF37" :height="2" :throttle="50" />
    <AppHeader />
    <main class="main-content">
      <NuxtPage />
    </main>
    <!-- Below-the-fold / floating widgets: SSR markup stays for SEO and
         layout, but their JS chunks and hydration wait until visible/idle
         so first paint and hero interaction are never blocked by them. -->
    <LazyAppFooter hydrate-on-visible />
    <LazyAppFloatingContacts hydrate-on-idle />
    <LazyAppScrollToTop hydrate-on-idle />
    <LazyCustomCursor hydrate-on-idle />
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { normalizeCanonicalUrl, resolveShareImage } from '~/utils/seoHelper'
import AppHeader from './components/AppHeader.vue'

const { initLocale, t } = useI18n()
const route = useRoute()
const siteUrl = 'https://wecons.vn'
const canonicalUrl = computed(() => {
  const rawPath = route.path || '/'
  return normalizeCanonicalUrl(`${siteUrl}${rawPath === '/' ? '/' : rawPath}`)
})

const {
  siteTitle,
  siteDescription,
  seoKeywords,
  metaAuthor,
  ogSiteName,
  ogTitle,
  ogDescription,
  ogImage,
  twitterCard,
  twitterTitle,
  twitterDescription,
  twitterImage,
  geoPlacename,
  geoRegion,
  geoPosition,
  geoIcbm,
  ahrefsKey,
  ahrefsEnabled,
  ahrefsSrc,
  generalSettings,
  settings,
  hotline,
  contactEmail,
  socialZalo,
  logo
} = useSiteSettings()

// Compute the absolute share-image URLs once so og:image, og:image:secure_url
// and twitter:image all emit the same absolute URL (never the site logo).
const absoluteUrl = (value: string) => {
  try {
    return new URL(value, siteUrl).toString()
  } catch {
    return value
  }
}
const ogImageAbsolute = computed(() => absoluteUrl(resolveShareImage(ogImage.value)))
const twitterImageAbsolute = computed(() => absoluteUrl(resolveShareImage(twitterImage.value, ogImage.value)))

useHead(() => {
  const gs = generalSettings.value || {}
  const companyName = gs.company_name || 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS'
  const legalName = gs.company_legal_name || companyName
  const altNames = typeof gs.company_alternate_names === 'string'
    ? gs.company_alternate_names.split('\n').map((s: string) => s.trim()).filter(Boolean)
    : ['WECONS CONSTRUCTION INVESTMENT JOINT STOCK COMPANY', 'WECONS JSC', 'WE Construction']
  const sameAsList = typeof gs.company_same_as === 'string'
    ? gs.company_same_as.split('\n').map((s: string) => s.trim()).filter(Boolean)
    : []

  const organizationSchema = {
    '@context': 'https://schema.org',
    '@id': 'https://wecons.vn/#organization',
    '@type': ['Organization', 'Corporation', 'GeneralContractor'],
    name: companyName,
    legalName: legalName,
    alternateName: altNames.length ? altNames : undefined,
    taxID: gs.company_tax_id || '0305361561',
    foundingDate: gs.company_founding_date || '2007-11-28',
    url: 'https://wecons.vn/',
    logo: absoluteUrl(logo.value || '/images/logo.png'),
    image: ogImageAbsolute.value,
    description: siteDescription.value,
    telephone: gs.company_telephone || hotline.value || '+84961616150',
    faxNumber: gs.company_fax || '+842839208137',
    email: gs.company_email || contactEmail.value || 'cskh@wecons.vn',
    priceRange: '$$$',
    address: {
      '@type': 'PostalAddress',
      streetAddress: gs.company_street_address || '14B-C Cống Quỳnh, Phường Cầu Ông Lãnh',
      addressLocality: gs.company_address_locality || 'Thành phố Hồ Chí Minh',
      addressRegion: gs.company_address_region || 'Thành phố Hồ Chí Minh',
      postalCode: gs.company_postal_code || '700000',
      addressCountry: gs.company_country || 'VN'
    },
    geo: {
      '@type': 'GeoCoordinates',
      latitude: gs.company_latitude || '10.7678',
      longitude: gs.company_longitude || '106.6859'
    },
    contactPoint: [
      {
        '@type': 'ContactPoint',
        telephone: gs.company_telephone || hotline.value || '+84961616150',
        contactType: 'customer service',
        areaServed: 'VN',
        availableLanguage: ['vi', 'en']
      }
    ],
    sameAs: sameAsList.length ? sameAsList : [
      socialZalo.value || 'https://zalo.me/0961616150'
    ]
  }

  const websiteSchema = {
    '@context': 'https://schema.org',
    '@id': 'https://wecons.vn/#website',
    '@type': 'WebSite',
    name: 'WECONS',
    alternateName: 'wecons.vn',
    url: 'https://wecons.vn/',
    publisher: { '@id': 'https://wecons.vn/#organization' },
    inLanguage: 'vi-VN'
  }

  return {
    titleTemplate: (titleChunk) => {
      if (!titleChunk) return siteTitle.value || 'WECONS | Thiết Kế & Thi Công Xây Dựng Trọn Gói'
      // Never truncate the CMS SEO title: cutting at 60 chars left
      // titles ending mid-phrase (e.g. "...Chi Tiết & Cách"). Google
      // truncates display itself; the full title stays complete.
      const clean = titleChunk.trim()
      if (/wecons|we construction/i.test(clean)) return clean
      const combined = `${clean} | WECONS`
      return combined.length <= 70 ? combined : clean
    },
    meta: [
      { name: 'author', content: metaAuthor.value },
      { name: 'description', content: siteDescription.value },
      { name: 'keywords', content: seoKeywords.value || t('common.default_keywords') },
      { property: 'og:site_name', content: ogSiteName.value },
      { property: 'og:url', content: canonicalUrl.value },
      { property: 'og:title', content: ogTitle.value },
      { property: 'og:description', content: ogDescription.value },
      { property: 'og:image', content: ogImageAbsolute.value },
      { property: 'og:image:secure_url', content: ogImageAbsolute.value },
      { name: 'twitter:card', content: twitterCard.value },
      { name: 'twitter:title', content: twitterTitle.value },
      { name: 'twitter:description', content: twitterDescription.value },
      { name: 'twitter:image', content: twitterImageAbsolute.value },
      { name: 'geo.region', content: geoRegion.value },
      { name: 'geo.placename', content: geoPlacename.value },
      { name: 'geo.position', content: geoPosition.value },
      { name: 'ICBM', content: geoIcbm.value },
      { itemprop: 'name', content: companyName } as any,
      { itemprop: 'description', content: siteDescription.value } as any,
      { itemprop: 'image', content: ogImageAbsolute.value } as any,
    ],
    link: [
      { rel: 'icon', type: (settings.value?.favicon || '').endsWith('.webp') ? 'image/webp' : (settings.value?.favicon || '').endsWith('.png') ? 'image/png' : 'image/x-icon', href: (settings.value?.favicon || '/favicon.ico').replace('https://admin.wecons.vn/storage', 'https://wecons.vn/storage') },
      { rel: 'canonical', href: canonicalUrl.value },
      { rel: 'alternate', hreflang: 'vi', href: canonicalUrl.value },
      { rel: 'alternate', hreflang: 'x-default', href: canonicalUrl.value },
    ],
    script: [
      // Ahrefs analytics is loaded on idle in onMounted below, never in
      // the critical path.
      
      {
        type: 'application/ld+json',
        textContent: JSON.stringify(organizationSchema)
      },
      {
        type: 'application/ld+json',
        textContent: JSON.stringify(websiteSchema)
      }
    ]
  }
})

onMounted(() => {
  if (typeof window !== 'undefined' && window.location.protocol === 'http:' && !['localhost', '127.0.0.1'].includes(window.location.hostname) && !window.location.hostname.endsWith('.test')) {
    window.location.replace(window.location.href.replace(/^http:/, 'https:'))
    return
  }
  initLocale()

  // Non-critical third parties after the page is usable: full Font
  // Awesome (fallback for CMS-chosen icons beyond the inlined subset)
  // and Ahrefs analytics. Idle callback, first interaction, or a 10s
  // timeout, whichever comes first.
  let extrasLoaded = false
  const loadExtras = () => {
    if (extrasLoaded) return
    extrasLoaded = true
    const fa = document.createElement('link')
    fa.rel = 'stylesheet'
    fa.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css'
    document.head.appendChild(fa)
    if (!import.meta.dev && ahrefsEnabled.value && ahrefsKey.value) {
      const script = document.createElement('script')
      script.src = ahrefsSrc.value || 'https://analytics.ahrefs.com/analytics.js'
      script.async = true
      script.dataset.key = ahrefsKey.value
      document.head.appendChild(script)
    }
  }
  // No requestIdleCallback here: the browser reports idle during the
  // initial load, which pulled these downloads back into the critical
  // window. Interaction or a plain 10s timer only.
  window.setTimeout(loadExtras, 10000)
  ;['scroll', 'pointerdown', 'keydown'].forEach(eventName =>
    window.addEventListener(eventName, loadExtras, { once: true, passive: true }),
  )
})
</script>

<style>
:root {
  --color-bg: #090909;
  --color-bg-soft: #141414;
  --color-surface: #1b1b1b;
  --color-gold: #d6b36a;
  --color-gold-hover: #e7c986;
  --color-champagne: #e8d6ae;
  --color-text: #f5f2eb;
  --color-muted: #e4e1e1;
  --color-subtle: #77746f;
  --color-border: rgba(214, 179, 106, 0.2);
  /* Typography chuẩn toàn bộ frontend: Be Vietnam Pro */
  --font-sans: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --font-heading: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --font-serif: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --type-home-hero: 64px;
  --type-service-hero: 48px;
  --type-article-title: 38px;
  --type-h2: 32px;
  --type-h3: 24px;
  --type-h4: 20px;
  --type-service-body: 18px;
  --type-article-body: 18px;
  --type-nav: 15px;
  --type-nav-mobile: 16px;
  --type-cta: 16px;
  --type-caption: 14px;
}

.font-pair-be-vietnam-inter {
  --font-sans: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --font-heading: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

.font-pair-inter {
  --font-sans: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --font-heading: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

body.construction-landing-shell .we-app {
  --bg: #0e0e0d;
  --surface: #171715;
  --surface-2: #1f1e1b;
  --line: #2e2c27;
  --gold: #d4af6a;
  --gold-light: #e8c77f;
  --gold-dark: #9c7a3c;
  --text: #f2efe8;
  --muted: #b3aea2;
  --font-editorial: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --font-sans: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --font-heading: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --font-serif: "Be Vietnam Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --color-bg: var(--bg);
  --color-bg-soft: var(--surface);
  --color-surface: var(--surface);
  --color-gold: var(--gold);
  --color-gold-hover: var(--gold-light);
  --color-champagne: var(--gold-light);
  --color-text: var(--text);
  --color-muted: var(--muted);
  --color-subtle: var(--muted);
  --color-border: var(--line);
  background-color: var(--bg);
}

@media (max-width: 820px) {
  :root {
    --type-home-hero: 36px;
    --type-service-hero: 32px;
    --type-article-title: 30px;
    --type-h2: 26px;
    --type-h3: 20px;
    --type-h4: 18px;
    --type-service-body: 16px;
    --type-article-body: 16px;
    --type-nav: 16px;
    --type-cta: 16px;
    --type-caption: 13px;
  }
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

html {
  scroll-padding-top: 92px;
}

body {
  font-family: var(--font-sans);
  color: var(--color-text);
  background-color: var(--color-bg);
  line-height: 1.5;
}

h2,
h3,
h4 {
  font-family: var(--font-heading);
  font-weight: 600;
}

h2 {
  font-size: var(--type-h2);
}

h3 {
  font-size: var(--type-h3);
}

h4 {
  font-size: var(--type-h4);
}

button,
input,
select,
textarea {
  font: inherit;
}

button,
a {
  -webkit-tap-highlight-color: transparent;
}

.we-app {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.main-content {
  flex: 1;
}

/* Smooth Page Transitions */
.page-enter-active,
.page-leave-active {
  transition: opacity 0.22s cubic-bezier(0.4, 0, 0.2, 1), transform 0.22s cubic-bezier(0.4, 0, 0.2, 1);
}
.page-enter-from {
  opacity: 0;
  transform: translateY(4px);
}
.page-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
