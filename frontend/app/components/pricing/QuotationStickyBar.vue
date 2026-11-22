<template>
  <aside
    class="quotation-sticky-bar"
    :class="{ 'is-visible': visible }"
    role="region"
    aria-label="Tổng tạm tính"
    :aria-hidden="!visible"
    :inert="!visible"
  >
    <div class="quotation-sticky-bar__content">
      <div class="quotation-sticky-bar__summary">
        <span class="quotation-sticky-bar__label">
          {{ vatEnabled ? 'Tạm tính (đã gồm VAT)' : 'Tạm tính (chưa VAT)' }}
        </span>
        <strong class="quotation-sticky-bar__amount" :class="{ 'is-updating': isUpdating }" aria-hidden="true">
          {{ formatNumber(total) }} đ
        </strong>
        <span class="quotation-sticky-bar__announcement" aria-live="polite" aria-atomic="true">
          {{ announcedSummary }}
        </span>
      </div>
      <button class="quotation-sticky-bar__button" type="button" @click="emit('request-quote')">
        Nhận báo giá
      </button>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { formatNumber } from '~/utils/formatters'

const props = defineProps<{
  total: number
  vatEnabled: boolean
  visible: boolean
}>()

const emit = defineEmits<{
  (event: 'request-quote'): void
}>()

const isUpdating = ref(false)
const getAnnouncement = (total: number, vatEnabled: boolean) => {
  const label = vatEnabled ? 'Tạm tính đã gồm VAT' : 'Tạm tính chưa VAT'
  return `${label}: ${formatNumber(total)} đồng`
}
const announcedSummary = ref(getAnnouncement(props.total, props.vatEnabled))
let announcementTimer: ReturnType<typeof setTimeout> | undefined
let updateTimer: ReturnType<typeof setTimeout> | undefined

watch(
  () => [props.total, props.vatEnabled] as const,
  ([total, vatEnabled]) => {
    if (announcementTimer) clearTimeout(announcementTimer)
    if (updateTimer) clearTimeout(updateTimer)

    isUpdating.value = true
    updateTimer = setTimeout(() => {
      isUpdating.value = false
    }, 300)

    announcementTimer = setTimeout(() => {
      announcedSummary.value = getAnnouncement(total, vatEnabled)
    }, 400)
  },
)

onBeforeUnmount(() => {
  if (announcementTimer) clearTimeout(announcementTimer)
  if (updateTimer) clearTimeout(updateTimer)
})
</script>

<style scoped>
.quotation-sticky-bar {
  position: fixed;
  z-index: 40;
  right: 0;
  bottom: 0;
  left: 0;
  padding: 12px 16px calc(12px + env(safe-area-inset-bottom, 0px));
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  background: #101010;
  box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.35);
  opacity: 0;
  visibility: hidden;
  transform: translateY(100%);
  transition: transform 250ms ease, opacity 250ms ease, visibility 0s linear 250ms;
}

.quotation-sticky-bar.is-visible {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
  transition-delay: 0s;
}

.quotation-sticky-bar__content {
  display: flex;
  width: min(100%, 1200px);
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin: 0 auto;
}

.quotation-sticky-bar__summary {
  display: grid;
  min-width: 0;
  gap: 2px;
}

.quotation-sticky-bar__label {
  color: #c9c9c9;
  font-size: var(--font-size-small);
  line-height: 1.3;
}

.quotation-sticky-bar__amount {
  color: var(--color-gold, #d6b36a);
  font-size: var(--font-size-medium);
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  line-height: 1.25;
  white-space: nowrap;
}

.quotation-sticky-bar__amount.is-updating {
  text-shadow: 0 0 10px rgba(214, 179, 106, 0.65);
}

.quotation-sticky-bar__announcement {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  clip-path: inset(50%);
}

.quotation-sticky-bar__button {
  display: inline-flex;
  min-width: 0;
  min-height: 48px;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  padding: 8px 14px;
  border: 0;
  border-radius: 7px;
  background: var(--color-gold, #d6b36a);
  color: #121212;
  font: inherit;
  font-size: var(--font-size-small);
  font-weight: 700;
  white-space: nowrap;
  cursor: pointer;
}

.quotation-sticky-bar__button:focus-visible {
  outline: 2px solid #f1d899;
  outline-offset: 2px;
}

@media (min-width: 640px) {
  .quotation-sticky-bar {
    display: none;
  }
}

@media (max-width: 359px) {
  .quotation-sticky-bar__content {
    gap: 8px;
  }

  .quotation-sticky-bar__button {
    padding-right: 10px;
    padding-left: 10px;
    font-size: var(--font-size-small);
  }
}

@media (prefers-reduced-motion: reduce) {
  .quotation-sticky-bar,
  .quotation-sticky-bar__amount {
    transition: none;
  }

  .quotation-sticky-bar__amount.is-updating {
    text-shadow: none;
  }
}
</style>
