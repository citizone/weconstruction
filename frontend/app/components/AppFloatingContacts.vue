<template>
  <nav class="floating-contacts" :aria-label="t('common.quick_contact')">
    <a
      v-if="hotline"
      class="floating-contact contact-phone"
      :href="'tel:' + hotline.replace(/\s+/g, '')"
      :aria-label="t('common.call_action', { name: brandName })"
      :title="t('common.call_action', { name: brandName })"
    >
      <i class="fa-solid fa-phone-volume" aria-hidden="true"></i>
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
    <a
      v-if="socialFacebook"
      class="floating-contact contact-facebook"
      :href="socialFacebook"
      target="_blank"
      rel="noopener noreferrer"
      :aria-label="t('common.facebook_contact', { name: brandName })"
      :title="t('common.facebook_name')"
    >
      <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
    </a>
    <a
      class="floating-contact contact-messenger"
      :href="messengerUrl"
      target="_blank"
      rel="noopener noreferrer"
      :aria-label="t('common.messenger_contact', { name: brandName })"
      :title="t('common.messenger_name')"
    >
      <i class="fa-brands fa-facebook-messenger" aria-hidden="true"></i>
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
}

.floating-contact {
  position: relative;
  display: flex;
  width: 48px;
  height: 48px;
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
}

.floating-contact:hover {
  border-color: rgba(255, 255, 255, 0.7);
  background: rgba(30, 30, 30, 0.95);
  transform: scale(1.08);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.5);
}

.floating-contact:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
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
  font-size: 12px;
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
    bottom: calc(12px + env(safe-area-inset-bottom, 0px));
    gap: 10px;
  }

  .floating-contact {
    width: 48px;
    height: 48px;
  }

  .floating-contact i {
    font-size: 15px;
  }

  .zalo-text {
    font-size: 9px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .floating-contact {
    transition: none;
  }
}
</style>
