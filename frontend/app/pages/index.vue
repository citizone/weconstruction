<template>
  <div ref="homePage" class="home-page" :class="{ 'motion-reveal-enabled': revealEnabled }">
    <HomeHero />
    <HomeTrustIntro />
    <HomeServicesProjects />
    <HomeBenefitsPricingProcess />
    <HomeGalleryJournal />
    <HomeMotionVideo />
    <HomeConsultation />
  </div>
</template>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import HomeHero from '~/components/home/HomeHero.vue'
import HomeTrustIntro from '~/components/home/HomeTrustIntro.vue'
import HomeServicesProjects from '~/components/home/HomeServicesProjects.vue'
import HomeBenefitsPricingProcess from '~/components/home/HomeBenefitsPricingProcess.vue'
import HomeGalleryJournal from '~/components/home/HomeGalleryJournal.vue'
import HomeMotionVideo from '~/components/home/HomeMotionVideo.vue'
import HomeConsultation from '~/components/home/HomeConsultation.vue'

const homePage = ref<HTMLElement | null>(null)
const revealEnabled = ref(false)
let revealObserver: IntersectionObserver | undefined
let motionPreference: MediaQueryList | undefined

function setupSectionReveal(): void {
  const page = homePage.value
  if (!page || !('IntersectionObserver' in window) || motionPreference?.matches) return

  revealObserver?.disconnect()
  const targets = page.querySelectorAll<HTMLElement>(
    '.trust-strip, .section:not(.hero-section), .work-motion, .consultation-section',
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

useHead({
  title: 'WE Construction | Thiết kế & thi công kiến trúc',
  meta: [
    {
      name: 'description',
      content: 'Giải pháp thiết kế và thi công nhà ở trọn gói, kết hợp thẩm mỹ kiến trúc, công năng tối ưu và chất lượng bền vững.'
    }
  ]
})
</script>
