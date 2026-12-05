<template>
  <nav class="floating-contacts" :aria-label="t('common.quick_contact')">
    <a
      v-if="hotline"
      class="floating-contact contact-phone"
      :href="'tel:' + hotline.replace(/\s+/g, '')"
      :aria-label="t('common.call_action', { name: brandName })"
      :title="t('common.call_action', { name: brandName })"
    >
      <svg viewBox="0 0 24 24" width="25" height="25" fill="currentColor" aria-hidden="true">
        <path d="M20.01 15.38c-1.23 0-2.42-.2-3.53-.56a.977.977 0 0 0-1.01.24l-1.57 1.97c-2.83-1.44-5.15-3.75-6.59-6.59l1.97-1.57c.28-.28.36-.67.25-1.02A11.36 11.36 0 0 1 8.56 4.3a1 1 0 0 0-1-1H4.07a1 1 0 0 0-1 1C3.07 13.9 10.1 20.93 19.93 20.93a1 1 0 0 0 1-1v-3.55a1 1 0 0 0-.92-1z"/>
      </svg>
    </a>
    <a
      v-if="socialZalo"
      class="floating-contact contact-zalo"
      :href="socialZalo"
      target="_blank"
      rel="noopener noreferrer"
      :aria-label="t('common.zalo_contact', { name: brandName })"
      :title="t('common.zalo_name')"
    >
      <span class="zalo-text">{{ t('common.zalo_name') }}</span>
    </a>
  </nav>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'

const { t } = useI18n()
const { hotline, socialZalo, socialFacebook, settings } = useSiteSettings()
const brandName = computed(() => settings.value?.site_title || t('footer.brand_name'))

const messengerUrl = computed(() => {
  const fb = socialFacebook.value || ''
  const clean = fb.replace(/^https?:\/\/(www\.)?facebook\.com\//i, '').replace(/\/$/, '')
  return clean ? `https://m.me/${clean}` : 'https://m.me/'
})
</script>

<style scoped>
.floating-contacts {
  position: fixed;
  right: clamp(16px, 2.5vw, 28px);
  bottom: clamp(24px, 4vw, 42px);
  z-index: 50;
  display: flex;
  flex-direction: column;
  gap: 14px;
  transition: bottom 220ms ease-out;
}

.floating-contact {
  position: relative;
  display: flex;
  width: 50px;
  height: 50px;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(255, 255, 255, 0.28);
  border-radius: 50%;
  background: rgba(18, 18, 18, 0.72);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  color: #fff;
  text-decoration: none;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
  transition:
    border-color 220ms ease,
    background-color 220ms ease,
    transform 220ms ease,
    box-shadow 220ms ease;
  overflow: visible;
}

.floating-contact::before {
  content: "";
  position: absolute;
  inset: -6px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.09);
  border: 1px solid rgba(255, 255, 255, 0.15);
  opacity: 0.7;
  animation: floatingContactPulse 2.6s ease-in-out infinite;
  z-index: -1;
}

.floating-contact:hover {
  border-color: rgba(255, 255, 255, 0.7);
  background: rgba(30, 30, 30, 0.95);
  transform: scale(1.08);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.5);
}

@keyframes floatingContactPulse {
  0%,
  100% {
    opacity: 0.3;
    transform: scale(0.96);
    box-shadow: 0 0 0 rgba(255, 255, 255, 0);
  }
  50% {
    opacity: 0.8;
    transform: scale(1.08);
    box-shadow: 0 0 12px rgba(255, 255, 255, 0.18);
  }
}

@keyframes floatingContactShake {
  0%,
  100% {
    transform: rotate(0deg) scale(1);
  }
  15% {
    transform: rotate(-8deg) scale(1.06);
  }
  30% {
    transform: rotate(8deg) scale(1.06);
  }
  45% {
    transform: rotate(-6deg) scale(1.08);
  }
  60% {
    transform: rotate(6deg) scale(1.08);
  }
  75% {
    transform: rotate(-4deg) scale(1.04);
  }
}

.floating-contact:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

.floating-contact svg {
  display: block;
  animation: floatingContactShake 1.8s ease-in-out infinite;
  transform-origin: center center;
}

.zalo-text {
  animation: floatingContactShake 1.8s ease-in-out infinite;
  transform-origin: center center;
}

.contact-phone svg {
  transform: rotate(-10deg);
}

.floating-contact i {
  font-size: 20px;
  line-height: 1;
}

.contact-phone i {
  font-size: 19px;
  transform: rotate(-10deg);
}

.zalo-text {
  font-family: var(--font-sans, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif);
  font-size: 14px;
  font-weight: 700;
  letter-spacing: -0.3px;
  color: #fff;
}

.contact-facebook i {
  font-size: 21px;
}

.contact-messenger i {
  font-size: 20px;
}

@media (max-width: 767px) {
  .floating-contacts {
    right: 9px;
    gap: 10px;
  }

  .floating-contact {
    width: 48px;
    height: 48px;
  }

  .floating-contact i {
    font-size: 18px;
  }

  .floating-contact svg {
    width: 20px;
    height: 20px;
  }

  .zalo-text {
    font-size: 12px;
  }
}

@media (max-width: 768px) {
  .floating-contacts {
    bottom: calc(
      12px
      + max(env(safe-area-inset-bottom, 0px), var(--estimate-bar-offset, 0px))
      + var(--quotation-sticky-bar-offset, 0px)
    );
  }
}

@media (prefers-reduced-motion: reduce) {
  .floating-contacts,
  .floating-contact {
    transition: none;
    animation: none;
  }

  .floating-contact::before,
  .floating-contact svg,
  .zalo-text {
    animation: none;
  }
}
</style>
