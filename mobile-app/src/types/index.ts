export interface User {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: 'user' | 'admin';
}

export interface District {
  id: number;
  district_name: string;
}

export interface Category {
  id: number;
  category_name: string;
  description?: string;
}

export interface Authority {
  id: number;
  district_id: number;
  authority_name: string;
  contact_info: string | null;
  district?: District;
}

export interface Attraction {
  id: number;
  district_id: number;
  attraction_name: string;
  location: string;
  latitude?: number | null;
  longitude?: number | null;
  description: string | null;
  image_url: string | null;
  complaints_count?: number;
  district?: District & { authorities?: Authority[] };
}

export interface MetaBootstrap {
  stats: {
    total_complaints: number;
    resolved_complaints: number;
    in_progress: number;
    attractions_count: number;
    districts_count: number;
  };
  districts: District[];
  categories: Category[];
  authorities: Authority[];
  featured_attractions?: Attraction[];
}

export interface ComplaintEvidence {
  id: number;
  url: string;
  file_type: string | null;
  stage?: 'before' | 'after';
  caption?: string | null;
  uploaded_by?: string | null;
  uploaded_at: string | null;
}

export interface StatusHistory {
  id: number;
  status: string;
  remarks: string | null;
  translated_remarks?: string | null;
  target_language?: string | null;
  updated_by: string | null;
  updater_role: string | null;
  created_at: string | null;
}

export interface AiTriagePreview {
  category_id: number;
  category_name: string;
  authority_id: number;
  authority_name: string;
  district_name: string;
  priority: 'Low' | 'Medium' | 'High' | 'Critical';
  confidence: number;
  reasoning: string;
  provider: string;
}

export interface Complaint {
  id: number;
  complaint_no: string;
  status: 'Pending' | 'Under Review' | 'In Progress' | 'Resolved';
  status_label: string;
  description: string;
  source_language?: string;
  source_language_label?: string;
  translated_description_ms?: string | null;
  location: string;
  latitude: number;
  longitude: number;
  user?: {
    id: number;
    name: string;
    email: string;
    phone: string | null;
  } | null;
  category?: { id: number; name: string };
  attraction?: { id: number; name: string; location: string; district?: string } | null;
  authority?: { id: number; name: string; contact_info?: string | null; district?: string } | null;
  ai_triage?: {
    priority: 'Low' | 'Medium' | 'High' | 'Critical' | null;
    confidence: number | null;
    reasoning: string | null;
    provider: string | null;
    triaged_at: string | null;
    suggested_category?: string | null;
    suggested_authority?: string | null;
  };
  evidence?: ComplaintEvidence[];
  parent_complaint?: {
    id: number;
    complaint_no: string;
    status: string;
    after_evidence?: ComplaintEvidence[];
  } | null;
  duplicates_count?: number;
  duplicates?: Array<{
    id: number;
    complaint_no: string;
    status: string;
    user_name?: string | null;
    created_at?: string | null;
  }>;
  sla?: {
    target_hours: number | null;
    deadline_at: string | null;
    is_overdue: boolean;
    overdue_hours: number;
    remaining_hours: number | null;
  };
  status_histories?: StatusHistory[];
  created_at: string;
  updated_at: string;
}

export interface ComplaintStats {
  total: number;
  pending: number;
  under_review: number;
  in_progress: number;
  resolved: number;
}

export interface NotificationItem {
  id: number;
  user_id: number;
  complaint_id: number | null;
  message: string;
  is_read: boolean;
  created_at: string;
  complaint?: {
    id: number;
    complaint_no: string;
    status: string;
  } | null;
}

export interface AdminDashboardData {
  kpis: {
    total: number;
    pending: number;
    under_review: number;
    in_progress: number;
    resolved: number;
    urgent: number;
    sla_overdue?: number;
    ai_triaged: number;
    resolution_rate: number;
    attractions: number;
    authorities: number;
    districts: number;
  };
  category_breakdown: Array<{
    id: number;
    name: string;
    count: number;
    percentage: number;
  }>;
  district_breakdown: Array<{
    id: number;
    name: string;
    count: number;
  }>;
  monthly_trends: Array<{
    month_key: string;
    label: string;
    received: number;
    resolved: number;
  }>;
  map_complaints?: Array<{
    id: number;
    complaint_no: string;
    status: string;
    ai_priority: string;
    is_sla_overdue: boolean;
    overdue_hours: number;
    category: string;
    attraction?: string | null;
    district: string;
    authority: string;
    location: string;
    latitude: number;
    longitude: number;
    is_duplicate: boolean;
    created_at?: string | null;
  }>;
  recent_complaints: Complaint[];
}

export interface AdminResourcesData {
  districts: District[];
  attractions: Attraction[];
  authorities: Array<Authority & { complaints_count?: number }>;
  categories: Array<Category & { complaints_count?: number }>;
}
