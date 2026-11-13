<template>
  <ConstructionServiceLanding v-if="slug === 'thi-cong-xay-dung'" />
  <ServiceDetailPage v-else :slug="slug" />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import ConstructionServiceLanding from '~/components/services/ConstructionServiceLanding.vue'
import ServiceDetailPage from '~/components/services/ServiceDetailPage.vue'

const route = useRoute()
const slug = computed(() => String(route.params.slug || ''))
</script>
