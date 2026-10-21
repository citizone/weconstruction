import data from './homeContent.json'

export interface HomeImageItem {
  title: string
  category: string
  image: string
  alt: string
  detail: string
}

export interface MetricItem {
  value: string
  label: string
}

export interface BenefitItem {
  title: string
  body: string
}

export const metrics: MetricItem[] = data.metrics
export const values: string[] = data.values
export const services: HomeImageItem[] = data.services
export const projects: HomeImageItem[] = data.projects
export const benefits: BenefitItem[] = data.benefits
export const collections: HomeImageItem[] = data.collections
export const articles: HomeImageItem[] = data.articles
