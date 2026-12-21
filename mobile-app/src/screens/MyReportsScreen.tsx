import { Ionicons } from '@expo/vector-icons';
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { PriorityBadge, StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import { useLocale } from '../context/LocaleContext';
import { api } from '../services/api';
import { COLORS } from '../theme/colors';
import type { Complaint, ComplaintStats } from '../types';

interface Props {
  onGoToLogin: () => void;
  onGoToReport: () => void;
  onOpenComplaint: (complaint: Complaint) => void;
}

const STATUS_FILTERS = ['All', 'Pending', 'Under Review', 'In Progress', 'Resolved'] as const;

export function MyReportsScreen({ onGoToLogin, onGoToReport, onOpenComplaint }: Props) {
  const { user } = useAuth();
  const { t } = useLocale();
  const [statusFilter, setStatusFilter] = useState<string>('All');
  const [complaints, setComplaints] = useState<Complaint[]>([]);
  const [stats, setStats] = useState<ComplaintStats | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const loadComplaints = useCallback(async () => {
    if (!user) return;
    try {
      const res = await api.getComplaints({
        status: statusFilter === 'All' ? undefined : statusFilter,
      });
      setComplaints(res.data);
      setStats(res.stats);
    } catch {
      setComplaints([]);
    } finally {
      setLoading(false);
    }
  }, [user, statusFilter]);

  useEffect(() => {
    if (user) {
      setLoading(true);
      loadComplaints();
    }
  }, [user, loadComplaints]);

  const onRefresh = async () => {
    setRefreshing(true);
    await loadComplaints();
    setRefreshing(false);
  };

  if (!user) {
    return (
      <View style={styles.center}>
        <Ionicons name="document-text-outline" size={48} color={COLORS.textMuted} />
        <Text style={styles.gateTitle}>Sign In to View Your Reports</Text>
        <Text style={styles.gateSub}>
          Track live resolution updates and receive notifications from Johor city councils.
        </Text>
        <TouchableOpacity style={styles.primaryBtn} onPress={onGoToLogin}>
          <Text style={styles.primaryBtnText}>Sign In / Register</Text>
        </TouchableOpacity>
      </View>
    );
  }

  return (
    <View style={styles.container}>
      {/* Stats & Filter Header */}
      <View style={styles.header}>
        <View style={styles.headerTop}>
          <View>
            <Text style={styles.title}>{t('my_reports_title')}</Text>
            <Text style={styles.subtitle}>{t('total_submitted', { count: stats?.total ?? 0 })}</Text>
          </View>
          <TouchableOpacity style={styles.newBtn} onPress={onGoToReport}>
            <Ionicons name="add" size={16} color="#fff" />
            <Text style={styles.newBtnText}>{t('new_btn')}</Text>
          </TouchableOpacity>
        </View>

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filterScroll}>
          {STATUS_FILTERS.map((s) => (
            <TouchableOpacity
              key={s}
              style={[styles.pill, statusFilter === s && styles.pillActive]}
              onPress={() => setStatusFilter(s)}
            >
              <Text style={[styles.pillText, statusFilter === s && styles.pillTextActive]}>
                {s === 'All' ? t('all') : t(`status_${s}`)}
              </Text>
            </TouchableOpacity>
          ))}
        </ScrollView>
      </View>

      {loading ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={COLORS.johorBlue} />
        </View>
      ) : (
        <FlatList
          data={complaints}
          keyExtractor={(item) => String(item.id)}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
          contentContainerStyle={styles.list}
          ListEmptyComponent={
            <View style={styles.center}>
              <Text style={styles.emptyText}>No complaints found for this filter.</Text>
            </View>
          }
          renderItem={({ item }) => (
            <TouchableOpacity style={styles.card} onPress={() => onOpenComplaint(item)}>
              <View style={styles.cardTop}>
                <Text style={styles.refNo}>{item.complaint_no}</Text>
                <StatusBadge status={item.status} label={item.status_label} />
              </View>

              <View style={styles.badges}>
                <PriorityBadge priority={item.ai_triage?.priority} />
                {item.category && (
                  <View style={styles.catChip}>
                    <Text style={styles.catChipText}>{item.category.name}</Text>
                  </View>
                )}
              </View>

              <Text style={styles.desc} numberOfLines={2}>
                {item.description}
              </Text>

              <View style={styles.cardBottom}>
                <Text style={styles.loc} numberOfLines={1}>
                  📍 {item.location}
                </Text>
                <Text style={styles.photoCount}>
                  📷 {item.evidence?.length ?? 0}
                </Text>
              </View>
            </TouchableOpacity>
          )}
        />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 28 },
  gateTitle: { fontSize: 18, fontWeight: '900', color: COLORS.text, marginTop: 12 },
  gateSub: { fontSize: 13, color: COLORS.textSecondary, textAlign: 'center', marginTop: 6, lineHeight: 19 },
  primaryBtn: {
    marginTop: 18,
    backgroundColor: COLORS.johorBlue,
    paddingHorizontal: 22,
    paddingVertical: 12,
    borderRadius: 12,
  },
  primaryBtnText: { color: '#fff', fontWeight: '800', fontSize: 13 },
  header: { backgroundColor: '#fff', paddingTop: 14, paddingBottom: 12, borderBottomWidth: 1, borderColor: COLORS.border },
  headerTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', paddingHorizontal: 16 },
  title: { fontSize: 20, fontWeight: '900', color: COLORS.text },
  subtitle: { fontSize: 12, color: COLORS.textMuted },
  newBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.johorRed,
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 12,
  },
  newBtnText: { color: '#fff', fontWeight: '800', fontSize: 12 },
  filterScroll: { paddingHorizontal: 16, paddingTop: 12, gap: 8 },
  pill: { paddingHorizontal: 14, paddingVertical: 6, borderRadius: 999, backgroundColor: '#F1F5F9' },
  pillActive: { backgroundColor: COLORS.johorBlue },
  pillText: { fontSize: 12, fontWeight: '700', color: COLORS.textSecondary },
  pillTextActive: { color: '#fff' },
  list: { padding: 16, gap: 12 },
  emptyText: { fontSize: 13, color: COLORS.textMuted },
  card: {
    backgroundColor: '#fff',
    borderRadius: 18,
    padding: 15,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  cardTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  refNo: { fontSize: 15, fontWeight: '900', color: COLORS.johorBlue },
  badges: { flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginTop: 8 },
  catChip: { backgroundColor: '#F1F5F9', paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999 },
  catChipText: { fontSize: 10, fontWeight: '700', color: COLORS.textSecondary },
  desc: { fontSize: 13, color: '#334155', marginTop: 8, lineHeight: 18 },
  cardBottom: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 10,
    paddingTop: 8,
    borderTopWidth: 1,
    borderColor: '#F1F5F9',
  },
  loc: { fontSize: 11, color: COLORS.textMuted, flex: 1, marginRight: 8 },
  photoCount: { fontSize: 11, fontWeight: '700', color: COLORS.textSecondary },
});
