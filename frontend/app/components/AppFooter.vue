<template>
  <footer class="site-footer">
    <div class="footer-main">
      <div class="footer-brand">
        <NuxtLink
          to="/"
          class="footer-brand-link"
          :aria-label="t('common.home_brand_aria', { name: footerCompanyName || 'WECONS' })"
        >
          <img
            :src="logoDark || logo"
            :alt="footerCompanyName || 'WECONS'"
            width="187"
            height="46"
            loading="lazy"
          />
        </NuxtLink>
        <!-- <p class="company-name">{{ footerCompanyName }}</p> -->
        <ul class="contact-list">
          <li>
            <i class="fa-solid fa-house contact-icon" aria-hidden="true"></i>
            <span>{{ t("footer.address_label") }} {{ address }}</span>
          </li>
          <li>
            <i class="fa-solid fa-phone contact-icon" aria-hidden="true"></i>
            <span>
              {{ t("footer.hotline_label") }}
              <a :href="'tel:' + hotline.replace(/\s+/g, '')">{{ hotline }}</a>
            </span>
          </li>
          <li>
            <i class="fa-solid fa-envelope contact-icon" aria-hidden="true"></i>
            <span>
              {{ t("footer.email_label") }}
              <a :href="'mailto:' + contactEmail">{{ contactEmail }}</a>
            </span>
          </li>
          <li>
            <i class="fa-regular fa-clock contact-icon" aria-hidden="true"></i>
            <span>
              {{ t("footer.working_hours_label") }} {{ workingHours }}
            </span>
          </li>
        </ul>
      </div>

      <nav class="footer-column" :aria-label="t('footer.explore_title')">
        <h2>{{ t("footer.explore_title") }}</h2>
        <template v-if="footerExploreLinks && footerExploreLinks.length > 0">
          <NuxtLink
            v-for="(link, idx) in footerExploreLinks"
            :key="idx"
            :to="link.url"
          >
            {{ link.label }}
          </NuxtLink>
        </template>
        <template v-else>
          <NuxtLink to="/gioi-thieu">{{ t("nav.about") }}</NuxtLink>
          <NuxtLink to="/dich-vu">{{ t("nav.services") }}</NuxtLink>
          <NuxtLink to="/du-an">{{ t("nav.projects") }}</NuxtLink>
          <NuxtLink to="/danh-muc-san-pham">{{ t("nav.products") }}</NuxtLink>
          <NuxtLink to="/tin-tuc">{{ t("nav.news") }}</NuxtLink>
          <NuxtLink to="/lien-he">{{ t("nav.contact") }}</NuxtLink>
        </template>
      </nav>

      <nav class="footer-column" :aria-label="t('footer.services_title')">
        <h2>{{ t("footer.services_title") }}</h2>
        <template v-if="footerServicesLinks && footerServicesLinks.length > 0">
          <NuxtLink
            v-for="(link, idx) in footerServicesLinks"
            :key="idx"
            :to="link.url"
          >
            {{ link.label }}
          </NuxtLink>
        </template>
        <template v-else>
          <NuxtLink to="/bao-gia">{{ t("nav.pricing") }}</NuxtLink>
          <NuxtLink to="/process">{{ t("nav.process") }}</NuxtLink>
          <NuxtLink to="/lien-he#consultation-form">{{ t("nav.consult") }}</NuxtLink>
        </template>
      </nav>

      <div class="footer-map-social">
        <h2>{{ t("footer.map_title") }}</h2>
        <iframe
          class="footer-map"
          :src="mapIframe"
          :title="t('footer.map_title')"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
        <h2 class="social-heading">{{ t("footer.social_title") }}</h2>
        <div class="social-links">
          <a
            :href="socialFacebook"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Facebook"
          >
            <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
          </a>
          <a
            :href="socialZalo"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Zalo"
          >
            <i class="fa-solid fa-comment-dots" aria-hidden="true"></i>
          </a>
          <a
            v-if="socialTiktok"
            :href="socialTiktok"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="TikTok"
          >
            <i class="fa-brands fa-tiktok" aria-hidden="true"></i>
          </a>
          <a :href="'mailto:' + contactEmail" aria-label="Email">
            <i class="fa-regular fa-envelope" aria-hidden="true"></i>
          </a>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <span>{{ footerCopyright }}</span>
      <a :href="siteUrl">{{ siteHost }}</a>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { useI18n } from "~/composables/useI18n";
import { useNavigation } from "~/composables/useNavigation";
import { useSiteSettings } from "~/composables/useSiteSettings";

const { t } = useI18n();
const { siteUrl } = useNavigation();
const siteHost = computed(() => {
  try {
    return new URL(siteUrl).hostname.replace(/^www\./, "");
  } catch {
    return "wecons.vn";
  }
});

const {
  hotline,
  contactEmail,
  address,
  workingHours,
  mapIframe,
  socialZalo,
  socialFacebook,
  socialTiktok,
  logo,
  logoDark,
  footerCompanyName,
  footerCopyright,
  footerExploreLinks,
  footerServicesLinks,
} = useSiteSettings();
</script>


<style scoped>
.site-footer {
  padding: 46px max(24px, calc((100vw - 1515px) / 2)) 18px;
  border-top: 1px solid rgba(214, 179, 106, 0.55);
  background: #111;
  color: #b9b6ae;
  position: relative;
}

.footer-main {
  display: grid;
  grid-template-columns: minmax(250px, 1.65fr) minmax(110px, 0.85fr) minmax(
      105px,
      0.72fr
    ) minmax(125px, 0.85fr) minmax(170px, 1.3fr);
  gap: clamp(24px, 4vw, 60px);
  max-width: 1515px;
  margin: 0 auto;
  padding-bottom: 34px;
}

.footer-brand {
  grid-column: 1;
}
.footer-column:nth-of-type(1) {
  grid-column: 3;
}
.footer-column:nth-of-type(2) {
  grid-column: 4;
}
.footer-map-social {
  grid-column: 5;
}

.footer-brand-link {
  display: inline-flex;
}
.footer-brand-link img {
  display: block;
  width: min(350px, 100%);
  height: 100px;
  object-fit: contain;
  object-position: left;
}
.company-name {
  margin: 18px 0 14px;
  color: #e8d6ae;
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.45px;
  line-height: 1.65;
}
.contact-list {
  display: grid;
  gap: 8px;
  list-style: none;
}
.contact-list li {
  display: grid;
  grid-template-columns: 14px minmax(0, 1fr);
  gap: 15px;
  color: var(--color-text);
  font-size: 18px;
  line-height: 1.65;
}
.contact-icon {
  width: 14px;
  margin-top: 2px;
  color: var(--color-gold);
  font-size: 12px;
  text-align: center;
}
.contact-list a {
  color: inherit;
  text-decoration: none;
}
.contact-list a:hover {
  color: var(--color-gold);
}

.footer-column h2 {
  margin: 2px 0 4px;
  color: var(--color-gold);
  font-size: 24px;
  font-weight: 500;
  letter-spacing: 0.25px;
}

.footer-column {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 15px;
}
.footer-map-social h2 {
  margin: 2px 0 4px;
  color: var(--color-gold);
  font-size: 24px;
  font-weight: 500;
  letter-spacing: 0.25px;
}
.footer-column a {
  color: var(--color-text);
  font-size: 18px;
  line-height: 1.5;
  text-decoration: none;
}
.footer-column a:hover,
.footer-column a:focus-visible {
  color: var(--color-gold);
}

.footer-map-social {
  justify-self: end;
  width: 100%;
  gap: 15px;
  max-width: 324px;
  max-height: 313px;
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  align-items: flex-start;
}
.footer-map {
  display: block;
  width: 100%;
  max-height: 150px;
  aspect-ratio: 1.55;
  border: 0;
  background: #252525;
}
.footer-map {
  display: flex;
  gap: 15px;
  flex-direction: column;
  justify-content: flex-start;
}
.social-heading {
  margin-top: 17px !important;
}
.social-links {
  display: flex;
  gap: 8px;
}
.social-links a {
  display: grid;
  width: 44px;
  height: 44px;
  place-items: center;
  border: 1px solid rgba(245, 242, 235, 0.45);
  border-radius: 50%;
  color: #eee;
  font-size: 24px;
  font-weight: 600;
  text-decoration: none;
  transition:
    border-color 180ms ease,
    color 180ms ease;
}
.social-links svg {
  font-size: 12px;
}
.social-links a:hover,
.social-links a:focus-visible {
  border-color: var(--color-gold);
  color: var(--color-gold);
}

.footer-bottom {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  max-width: 1515px;
  margin: 0 auto;
  padding-top: 14px;
  border-top: 1px solid rgba(245, 242, 235, 0.12);
  color: #85827c;
  font-size: 9px;
}
.footer-bottom a {
  color: inherit;
  text-decoration: none;
}
.footer-bottom a:hover {
  color: var(--color-gold);
}

@media (max-width: 850px) {
  .footer-main {
    grid-template-columns: minmax(240px, 1.5fr) 1fr 1fr;
  }
  .footer-brand,
  .footer-column:nth-of-type(1),
  .footer-column:nth-of-type(2) {
    grid-column: auto;
  }
  .footer-map-social {
    grid-column: 2 / 4;
    justify-self: start;
    max-width: 300px;
  }
}

@media (max-width: 767px) {
  .site-footer {
    padding: 34px 18px 16px;
  }
  .footer-main {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px 16px;
  }
  .footer-brand {
    grid-column: 1 / -1;
  }
  .footer-map-social {
    grid-column: auto;
    max-width: 100%;
    max-height: none;
    gap: 10px;
  }
  .footer-brand-link img {
    width: min(190px, 100%);
    height: auto;
  }
  .contact-list {
    gap: 7px;
  }
  .contact-list li {
    grid-template-columns: 12px minmax(0, 1fr);
    gap: 9px;
    font-size: 11px;
    line-height: 1.55;
    overflow-wrap: anywhere;
  }
  .footer-column {
    gap: 8px;
  }
  .footer-column h2,
  .footer-map-social h2 {
    font-size: 13px;
  }
  .footer-column a {
    font-size: 12px;
    line-height: 1.45;
  }
  .footer-map {
    max-height: 120px;
    aspect-ratio: 1.4;
  }
  .social-heading {
    margin-top: 8px !important;
  }
  .social-links {
    flex-wrap: wrap;
  }
  .social-links a {
    width: 34px;
    height: 34px;
    font-size: 18px;
  }
  .footer-bottom {
    flex-direction: column;
    gap: 8px;
    font-size: 9px;
  }
}
</style>
