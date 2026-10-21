import data from './pricingEstimate.json'

export type BuildingType = 'townhouse' | 'villa' | 'garden-house' | 'renovation'
export type ConstructionPackage = 'structural' | 'standard' | 'premium'

export interface FoundationOption {
  value: string
  label: string
  ratio: number
}

export interface RoofOption {
  value: string
  label: string
  ratio: number
}

export interface YardOption {
  value: string
  label: string
  ratio: number
}

export interface ConstructionPackageOption {
  value: ConstructionPackage
  label: string
  description: string
  ratePerSqm: number
}

export const pricingEstimateNotice: string = data.pricingEstimateNotice
export const buildingTypes: Array<{ value: BuildingType; label: string }> = data.buildingTypes as any
export const constructionPackages: ConstructionPackageOption[] = data.constructionPackages as any
export const designServiceRate: number = data.designServiceRate
export const optionalServices: Array<{ id: string; label: string; ratePerSqm: number }> = data.optionalServices
export const floorCountOptions: number[] = data.floorCountOptions
export const foundationOptions: FoundationOption[] = data.foundationOptions
export const roofOptions: RoofOption[] = data.roofOptions
export const yardOptions: YardOption[] = data.yardOptions
