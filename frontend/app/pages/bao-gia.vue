<template>
  <main class="pricing-page">
    <EditorialPageHero
      title-id="pricing-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-label="t('pricing_page.banner_title')"
      :eyebrow="t('pricing_page.hero_eyebrow')"
      :title="t('pricing_page.banner_title')"
      :description="t('pricing_page.hero_desc')"
      :image="cmsPage?.image || settings?.pricing_banner || '/images/pg.webp'"
      :image-mobile="cmsPage?.image || settings?.default_page_banner_mobile || '/images/pg-mobile.webp'"
      :image-alt="t('pricing_page.hero_image_alt')"
      :cta-label="t('pricing_page.hero_cta')"
      cta-to="/lien-he#consultation-form"
      :caption="t('pricing_page.hero_caption')"
    />

    <section class="calculator-section" aria-labelledby="calculator-heading">
      <div class="calculator-intro">
        <p class="eyebrow"><span></span> {{ t('pricing_page.section_eyebrow') }}</p>
        <h2 id="calculator-heading">
          {{ t('pricing_page.section_title') }}<br>
          <em>{{ t('pricing_page.section_title_accent') }}</em>
        </h2>
        <p>{{ t('pricing_page.section_desc') }}</p>
        <div class="estimate-notice" role="note">
          <span aria-hidden="true">!</span>
          <p><strong>{{ pricingEstimateNotice }}</strong> {{ t('pricing_page.notice_text') }}</p>
        </div>
      </div>

      <div class="calculator-panel">
        <PricingControls
          v-model:building-type="buildingType"
          v-model:floor-area="floorArea"
          v-model:floor-count="floorCount"
          v-model:package-type="packageType"
          v-model:include-design="includeDesign"
          v-model:selected-addons="selectedAddons"
          :building-types="buildingTypes"
          :construction-packages="constructionPackages"
          :floor-count-options="floorCountOptions"
          :optional-services="optionalServices"
          :design-service-rate="designServiceRate"
          :area-error="areaError"
        />

        <PricingSummary
          :building-type-label="selectedBuildingTypeLabel"
          :is-valid-area="isValidArea"
          :total-area="totalArea"
          :total-estimate="totalEstimate"
          :breakdown="breakdown"
          @reset="resetCalculator"
        />
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import PricingControls from '~/components/pricing/PricingControls.vue'
import PricingSummary from '~/components/pricing/PricingSummary.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { useRealEstate } from '~/composables/useRealEstate'
import { buildOrganizationJsonLd } from '~/utils/seoHelper'
import pricingData from '~/data/pricingEstimate.json'
import type { BuildingType, ConstructionPackage, ConstructionPackageOption } from '~/types/content'

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { getCostEstimation } = useRealEstate()
const { settings, footerCompanyName, hotline, address, footerTaxId, logo } = useSiteSettings()

const { data: remoteEstimation } = await useAsyncData(
  'cost-estimation-config',
  async () => {
    try {
      const res = await getCostEstimation()
      if (res && res.success && res.data) {
        return res.data
      }
    } catch {
      // fallback
    }
    return null
  },
  { default: () => null },
)

const activeEstimationData = computed(() => {
  const remote = remoteEstimation.value
  return {
    buildingTypes: (remote?.buildingTypes || pricingData.buildingTypes) as Array<{ value: BuildingType; label: string }>,
    constructionPackages: (remote?.constructionPackages || pricingData.constructionPackages) as ConstructionPackageOption[],
    designServiceRate: (remote?.designServiceRate ?? pricingData.designServiceRate) as number,
    floorCountOptions: (remote?.floorCountOptions || pricingData.floorCountOptions) as number[],
    optionalServices: (remote?.optionalServices || pricingData.optionalServices) as Array<{ id: string; label: string; ratePerSqm: number }>,
    pricingEstimateNotice: (remote?.pricingEstimateNotice || pricingData.pricingEstimateNotice) as string,
  }
})

const buildingTypes = computed(() => activeEstimationData.value.buildingTypes)
const constructionPackages = computed(() => activeEstimationData.value.constructionPackages)
const designServiceRate = computed(() => activeEstimationData.value.designServiceRate)
const floorCountOptions = computed(() => activeEstimationData.value.floorCountOptions)
const optionalServices = computed(() => activeEstimationData.value.optionalServices)
const pricingEstimateNotice = computed(() => activeEstimationData.value.pricingEstimateNotice)

const buildingType = ref<BuildingType>('townhouse')
const floorArea = ref(100)
const floorCount = ref(2)
const packageType = ref<ConstructionPackage>('standard')
const includeDesign = ref(false)
const selectedAddons = ref<string[]>([])

const areaError = computed(() => {
  if (!Number.isInteger(floorArea.value) || floorArea.value < 20 || floorArea.value > 2000) {
    return t('pricing_page.error_area')
  }
  return ''
})

const isValidArea = computed(() => !areaError.value)
const totalArea = computed(() => floorArea.value * floorCount.value)
const selectedPackage = computed(() => constructionPackages.value.find(item => item.value === packageType.value))
const selectedBuildingTypeLabel = computed(() => buildingTypes.value.find(item => item.value === buildingType.value)?.label || '')

const breakdown = computed(() => {
  if (!isValidArea.value || !selectedPackage.value) return []
  const lines = [
    { label: selectedPackage.value.label, amount: totalArea.value * selectedPackage.value.ratePerSqm },
  ]
  if (includeDesign.value) {
    lines.push({ label: t('pricing_page.design_service'), amount: totalArea.value * designServiceRate.value })
  }
  optionalServices.value.filter(service => selectedAddons.value.includes(service.id)).forEach((service) => {
    lines.push({ label: service.label, amount: totalArea.value * service.ratePerSqm })
  })
  return lines
})

const totalEstimate = computed(() => breakdown.value.reduce((total, line) => total + line.amount, 0))

function resetCalculator(): void {
  buildingType.value = 'townhouse'
  floorArea.value = 100
  floorCount.value = 2
  packageType.value = 'standard'
  includeDesign.value = false
  selectedAddons.value = []
}

const pageTitle = computed(() => t('pricing_page.meta_title'))
const pageDescription = computed(() => t('pricing_page.meta_desc'))
const canonicalUrl = `${siteUrl.replace(/\/$/, '')}/bao-gia`

useHead({
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: [
    {
      type: 'application/ld+json',
      textContent: JSON.stringify(
        buildOrganizationJsonLd({
          name: footerCompanyName.value,
          url: canonicalUrl,
          logo: logo.value,
          hotline: hotline.value,
          address: address.value,
          taxId: footerTaxId.value,
        }),
      ),
    },
  ],
})

const cmsPage = await useCmsPageMeta('pricing', {
  title: pageTitle,
  description: pageDescription,
})
</script>

<style scoped>
.pricing-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.calculator-section {
  width: min(1280px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
  padding: clamp(82px, 9vw, 125px) 0;
}

.calculator-intro {
  max-width: 720px;
  margin-bottom: 42px;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-gold);
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.7px;
}

.eyebrow > span {
  width: 30px;
  height: 1px;
  background: currentColor;
}

.calculator-intro h2 {
  margin-top: 18px;
  color: var(--color-text);
  font-size: clamp(36px, 4.4vw, 58px);
  font-weight: 500;
  letter-spacing: -1.8px;
  line-height: 1.13;
}

.calculator-intro h2 em {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-weight: 400;
}

.calculator-intro > p:not(.eyebrow) {
  max-width: 580px;
  margin-top: 17px;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.8;
}

.estimate-notice {
  display: grid;
  grid-template-columns: 25px minmax(0, 1fr);
  gap: 12px;
  margin-top: 23px;
  padding: 16px 0;
  border-top: 1px solid rgba(214, 179, 106, 0.5);
  border-bottom: 1px solid rgba(214, 179, 106, 0.25);
}

.estimate-notice > span {
  display: grid;
  width: 20px;
  height: 20px;
  place-items: center;
  border: 1px solid var(--color-gold);
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 12px;
}

.estimate-notice p {
  color: var(--color-muted);
  font-size: 10px;
  line-height: 1.8;
}

.estimate-notice strong {
  color: var(--color-champagne);
  font-size: 9px;
  letter-spacing: 0.5px;
}

.calculator-panel {
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(280px, 0.75fr);
  border-top: 1px solid var(--color-border);
}

@media (max-width: 820px) {
  .calculator-panel {
    grid-template-columns: 1fr;
  }
}
</style>
