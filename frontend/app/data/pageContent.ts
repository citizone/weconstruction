import data from './pageContent.json'

export interface CompanyValue {
  number: string
  title: string
  description: string
}

export interface ServiceHighlight {
  title: string
  description: string
  image: string
  alt: string
  category: string
}

export interface ProcessDetail {
  title: string
  description: string
}

export const companyValues: CompanyValue[] = data.companyValues
export const serviceHighlights: ServiceHighlight[] = data.serviceHighlights
export const processDetails: ProcessDetail[] = data.processDetails
