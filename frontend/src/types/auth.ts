// User roles
export type UserRole = 'admin' | 'inspector' | 'pharmacy_operator' | 'citizen'

// User status
export type UserStatus = 'active' | 'inactive' | 'suspended'

// User interface
export interface User {
  id: string
  first_name: string
  last_name: string
  username: string
  email: string
  role: UserRole
  status: UserStatus
  phone?: string
  national_id?: string
  avatar?: string
  permissions?: string[]
  last_login?: string
  created_at: string
  updated_at: string
}

// Login credentials
export interface LoginCredentials {
  login: string // پذیرش email یا username
  password: string
  remember_me?: boolean
}

// Register data
export interface RegisterData {
  first_name: string
  last_name: string
  username: string
  email: string
  password: string
  password_confirmation: string
  role: UserRole
  phone?: string
  national_id?: string
  terms_accepted: boolean
}

// Auth response
export interface AuthResponse {
  success: boolean
  message?: string
  data?: {
    user: User
    token: string
    expires_in: number
  }
  errors?: Record<string, string[]>
}

// Token payload
export interface TokenPayload {
  user_id: string
  username: string
  email: string
  role: UserRole
  iat: number
  exp: number
}

// Password reset
export interface PasswordResetRequest {
  email: string
}

export interface PasswordReset {
  token: string
  password: string
  password_confirmation: string
}

// Profile update
export interface ProfileUpdateData {
  first_name?: string
  last_name?: string
  email?: string
  phone?: string
  avatar?: File | string
}

// Password change
export interface PasswordChangeData {
  current_password: string
  new_password: string
  new_password_confirmation: string
}

// Permission types
export type Permission = 
  | 'users.view'
  | 'users.create'
  | 'users.edit'
  | 'users.delete'
  | 'pharmacies.view'
  | 'pharmacies.create'
  | 'pharmacies.edit'
  | 'pharmacies.delete'
  | 'inspections.view'
  | 'inspections.create'
  | 'inspections.edit'
  | 'inspections.delete'
  | 'inspections.conduct'
  | 'complaints.view'
  | 'complaints.create'
  | 'complaints.edit'
  | 'complaints.delete'
  | 'complaints.assign'
  | 'reports.view'
  | 'reports.export'
  | 'settings.view'
  | 'settings.edit'

// Role permissions mapping
export const ROLE_PERMISSIONS: Record<UserRole, Permission[]> = {
  admin: [
    'users.view', 'users.create', 'users.edit', 'users.delete',
    'pharmacies.view', 'pharmacies.create', 'pharmacies.edit', 'pharmacies.delete',
    'inspections.view', 'inspections.create', 'inspections.edit', 'inspections.delete', 'inspections.conduct',
    'complaints.view', 'complaints.create', 'complaints.edit', 'complaints.delete', 'complaints.assign',
    'reports.view', 'reports.export',
    'settings.view', 'settings.edit'
  ],
  inspector: [
    'pharmacies.view',
    'inspections.view', 'inspections.create', 'inspections.edit', 'inspections.conduct',
    'complaints.view', 'complaints.create', 'complaints.edit',
    'reports.view'
  ],
  pharmacy_operator: [
    'pharmacies.view',
    'inspections.view',
    'complaints.view', 'complaints.create'
  ],
  citizen: [
    'complaints.create'
  ]
}

// Role display names
export const ROLE_NAMES: Record<UserRole, string> = {
  admin: 'مدیر کل',
  inspector: 'بازرس',
  pharmacy_operator: 'اپراتور داروخانه',
  citizen: 'شهروند'
}

// Status display names
export const STATUS_NAMES: Record<UserStatus, string> = {
  active: 'فعال',
  inactive: 'غیرفعال',
  suspended: 'معلق'
}

// Auth error types
export interface AuthError {
  code: string
  message: string
  field?: string
}

// Common auth error codes
export const AUTH_ERROR_CODES = {
  INVALID_CREDENTIALS: 'INVALID_CREDENTIALS',
  USER_NOT_FOUND: 'USER_NOT_FOUND',
  USER_INACTIVE: 'USER_INACTIVE',
  USER_SUSPENDED: 'USER_SUSPENDED',
  TOKEN_EXPIRED: 'TOKEN_EXPIRED',
  TOKEN_INVALID: 'TOKEN_INVALID',
  PERMISSION_DENIED: 'PERMISSION_DENIED',
  RATE_LIMIT_EXCEEDED: 'RATE_LIMIT_EXCEEDED',
  EMAIL_ALREADY_EXISTS: 'EMAIL_ALREADY_EXISTS',
  USERNAME_ALREADY_EXISTS: 'USERNAME_ALREADY_EXISTS',
  WEAK_PASSWORD: 'WEAK_PASSWORD',
  INVALID_EMAIL: 'INVALID_EMAIL',
  INVALID_PHONE: 'INVALID_PHONE',
  INVALID_NATIONAL_ID: 'INVALID_NATIONAL_ID'
} as const

export type AuthErrorCode = typeof AUTH_ERROR_CODES[keyof typeof AUTH_ERROR_CODES]