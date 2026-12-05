<template>
  <Teleport to="body">
    <template v-if="isMobile">
      <Transition name="estimate-sticky-sheet">
        <div
          v-show="visible && isExpanded"
          class="estimate-sticky-sheet-layer"
          @click.self="closeDetails"
        >
          <section
            :id="sheetId"
            class="estimate-sticky-sheet"
            role="region"
            aria-label="Chi tiết dự toán"
          >
            <dl class="estimate-sticky-sheet__details">
              <div v-for="row in rows" :key="row.label">
                <dt>{{ row.label }}</dt>
                <dd>{{ row.value }}</dd>
              </div>
            </dl>
            <p v-if="disclaimer" class="estimate-sticky-sheet__disclaimer">
              {{ disclaimer }}
            </p>
          </section>
        </div>
      </Transition>

      <Transition
        name="estimate-sticky-bar"
        @before-enter="setBarOffset"
        @after-leave="clearBarOffsetAfterLeave"
        @leave-cancelled="setBarOffset"
      >
        <div v-if="visible" class="estimate-sticky-bar">
          <div class="estimate-sticky-bar__summary">
            <span class="estimate-sticky-bar__label">Tạm tính</span>
            <strong
              class="estimate-sticky-bar__price"
              aria-live="polite"
              aria-atomic="true"
            >
              {{ price }}
            </strong>
          </div>

          <button
            ref="detailsButton"
            class="estimate-sticky-bar__details-button"
            type="button"
            :aria-expanded="isExpanded"
            :aria-controls="sheetId"
            :aria-label="isExpanded ? 'Đóng chi tiết dự toán' : 'Xem chi tiết dự toán'"
            @click="toggleDetails"
          >
            <span class="estimate-sticky-bar__chevron" aria-hidden="true"></span>
          </button>

          <NuxtLink class="estimate-sticky-bar__cta" :to="ctaLink">
            Nhận tư vấn
          </NuxtLink>
        </div>
      </Transition>
    </template>
  </Teleport>
</template>

<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'

interface EstimateDetailRow {
  label: string
  value: string
}

const props = defineProps<{
  isMobile: boolean
  visible: boolean
  price: string
  rows: EstimateDetailRow[]
  disclaimer: string
  ctaLink: string
}>()

const sheetId = 'home-estimate-sticky-details'
const isExpanded = ref(false)
const detailsButton = ref<HTMLButtonElement | null>(null)

function setBarOffset() {
  if (!props.visible || !props.isMobile) return
  document.documentElement.classList.add('estimate-bar-active')
}

function clearBarOffsetAfterLeave() {
  if (!props.visible || !props.isMobile) {
    document.documentElement.classList.remove('estimate-bar-active')
  }
}

function closeDetails() {
  isExpanded.value = false
}

function toggleDetails() {
  isExpanded.value = !isExpanded.value
}

function handleKeydown(event: KeyboardEvent) {
  if (event.key !== 'Escape' || !isExpanded.value) return
  closeDetails()
  detailsButton.value?.focus()
}

watch(isExpanded, (expanded) => {
  if (!import.meta.client) return

  if (expanded) {
    window.addEventListener('keydown', handleKeydown)
  } else {
    window.removeEventListener('keydown', handleKeydown)
  }
})

watch(
  () => [props.visible, props.isMobile] as const,
  ([visible, isMobile]) => {
    if (!visible || !isMobile) closeDetails()
    if (!isMobile) document.documentElement.classList.remove('estimate-bar-active')
  },
)

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
  document.documentElement.classList.remove('estimate-bar-active')
})
</script>
