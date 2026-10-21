<template>
  <section id="pricing" class="section home-estimate-section" aria-labelledby="home-estimate-title">
    <div class="section-heading">
      <div>
        <h2 id="home-estimate-title">{{ t('home.estimate.title') }}</h2>
      </div>
    </div>

    <div class="home-estimate-panel">
      <div class="home-estimate-controls">
        <div class="home-estimate-field">
          <label for="home-land-width">{{ t('home.estimate.land_width') }}</label>
          <input id="home-land-width" v-model.number="landWidth" type="number" min="1" max="100" step="0.5" inputmode="decimal">
        </div>

        <div class="home-estimate-field">
          <label for="home-land-length">{{ t('home.estimate.land_length') }}</label>
          <input id="home-land-length" v-model.number="landLength" type="number" min="1" max="200" step="0.5" inputmode="decimal">
        </div>

        <div class="home-estimate-field">
          <label for="home-foundation">{{ t('home.estimate.foundation') }}</label>
          <select id="home-foundation" v-model="foundation">
            <option v-for="option in foundationOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-floor-count">{{ t('home.estimate.floor_count') }}</label>
          <select id="home-floor-count" v-model.number="floorCount">
            <option v-for="floors in floorOptions" :key="floors" :value="floors">{{ floors }} {{ t('home.estimate.floors_suffix') }}</option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-roof">{{ t('home.estimate.roof') }}</label>
          <select id="home-roof" v-model="roof">
            <option v-for="option in roofOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-yard">{{ t('home.estimate.yard') }}</label>
          <select id="home-yard" v-model="yard">
            <option v-for="option in yardOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </div>

        <fieldset class="calculator-fieldset">
          <legend>{{ t('home.estimate.package') }}</legend>
          <div class="home-package-options">
            <label v-for="option in packages" :key="option.value" class="home-package-option" :class="{ 'is-selected': packageType === option.value }">
              <input v-model="packageType" type="radio" name="homeConstructionPackage" :value="option.value">
              <span>{{ option.label }}</span>
            </label>
          </div>
        </fieldset>
      </div>

      <aside class="home-estimate-summary" aria-live="polite">
        <h3>{{ t('home.estimate.summary_title') }}</h3>
        <p class="home-estimate-total"><strong>{{ formatNumber(estimatedTotal) }}</strong><span>{{ t('common.currency') }}</span></p>
        <dl>
          <div><dt>{{ t('home.estimate.land_area') }}</dt><dd>{{ formatArea(landArea) }}</dd></div>
          <div><dt>{{ t('home.estimate.floor_area') }}</dt><dd>{{ formatArea(floorArea) }} ({{ floorCount }} {{ t('home.estimate.floors_suffix') }})</dd></div>
          <div><dt>{{ t('home.estimate.equivalent_area') }}</dt><dd>{{ formatArea(equivalentArea) }}</dd></div>
          <div><dt>{{ t('home.estimate.applied_rate') }}</dt><dd>{{ formatNumber(selectedPackage.ratePerSqm) }} {{ t('common.unit_rate') }}</dd></div>
        </dl>
        <p class="home-estimate-disclaimer">{{ t('home.estimate.disclaimer') }}</p>
        <NuxtLink class="home-estimate-cta" to="/consultation#consultation-form">{{ t('home.estimate.cta') }} <span aria-hidden="true">↗</span></NuxtLink>
        <p class="home-estimate-mock-note">{{ t('home.estimate.mock_note') }}</p>
      </aside>
    </div>
  </section>
</template>

<script setup lang="ts">
import { useI18n } from '~/composables/useI18n'
import { useEstimateCalculator } from '~/composables/useEstimateCalculator'

const { t } = useI18n()
const {
  landWidth,
  landLength,
  floorCount,
  foundation,
  roof,
  yard,
  packageType,
  packages,
  foundationOptions,
  roofOptions,
  yardOptions,
  floorOptions,
  landArea,
  floorArea,
  equivalentArea,
  selectedPackage,
  estimatedTotal,
  formatNumber,
  formatArea
} = useEstimateCalculator()
</script>
