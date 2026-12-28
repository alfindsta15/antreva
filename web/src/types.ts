export type Role = 'customer' | 'staff' | 'branch_admin' | 'business_admin' | 'super_admin';

export interface User {
  id: number;
  name: string;
  email: string;
  role: Role | null;
  business_id: number | null;
}

export interface Branch {
  id: number;
  business_id: number;
  name: string;
  address: string | null;
  phone: string | null;
  status: string;
  timezone: string;
  operating_hours: Record<string, [number, number]> | null;
}

export interface Service {
  id: number;
  name: string;
  prefix: string;
  duration_minutes: number;
  description: string | null;
  is_active: boolean;
}

export interface StaffMember {
  id: number;
  name: string;
  email: string;
  branch_id: number | null;
  active: boolean;
}

export interface Ticket {
  id: number;
  display_number: string;
  status: 'waiting' | 'called' | 'serving' | 'completed' | 'skipped' | 'cancelled';
  arrived: boolean;
  created_at: string;
  recall_count: number;
}

export interface Overview {
  total_customers: number;
  active_queues: number;
  completed_services: number;
  average_wait_minutes: number;
  no_show: number;
  today_by_service: { service_id: number; name: string; total: number }[];
  branch_performance: { branch_id: number; completed: number }[];
}

export interface ReportRow {
  label: string;
  total: number;
  done: number;
  cancel: number;
  no_show: number;
  avg_wait_minutes: number;
  avg_service_minutes: number;
}

export interface Report {
  range: string;
  by_service: ReportRow[];
  by_branch: ReportRow[];
}

export interface AuditEntry {
  id: number;
  actor_id: number | null;
  action: string;
  entity_type: string | null;
  entity_id: number | null;
  created_at: string;
}

export interface BusinessRow {
  id: number;
  name: string;
  slug: string;
  category: string;
  status: string;
  branches: number;
  plan: string | null;
  subscription_status: string | null;
  subscription_ends_at: string | null;
}
