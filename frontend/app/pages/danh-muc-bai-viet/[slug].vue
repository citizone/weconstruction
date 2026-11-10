<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const slug = computed(() => String(route.params.slug || ''))
await navigateTo(slug.value ? `/tin-tuc/danh-muc/${encodeURIComponent(slug.value)}` : '/tin-tuc', { redirectCode: 301, replace: true })
</script>
