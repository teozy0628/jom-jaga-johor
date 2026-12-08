export const COLORS = {
  johorBlue: '#002B7F',
  johorDark: '#001A4E',
  johorRed: '#DA291C',
  johorGold: '#F59E0B',
  indigo: '#4F46E5',
  indigoLight: '#EEF2FF',
  bg: '#F1F5F9',
  card: '#FFFFFF',
  text: '#0F172A',
  textSecondary: '#475569',
  textMuted: '#94A3B8',
  border: '#E2E8F0',
  success: '#10B981',
  successLight: '#ECFDF5',
  warning: '#F59E0B',
  warningLight: '#FFFBEB',
  danger: '#EF4444',
  dangerLight: '#FEF2F2',
};

export function getStatusStyle(status: string) {
  switch (status) {
    case 'Pending':
      return { bg: '#FEF3C7', text: '#92400E', border: '#FDE68A', dot: '#F59E0B' };
    case 'Under Review':
      return { bg: '#E0F2FE', text: '#075985', border: '#BAE6FD', dot: '#0EA5E9' };
    case 'In Progress':
      return { bg: '#E0E7FF', text: '#3730A3', border: '#C7D2FE', dot: '#6366F1' };
    case 'Resolved':
      return { bg: '#D1FAE5', text: '#065F46', border: '#A7F3D0', dot: '#10B981' };
    default:
      return { bg: '#F1F5F9', text: '#334155', border: '#E2E8F0', dot: '#64748B' };
  }
}

export function getPriorityStyle(priority?: string | null) {
  switch (priority) {
    case 'Critical':
      return { bg: '#FFE4E6', text: '#9F1239', border: '#FDA4AF' };
    case 'High':
      return { bg: '#FFEDD5', text: '#9A3412', border: '#FED7AA' };
    case 'Medium':
      return { bg: '#FEF3C7', text: '#92400E', border: '#FDE68A' };
    case 'Low':
      return { bg: '#F1F5F9', text: '#475569', border: '#CBD5E1' };
    default:
      return { bg: '#F1F5F9', text: '#64748B', border: '#E2E8F0' };
  }
}
