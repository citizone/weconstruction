<template>
  <section id="investor-form-section" class="quote-section investor-section" aria-labelledby="investor-section-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">03</span>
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

      <button class="button-gold investor-submit" type="submit" :disabled="isSubmitting">
        {{ isSubmitting ? t('quote_page.submit_loading') : 'Gửi yêu cầu nhận dự toán miễn phí' }}
      </button>
      <p v-if="formStatus" class="form-status" :class="{ 'is-error': formIsError }" role="status">
        {{ formStatus }}
      </p>
    </form>
  </section>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { submitConsultRequest } from '~/services/consultService'

const props = defineProps<{
  initialNote?: string
  quoteDetails?: string
}>()

const { t } = useI18n()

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
    if (el) el.focus()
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
.quote-section {
  margin-top: 36px;
  padding: clamp(28px, 4vw, 48px);
  border: 1px solid #2b2e35;
  background: #141518;
  border-radius: 8px;
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 16px;
  margin-bottom: 28px;
}

.section-number {
  flex: 0 0 auto;
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: 26px;
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  color: #ffffff;
  font-size: clamp(22px, 2.2vw, 28px);
  font-weight: 600;
  margin: 0;
}

.investor-fields {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.quote-field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.quote-field--full {
  grid-column: 1 / -1;
}

.quote-field label {
  color: #cfd2d8;
  font-size: 14px;
  font-weight: 500;
}

.quote-field input,
.quote-field textarea {
  width: 100%;
  background: #101114;
  border: 1px solid #32363f;
  border-radius: 4px;
  color: #ffffff;
  padding: 12px 14px;
  font-size: 15px;
  outline: none;
  transition: border-color 0.2s;
}

.quote-field input:focus,
.quote-field textarea:focus {
  border-color: #d6b36a;
}

.button-gold {
  margin-top: 24px;
  min-height: 50px;
  background: #d6b36a;
  color: #101114;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 4px;
  padding: 0 32px;
  cursor: pointer;
  transition: background 0.2s;
}

.button-gold:hover:not(:disabled) {
  background: #e2c179;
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
  font-size: 14px;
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
}
</style>

