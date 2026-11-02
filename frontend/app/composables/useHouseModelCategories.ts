import { computed } from 'vue'
import { useI18n } from '~/composables/useI18n'

export function useHouseModelCategories() {
  const { t } = useI18n()

  return computed(() => [
    { id: 'all', label: t('house_models_page.category_all') },
    { id: 'biet-thu-hien-dai', label: t('house_models_page.category_modern_villa') },
    { id: 'biet-thu-tan-co-dien', label: t('house_models_page.category_neoclassical_villa') },
    { id: 'nha-pho', label: t('house_models_page.category_townhouse') },
    { id: 'can-ho', label: t('house_models_page.category_apartment') },
    { id: 'hotel-resort', label: t('house_models_page.category_hotel_resort') },
    { id: 'nha-hang-ca-phe', label: t('house_models_page.category_restaurant_cafe') },
    { id: 'van-phong', label: t('house_models_page.category_office') },
  ])
}
