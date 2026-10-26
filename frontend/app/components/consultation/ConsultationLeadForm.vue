<template>
  <form id="consultation-form" class="consultation-lead-form" novalidate :aria-busy="submitting" @submit.prevent="handleSubmit">
    <div class="consultation-form-heading">
      <span>{{ t('consultation_form.step_badge') }}</span>
      <p>{{ t('consultation_form.step_heading') }}</p>
    </div>

    <div class="consultation-field">
      <label for="lead-name">{{ t('consultation_form.name_label') }} <span aria-hidden="true">*</span></label>
      <input
        id="lead-name"
        v-model.trim="form.name"
        name="name"
        type="text"
        autocomplete="name"
        maxlength="120"
        required
        :aria-invalid="Boolean(errors.name)"
        :aria-describedby="errors.name ? 'lead-name-error' : undefined"
        :placeholder="t('consultation_form.name_placeholder')"
        @input="clearError('name')"
      >
      <p v-if="errors.name" id="lead-name-error" class="field-error" role="alert">{{ errors.name }}</p>
    </div>

    <div class="consultation-field-grid">
      <div class="consultation-field">
        <label for="lead-phone">{{ t('consultation_form.phone_label') }} <span aria-hidden="true">*</span></label>
        <input
          id="lead-phone"
          v-model.trim="form.phone"
          name="phone"
          type="tel"
          autocomplete="tel"
          maxlength="20"
          required
          :aria-invalid="Boolean(errors.phone)"
          :aria-describedby="errors.phone ? 'lead-phone-error' : undefined"
          :placeholder="t('consultation_form.phone_placeholder')"
          @input="clearError('phone')"
        >
        <p v-if="errors.phone" id="lead-phone-error" class="field-error" role="alert">{{ errors.phone }}</p>
      </div>
      <div class="consultation-field">
        <label for="lead-email">{{ t('consultation_form.email_label') }} <span class="optional-label">{{ t('consultation_form.optional') }}</span></label>
        <input
          id="lead-email"
          v-model.trim="form.email"
          name="email"
          type="email"
          autocomplete="email"
          maxlength="120"
          :aria-invalid="Boolean(errors.email)"
          :aria-describedby="errors.email ? 'lead-email-error' : undefined"
          :placeholder="t('consultation_form.email_placeholder')"
          @input="clearError('email')"
        >
        <p v-if="errors.email" id="lead-email-error" class="field-error" role="alert">{{ errors.email }}</p>
      </div>
    </div>

    <div class="consultation-field-grid">
      <div class="consultation-field">
        <label for="lead-project-type">{{ t('consultation_form.project_type_label') }} <span class="optional-label">{{ t('consultation_form.optional') }}</span></label>
        <select id="lead-project-type" v-model="form.projectType" name="projectType">
          <option value="">{{ t('consultation_form.project_type_placeholder') }}</option>
          <option v-for="type in projectTypes" :key="type" :value="type">{{ type }}</option>
        </select>
      </div>
      <div class="consultation-field">
        <label for="lead-location">{{ t('consultation_form.location_label') }} <span class="optional-label">{{ t('consultation_form.optional') }}</span></label>
        <input
          id="lead-location"
          v-model.trim="form.location"
          name="location"
          type="text"
          autocomplete="address-level2"
          maxlength="120"
          :placeholder="t('consultation_form.location_placeholder')"
        >
      </div>
    </div>

    <fieldset class="consultation-service-fieldset">
      <legend>{{ t('consultation_form.services_legend') }} <span class="optional-label">{{ t('consultation_form.services_sub') }}</span></legend>
      <div class="consultation-service-options">
        <label v-for="option in serviceOptions" :key="option">
          <input v-model="form.services" type="checkbox" name="services" :value="option">
          <span>{{ option }}</span>
        </label>
      </div>
    </fieldset>

    <div class="consultation-field-grid">
      <div class="consultation-field">
        <label for="lead-budget">{{ t('consultation_form.budget_label') }} <span class="optional-label">{{ t('consultation_form.optional') }}</span></label>
        <select id="lead-budget" v-model="form.budget" name="budget">
          <option value="">{{ t('consultation_form.budget_placeholder') }}</option>
          <option v-for="b in budgetRanges" :key="b" :value="b">{{ b }}</option>
        </select>
      </div>
    </div>

    <div class="consultation-field">
      <label for="lead-note">{{ t('consultation_form.note_label') }} <span class="optional-label">{{ t('consultation_form.optional') }}</span></label>
      <textarea
        id="lead-note"
        v-model.trim="form.note"
        name="note"
        rows="4"
        maxlength="1400"
        :placeholder="t('consultation_form.note_placeholder')"
      ></textarea>
    </div>

    <p v-if="statusMessage" class="form-status" :class="{ 'is-success': submitted, 'is-error': !submitted }" :role="submitted ? 'status' : 'alert'" aria-live="polite">
      {{ statusMessage }}
    </p>

    <button class="consultation-submit" type="submit" :disabled="submitting">
      <span>{{ submitting ? t('consultation_form.btn_submitting') : t('consultation_form.btn_submit') }}</span>
      <span aria-hidden="true">{{ submitting ? '…' : '↗' }}</span>
    </button>
    <p class="consultation-privacy-note">{{ t('consultation_form.privacy_note') }}</p>
  </form>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue'
import { submitConsultRequest } from '~/services/consultService'
import { useI18n } from '~/composables/useI18n'
import {
  DEFAULT_SERVICE_OPTIONS,
  DEFAULT_PROJECT_TYPES,
  DEFAULT_BUDGET_RANGES,
  validatePhone,
  validateEmail,
} from '~/utils/consultHelper'

type LeadField = 'name' | 'phone' | 'email'

const { t } = useI18n()
const serviceOptions = DEFAULT_SERVICE_OPTIONS
const projectTypes = DEFAULT_PROJECT_TYPES
const budgetRanges = DEFAULT_BUDGET_RANGES

const form = reactive({
  name: '',
  phone: '',
  email: '',
  projectType: '',
  location: '',
  services: [] as string[],
  budget: '',
  note: '',
})

const errors = reactive<Partial<Record<LeadField, string>>>({})
const submitting = ref(false)
const submitted = ref(false)
const statusMessage = ref('')

function clearError(field: LeadField): void {
  delete errors[field]
  statusMessage.value = ''
  submitted.value = false
}

function validateForm(): boolean {
  Object.keys(errors).forEach((field) => delete errors[field as LeadField])

  if (form.name.length < 2) {
    errors.name = t('consultation_form.val_name_required')
  }

  if (!validatePhone(form.phone)) {
    errors.phone = t('consultation_form.val_phone_required')
  }

  if (form.email && !validateEmail(form.email)) {
    errors.email = t('consultation_form.val_email_invalid')
  }

  const firstInvalidField = (['name', 'phone', 'email'] as const).find(field => errors[field])
  if (firstInvalidField) {
    document.getElementById(`lead-${firstInvalidField}`)?.focus()
    return false
  }

  return true
}

function resetForm(): void {
  form.name = ''
  form.phone = ''
  form.email = ''
  form.projectType = ''
  form.location = ''
  form.services = []
  form.budget = ''
  form.note = ''
}

async function handleSubmit(): Promise<void> {
  if (submitting.value || !validateForm()) return

  submitting.value = true
  statusMessage.value = ''
  submitted.value = false

  try {
    const response = await submitConsultRequest({
      name: form.name,
      phone: form.phone,
      email: form.email || undefined,
      projectType: form.projectType,
      serviceType: form.services.join(', '),
      location: form.location,
      budgetArea: form.budget,
      content: form.note,
    })

    if (!response.success) {
      statusMessage.value = response.message || t('consultation_form.error_message')
      return
    }

    submitted.value = true
    statusMessage.value = response.message || t('consultation_form.success_message')
    resetForm()
  } catch (error) {
    console.error('[Consultation form] Request failed:', error)
    statusMessage.value = t('consultation_form.error_message')
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.consultation-lead-form {
  padding: clamp(24px, 4.2vw, 54px);
  border: 1px solid rgba(214, 179, 106, 0.2);
  background: #10100f;
}

.consultation-form-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 30px;
  padding-bottom: 15px;
  border-bottom: 1px solid rgba(245, 242, 235, 0.12);
}

.consultation-form-heading span {
  color: var(--color-gold);
  font-size: 9px;
  letter-spacing: 1px;
}

.consultation-form-heading p {
  color: var(--color-muted);
  font-size: 8px;
  font-weight: 600;
  letter-spacing: 1.4px;
}

.consultation-field,
.consultation-service-fieldset {
  min-width: 0;
  margin-bottom: 21px;
}

.consultation-field label,
.consultation-service-fieldset legend {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin-bottom: 9px;
  color: var(--color-text);
  font-size: 11px;
  font-weight: 500;
}

.consultation-field label > span:first-child:not(.optional-label) {
  color: var(--color-gold);
}

.optional-label {
  color: var(--color-subtle);
  font-size: 7px;
  font-weight: 500;
  letter-spacing: 0.8px;
}

.consultation-field input,
.consultation-field select,
.consultation-field textarea {
  display: block;
  width: 100%;
  min-height: 48px;
  padding: 12px 14px;
  border: 1px solid rgba(245, 242, 235, 0.17);
  border-radius: 0;
  outline: none;
  background: #090909;
  color: var(--color-text);
  font-size: 13px;
  transition: border-color 200ms ease, background-color 200ms ease;
}

.consultation-field input::placeholder,
.consultation-field textarea::placeholder {
  color: var(--color-subtle);
}

.consultation-field select:invalid {
  color: var(--color-subtle);
}

.consultation-field textarea {
  min-height: 112px;
  resize: vertical;
}

.consultation-field input:focus-visible,
.consultation-field select:focus-visible,
.consultation-field textarea:focus-visible {
  border-color: var(--color-gold);
}

.consultation-field input[aria-invalid="true"] {
  border-color: #d98d7c;
}

.consultation-field-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.consultation-service-fieldset {
  padding: 0;
  border: 0;
}

.consultation-service-fieldset legend {
  flex-wrap: wrap;
  margin-bottom: 12px;
}

.consultation-service-options {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 9px 14px;
}

.consultation-service-options label {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  color: var(--color-muted);
  font-size: 11px;
  line-height: 1.6;
  cursor: pointer;
}

.consultation-service-options input {
  width: 15px;
  height: 15px;
  flex: 0 0 15px;
  margin-top: 1px;
  accent-color: var(--color-gold);
}

.consultation-service-options input:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

.field-error {
  margin-top: 7px;
  color: #e3a394;
  font-size: 11px;
  line-height: 1.5;
}

.form-status {
  margin: 5px 0 16px;
  padding: 13px 15px;
  border-left: 2px solid currentColor;
  background: rgba(245, 242, 235, 0.05);
  font-size: 12px;
  line-height: 1.7;
}

.form-status.is-success { color: #d8c79f; }
.form-status.is-error { color: #e3a394; }

.consultation-submit {
  display: flex;
  width: 100%;
  min-height: 52px;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  padding: 0 20px;
  border: 1px solid var(--color-gold);
  background: var(--color-gold);
  color: #100f0d;
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 1.2px;
  cursor: pointer;
  transition: background-color 220ms ease, border-color 220ms ease;
}

.consultation-submit:hover:not(:disabled) {
  border-color: var(--color-gold-hover);
  background: var(--color-gold-hover);
}

.consultation-submit:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 4px;
}

.consultation-submit:disabled {
  cursor: wait;
  opacity: 0.65;
}

.consultation-privacy-note {
  margin-top: 13px;
  color: var(--color-subtle);
  font-size: 10px;
  line-height: 1.7;
}

@media (max-width: 600px) {
  .consultation-lead-form {
    padding: 24px 18px;
  }

  .consultation-field-grid,
  .consultation-service-options {
    grid-template-columns: 1fr;
    gap: 0;
  }

  .consultation-service-options {
    gap: 10px;
  }

  .consultation-field input,
  .consultation-field select,
  .consultation-field textarea {
    font-size: 16px;
  }
}
</style>
