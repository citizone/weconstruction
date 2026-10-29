<template>
  <div ref="homePage" class="home-page" :class="{ 'motion-reveal-enabled': revealEnabled }">
    <HomeHero />
    <HomeBenefitsPricingProcess />
    <HomeServicesProjects />
    <div class="home-journal-estimate">
      <LazyHomeGalleryJournal />
      <LazyHomeEstimateCalculator />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { useNavigation } from '~/composables/useNavigation'
import { buildOrganizationJsonLd } from '~/utils/seoHelper'
import HomeHero from '~/components/home/HomeHero.vue'
import HomeBenefitsPricingProcess from '~/components/home/HomeBenefitsPricingProcess.vue'
import HomeServicesProjects from '~/components/home/HomeServicesProjects.vue'

const { t } = useI18n()
const homePage = ref<HTMLElement | null>(null)
const revealEnabled = ref(false)
let revealObserver: IntersectionObserver | undefined
let motionPreference: MediaQueryList | undefined

function setupSectionReveal(): void {
  const page = homePage.value
  if (!page || !('IntersectionObserver' in window) || motionPreference?.matches) return

  revealObserver?.disconnect()
  const targets = page.querySelectorAll<HTMLElement>(
    '.section:not(.hero-section)',
  )

  targets.forEach(target => target.classList.remove('is-revealed'))
  revealEnabled.value = true

  void nextTick(() => {
    revealObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-revealed')
          revealObserver?.unobserve(entry.target)
        }
      })
    }, { threshold: 0, rootMargin: '0px 0px -8% 0px' })

    targets.forEach(target => revealObserver?.observe(target))
  })
}

function updateMotionPreference(event: MediaQueryListEvent): void {
  if (event.matches) {
    revealObserver?.disconnect()
    revealEnabled.value = false
    return
  }

  setupSectionReveal()
}

onMounted(() => {
  motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)')
  motionPreference.addEventListener('change', updateMotionPreference)
  setupSectionReveal()
})

onBeforeUnmount(() => {
  revealObserver?.disconnect()
  motionPreference?.removeEventListener('change', updateMotionPreference)
})

const { siteUrl } = useNavigation()
const { footerCompanyName, hotline, address, footerTaxId, logo } = useSiteSettings()

useHead({
  script: [
    {
      type: 'application/ld+json',
      textContent: JSON.stringify(
        buildOrganizationJsonLd({
          name: footerCompanyName.value,
          url: `${siteUrl.replace(/\/$/, '')}/`,
          logo: logo.value,
          hotline: hotline.value,
          address: address.value,
          taxId: footerTaxId.value,
        }),
      ),
    },
  ],
})

const cmsPage = await useCmsPageMeta('home', {
  title: computed(() => t('home.meta_title')),
  description: computed(() => t('home.meta_desc')),
})
</script>
