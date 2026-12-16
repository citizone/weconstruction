<template>
  <ConstructionServiceLanding v-if="slug === 'xay-nha-tron-goi'" />
  <ServiceDetailPage v-else :slug="detailSlug" />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import ConstructionServiceLanding from '~/components/services/ConstructionServiceLanding.vue'
import ServiceDetailPage from '~/components/services/ServiceDetailPage.vue'

const route = useRoute()
const slug = computed(() => String(route.params.slug || ''))

if (slug.value === 'thi-cong-xay-dung') {
  throw createError({ statusCode: 404, statusMessage: 'Page not found' })
}

const detailSlug = computed(() =>
  slug.value === 'thi-cong-noi-that' ? 'thiet-ke-noi-that' : slug.value,
)
</script>
