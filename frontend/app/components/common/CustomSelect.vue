<template>
  <div class="custom-select">
    <select
      :id="id"
      class="custom-select-control"
      :class="{ 'custom-select-control--compact': size === 'compact' }"
      :value="modelValue"
      :disabled="disabled"
      @change="updateValue"
    >
      <option v-for="option in options" :key="option.value" :value="option.value">
        {{ option.label }}
      </option>
    </select>
    <span class="custom-select-indicator" aria-hidden="true"></span>
  </div>
</template>

<script setup lang="ts">
export type CustomSelectOption = {
  value: string
  label: string
}

defineProps<{
  id: string
  modelValue: string
  options: readonly CustomSelectOption[]
  disabled?: boolean
  size?: 'default' | 'compact'
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

function updateValue(event: Event): void {
  emit('update:modelValue', (event.target as HTMLSelectElement).value)
}
</script>

<style scoped>
.custom-select {
  position: relative;
  width: 100%;
}

.custom-select-control {
  display: block;
  width: 100%;
  height: 40px;
  min-height: 40px;
  padding: 0 40px 0 12px;
  border: 1px solid #393939;
  border-radius: 0;
  outline: none;
  background: #141414;
  color: #f5f2eb;
  font: inherit;
  font-size: var(--font-size-small);
  appearance: none;
  cursor: pointer;
}

.custom-select-control--compact {
  height: 36px;
  min-height: 36px;
}

.custom-select-control:focus-visible {
  border-color: #d5a91f;
}

.custom-select-control:disabled {
  background: #1b1b1b;
  color: #858585;
  cursor: not-allowed;
  opacity: 0.6;
}

.custom-select-control option {
  background: #141414;
  color: #f5f2eb;
}

.custom-select-indicator {
  position: absolute;
  top: 50%;
  right: 18px;
  width: 9px;
  height: 9px;
  border-right: 1px solid currentColor;
  border-bottom: 1px solid currentColor;
  color: #a9a9a9;
  pointer-events: none;
  transform: translateY(-70%) rotate(45deg);
}
</style>
