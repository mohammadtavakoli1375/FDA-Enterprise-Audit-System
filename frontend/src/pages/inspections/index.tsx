import React from 'react'
import InspectionsPage from './InspectionsPage'

// Re-export the main InspectionsPage component
export { default as InspectionsPage } from './InspectionsPage'
export { default as InspectionForm } from './InspectionForm'
export { default as InspectionDetailPage } from './InspectionDetailPage'

// Default export
const InspectionsIndex: React.FC = () => {
  return <InspectionsPage />
}

export default InspectionsIndex