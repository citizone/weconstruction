<template>
  <nav class="floating-contacts" :aria-label="t('common.quick_contact')">
    <a
      v-if="hotline"
      class="floating-contact"
      :href="'tel:' + hotline.replace(/\s+/g, '')"
      :aria-label="t('common.call_action', { name: brandName })"
      :title="t('common.call_action', { name: brandName })"
    >
      <i class="fa-solid fa-phone-volume" aria-hidden="true"></i>
    </a>
    <a
      v-if="socialZalo"
      class="floating-contact"
      :href="socialZalo"
      target="_blank"
      rel="noopener noreferrer"
      :aria-label="t('common.zalo_contact', { name: brandName })"
      title="Zalo"
    >
      <img
        class="zalo-icon"
        src="/images/icons/icon-zalo-chat-white.webp"
        alt="Zalo"
        aria-hidden="true"
        width="30"
        height="30"
      >
    </a>
    <a
      v-if="socialFacebook"
      class="floating-contact"
      :href="socialFacebook"
      target="_blank"
      rel="noopener noreferrer"
      :aria-label="t('common.facebook_contact', { name: brandName })"
      title="Facebook"
    >
      <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
    </a>
  </nav>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '~/composables/useI18n'
import { useSiteSettings } from '~/composables/useSiteSettings'

const { t } = useI18n()
const { hotline, socialZalo, socialFacebook, settings } = useSiteSettings()
const brandName = computed(() => settings.siteName || 'WECONS')
</script>

<style scoped>
.floating-contacts {
  position: fixed;
  right: clamp(16px, 3vw, 36px);
  bottom: calc(clamp(16px, 3vw, 36px) + 0px + 0px);
  z-index: 40;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.floating-contact {
  display: grid;
  width: 56px;
  height: 56px;
  place-items: center;
  border: 1px solid rgba(245, 242, 235, 0.65);
  border-radius: 50%;
  color: #fff;
  text-decoration: none;
  transition:
    border-color 180ms ease,
    background-color 180ms ease,
    transform 180ms ease;
}

.floating-contact:hover {
  border-color: var(--color-gold);
  background: rgba(214, 179, 106, 0.14);
  transform: translateY(-2px);
}

.floating-contact:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

.floating-contact i {
  font-size: 25px;
}

.zalo-icon {
  width: 30px;
  height: 30px;
  object-fit: contain;
}

@media (max-width: 600px) {
  .floating-contacts {
    gap: 8px;
  }

  .floating-contact {
    width: 48px;
    height: 48px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .floating-contact {
    transition: none;
  }
}
</style>
