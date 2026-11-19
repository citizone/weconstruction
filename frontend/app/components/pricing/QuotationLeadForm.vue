<template>
  <section id="investor-form-section" class="quote-section investor-section" aria-labelledby="investor-section-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">05</span>
      <h2 id="investor-section-title">{{ t('quote_page.investor_section') }}</h2>
    </div>

    <form class="investor-form" novalidate @submit.prevent="submitInvestorForm">
      <div class="investor-fields">
        <div class="quote-field">
          <label for="investor-name">{{ t('quote_page.investor_name') }} *</label>
          <input
            id="investor-name"
            v-model="investor.name"
            type="text"
            autocomplete="name"
            placeholder="Nhập họ và tên của quý khách"
            required
          >
        </div>
        <div class="quote-field">
          <label for="investor-phone">{{ t('quote_page.investor_phone') }} *</label>
          <input
            id="investor-phone"
            v-model="investor.phone"
            type="tel"
            inputmode="tel"
            autocomplete="tel"
            placeholder="Nhập số điện thoại liên hệ"
            required
          >
        </div>
        <div class="quote-field">
          <label for="investor-email">{{ t('quote_page.investor_email') }}</label>
          <input
            id="investor-email"
            v-model="investor.email"
            type="email"
            autocomplete="email"
            placeholder="Nhập email nhận bản vẽ / dự toán"
          >
        </div>
        <div class="quote-field quote-field--full">
          <label for="investor-notes">Ghi chú yêu cầu dự toán</label>
          <textarea
            id="investor-notes"
            v-model="investor.note"
            rows="3"
            class="form-control"
            placeholder="Yêu cầu cụ thể, địa chỉ công trình hoặc thời gian khởi công dự kiến..."
          />
        </div>
      </div>

      <div class="investor-submit-wrap">
        <button class="button-gold investor-submit" type="submit" :disabled="isSubmitting">
          {{ submitButtonLabel }}
        </button>
      </div>
      <p v-if="formStatus" class="form-status" :class="{ 'is-error': formIsError }" role="status">
        {{ formStatus }}
      </p>
    </form>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { submitConsultRequest } from '~/services/consultService'

const props = defineProps<{
  initialNote?: string
  quoteDetails?: string
  disclaimer?: {
    text?: string
    cta_label?: string
    cta_url?: string
  }
}>()

const { t } = useI18n()

const submitButtonLabel = computed(() => {
  if (isSubmitting.value) return t('quote_page.submit_loading')
  const custom = props.disclaimer?.cta_label
  if (!custom || /^(cta\s*button\s*text|cta_text|cta_button_text)$/i.test(custom.trim())) {
    return 'Liên hệ tư vấn & Nhận báo giá'
  }
  return custom
})

const investor = ref({
  name: '',
  phone: '',
  email: '',
  note: props.initialNote || '',
})

const isSubmitting = ref(false)
const formStatus = ref('')
const formIsError = ref(false)

function setNote(noteText: string) {
  investor.value.note = noteText
}

defineExpose({
  setNote,
  focus() {
    const el = document.getElementById('investor-name')
    if (el) el.focus({ preventScroll: true })
  },
})

async function submitInvestorForm() {
  if (!investor.value.name.trim() || !investor.value.phone.trim()) {
    formStatus.value = 'Vui lòng điền họ tên và số điện thoại liên hệ.'
    formIsError.value = true
    return
  }

  isSubmitting.value = true
  formStatus.value = ''
  formIsError.value = false

  try {
    const payloadContent = props.quoteDetails
      ? `${props.quoteDetails}\n\n${investor.value.note ? `Ghi chú thêm: ${investor.value.note}` : ''}`
      : investor.value.note || 'Yêu cầu dự toán từ trang Báo Giá'

    const res = await submitConsultRequest({
      name: investor.value.name.trim(),
      phone: investor.value.phone.trim(),
      email: investor.value.email.trim() || undefined,
      content: payloadContent,
      subject: `Yêu cầu dự toán trực tiếp (${investor.value.phone.trim()})`,
    })

    if (res.success) {
      formStatus.value = res.message || 'Gửi yêu cầu thành công! Đội ngũ WECONS sẽ liên hệ với quý khách trong vòng 24h.'
      formIsError.value = false
      investor.value = { name: '', phone: '', email: '', note: '' }
    } else {
      formStatus.value = res.message || 'Gửi yêu cầu không thành công, vui lòng thử lại hoặc gọi Hotline.'
      formIsError.value = true
    }
  } catch (err: any) {
    formStatus.value = 'Đã có lỗi xảy ra. Quý khách vui lòng gọi Hotline trực tiếp để được hỗ trợ nhanh nhất.'
    formIsError.value = true
  } finally {
    isSubmitting.value = false
  }
}
</script>

<style scoped>
.quote-section.investor-section {
  display: none;
}
.quote-section {
  margin-top: 16px;
  padding: clamp(22px, 3vw, 32px);
  border: 1px solid rgba(214, 179, 106, 0.4);
  background: #121212;
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 12px;
  margin-bottom: 18px;
}

.section-number {
  flex: 0 0 auto;
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: var(--font-size-medium);
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  color: #ffffff;
  font-size: var(--font-size-large);
  font-weight: 600;
  margin: 0;
}

.investor-fields {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}

.quote-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.quote-field--full {
  grid-column: 1 / -1;
}

.quote-field label {
  color: #f0ede6;
  font-size: var(--font-size-small);
  font-weight: 500;
}

.quote-field input,
.quote-field textarea {
  width: 100%;
  background: #141414;
  border: 1px solid #393939;
  border-radius: 0;
  color: #ffffff;
  padding: 9px 12px;
  font-size: var(--font-size-small);
  outline: none;
  transition: border-color 0.2s;
}

.quote-field input:focus,
.quote-field textarea:focus {
  border-color: #d5a91f;
}

.button-gold {
  margin-top: 24px;
  min-height: 40px;
  background: #d5a91f;
  color: #101114;
  font-weight: 600;
  font-size: var(--font-size-small);
  border: none;
  border-radius: 0;
  padding: 0 24px;
  cursor: pointer;
  transition: background 0.2s;
}

.investor-submit {
  position: absolute;
  top: 0;
  left: 50%;
  margin: 0;
  transform: translateX(-50%);
}

.investor-submit-wrap {
  position: relative;
  height: 64px;
  margin-top: 24px;
}

.button-gold:hover:not(:disabled) {
  background: #e2b629;
}

.button-gold:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.form-status {
  margin-top: 16px;
  padding: 12px 16px;
  border-radius: 4px;
  background: rgba(46, 213, 115, 0.15);
  color: #2ed573;
  border: 1px solid rgba(46, 213, 115, 0.3);
  font-size: var(--font-size-medium);
}

.form-status.is-error {
  background: rgba(255, 71, 87, 0.15);
  color: #ff4757;
  border-color: rgba(255, 71, 87, 0.3);
}

@media (max-width: 991px) {
  .investor-fields {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .investor-fields {
    grid-template-columns: minmax(0, 1fr);
  }

  .button-gold {
    width: 100%;
  }

  .investor-submit {
    left: 0;
    transform: none;
  }
}
</style>
