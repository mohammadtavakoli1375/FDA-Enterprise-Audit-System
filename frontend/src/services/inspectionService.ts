import api from './apiClient'

export interface InspectionFormData {
  basic_info: {
    inspection_date: string
    inspector_name: string
    pharmacy_name: string
    pharmacy_license: string
    pharmacy_address: string
  }
  facility_conditions: {
    cleanliness: 'excellent' | 'good' | 'fair' | 'poor'
    temperature_control: boolean
    lighting: 'adequate' | 'inadequate'
    ventilation: 'adequate' | 'inadequate'
    security_measures: boolean
  }
  staff_compliance: {
    qualified_pharmacist: boolean
    staff_training: 'excellent' | 'good' | 'needs_improvement'
    uniform_compliance: boolean
    hygiene_practices: 'excellent' | 'good' | 'fair' | 'poor'
  }
  inventory_management: {
    proper_storage: boolean
    expiry_date_monitoring: boolean
    inventory_records: 'complete' | 'incomplete' | 'missing'
    controlled_substances: boolean
  }
  documentation: {
    prescription_records: boolean
    dispensing_logs: boolean
    regulatory_compliance: 'compliant' | 'minor_issues' | 'major_issues'
  }
  overall_assessment: {
    overall_score: number
    compliance_status: 'compliant' | 'conditional' | 'non_compliant'
    recommendations?: string
    follow_up_required: boolean
    follow_up_date?: string
  }
}

export interface Inspection {
  id: string
  pharmacy_id: string
  pharmacy_name: string
  inspector_name: string
  inspection_date: string
  status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled'
  result?: 'passed' | 'failed' | 'conditional'
  score?: number
  notes?: string
  form_data?: InspectionFormData
  created_at: string
  updated_at: string
}

class InspectionService {
  async getInspections(): Promise<Inspection[]> {
    try {
      const response = await api.get('/inspections')
      return response.data.data || []
    } catch (error) {
      console.error('Error fetching inspections:', error)
      throw error
    }
  }

  async getInspection(id: string): Promise<Inspection> {
    try {
      const response = await api.get(`/inspections/${id}`)
      return response.data.data
    } catch (error) {
      console.error('Error fetching inspection:', error)
      throw error
    }
  }

  async createInspection(inspectionData: Partial<Inspection>): Promise<Inspection> {
    try {
      const response = await api.post('/inspections', inspectionData)
      return response.data.data
    } catch (error) {
      console.error('Error creating inspection:', error)
      throw error
    }
  }

  async updateInspection(id: string, inspectionData: Partial<Inspection>): Promise<Inspection> {
    try {
      const response = await api.put(`/inspections/${id}`, inspectionData)
      return response.data.data
    } catch (error) {
      console.error('Error updating inspection:', error)
      throw error
    }
  }

  async deleteInspection(id: string): Promise<void> {
    try {
      await api.delete(`/inspections/${id}`)
    } catch (error) {
      console.error('Error deleting inspection:', error)
      throw error
    }
  }

  async submitInspectionForm(id: string, formData: InspectionFormData): Promise<Inspection> {
    try {
      const response = await api.post(`/inspections/${id}/form`, formData)
      return response.data.data
    } catch (error) {
      console.error('Error submitting inspection form:', error)
      throw error
    }
  }

  async getInspectionsByPharmacy(pharmacyId: string): Promise<Inspection[]> {
    try {
      const response = await api.get(`/inspections/pharmacy/${pharmacyId}`)
      return response.data.data || []
    } catch (error) {
      console.error('Error fetching pharmacy inspections:', error)
      throw error
    }
  }

  async getInspectionsByInspector(inspectorName: string): Promise<Inspection[]> {
    try {
      const response = await api.get(`/inspections/inspector/${encodeURIComponent(inspectorName)}`)
      return response.data.data || []
    } catch (error) {
      console.error('Error fetching inspector inspections:', error)
      throw error
    }
  }

  calculateScore(formData: InspectionFormData): number {
    let totalScore = 0
    let maxScore = 0

    // Facility conditions (25 points)
    const facilityScore = this.calculateFacilityScore(formData.facility_conditions)
    totalScore += facilityScore
    maxScore += 25

    // Staff compliance (25 points)
    const staffScore = this.calculateStaffScore(formData.staff_compliance)
    totalScore += staffScore
    maxScore += 25

    // Inventory management (25 points)
    const inventoryScore = this.calculateInventoryScore(formData.inventory_management)
    totalScore += inventoryScore
    maxScore += 25

    // Documentation (25 points)
    const documentationScore = this.calculateDocumentationScore(formData.documentation)
    totalScore += documentationScore
    maxScore += 25

    return Math.round((totalScore / maxScore) * 100)
  }

  private calculateFacilityScore(facility: InspectionFormData['facility_conditions']): number {
    let score = 0

    // Cleanliness (0-7 points)
    switch (facility.cleanliness) {
      case 'excellent': score += 7; break
      case 'good': score += 5; break
      case 'fair': score += 3; break
      case 'poor': score += 0; break
    }

    // Temperature control (0-5 points)
    if (facility.temperature_control) score += 5

    // Lighting (0-4 points)
    if (facility.lighting === 'adequate') score += 4

    // Ventilation (0-4 points)
    if (facility.ventilation === 'adequate') score += 4

    // Security measures (0-5 points)
    if (facility.security_measures) score += 5

    return score
  }

  private calculateStaffScore(staff: InspectionFormData['staff_compliance']): number {
    let score = 0

    // Qualified pharmacist (0-8 points)
    if (staff.qualified_pharmacist) score += 8

    // Staff training (0-6 points)
    switch (staff.staff_training) {
      case 'excellent': score += 6; break
      case 'good': score += 4; break
      case 'needs_improvement': score += 2; break
    }

    // Uniform compliance (0-5 points)
    if (staff.uniform_compliance) score += 5

    // Hygiene practices (0-6 points)
    switch (staff.hygiene_practices) {
      case 'excellent': score += 6; break
      case 'good': score += 4; break
      case 'fair': score += 2; break
      case 'poor': score += 0; break
    }

    return score
  }

  private calculateInventoryScore(inventory: InspectionFormData['inventory_management']): number {
    let score = 0

    // Proper storage (0-7 points)
    if (inventory.proper_storage) score += 7

    // Expiry date monitoring (0-6 points)
    if (inventory.expiry_date_monitoring) score += 6

    // Inventory records (0-6 points)
    switch (inventory.inventory_records) {
      case 'complete': score += 6; break
      case 'incomplete': score += 3; break
      case 'missing': score += 0; break
    }

    // Controlled substances (0-6 points)
    if (inventory.controlled_substances) score += 6

    return score
  }

  private calculateDocumentationScore(documentation: InspectionFormData['documentation']): number {
    let score = 0

    // Prescription records (0-8 points)
    if (documentation.prescription_records) score += 8

    // Dispensing logs (0-8 points)
    if (documentation.dispensing_logs) score += 8

    // Regulatory compliance (0-9 points)
    switch (documentation.regulatory_compliance) {
      case 'compliant': score += 9; break
      case 'minor_issues': score += 5; break
      case 'major_issues': score += 2; break
    }

    return score
  }

  determineComplianceStatus(score: number): 'compliant' | 'conditional' | 'non_compliant' {
    if (score >= 80) return 'compliant'
    if (score >= 60) return 'conditional'
    return 'non_compliant'
  }
}

export const inspectionService = new InspectionService()
export default inspectionService