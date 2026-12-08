import { Ionicons } from '@expo/vector-icons';
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { PriorityBadge, StatusBadge } from '../../components/StatusBadge';
import { api } from '../../services/api';
import { COLORS } from '../../theme/colors';
import type { AdminDashboardData, Complaint } from '../../types';

interface Props {
  onOpenComplaint: (complaint: Complaint) => void;
  onGoToQueue: (filterPriority?: string) => void;
  onGoToManage: () => void;
}

export function AdminDashboardScreen({ onOpenComplaint, onGoToQueue, onGoToManage }: Props) {
  const [data, setData] = useState<AdminDashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await api.admin.getDashboard();
      setData(res);
    } catch {
      setData(null);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const onRefresh = async () => {
    setRefreshing(true);
    await load();
    setRefreshing(false);
  };

  if (loading && !data) {
    return (
      <View style={styles.center}>
        <ActivityIndicator size="large" color={COLORS.johorBlue} />
      </View>
    );
  }

  if (!data) {
    return (
      <View style={styles.center}>
        <Text style={{ color: COLORS.textSecondary }}>Unable to load admin analytics.</Text>
        <TouchableOpacity style={styles.retryBtn} onPress={load}>
          <Text style={styles.retryText}>Retry</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const { kpis } = data;
  const maxDistrictCount = Math.max(1, ...data.district_breakdown.map((d) => d.count));

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      {/* Header Banner */}
      <View style={styles.banner}>
        <View style={styles.rowBetween}>
          <View>
            <Text style={styles.bannerTag}>OFFICER COMMAND</Text>
            <Text style={styles.bannerTitle}>Analytics & Triage</Text>
          </View>
          <View style={styles.rateBox}>
            <Text style={styles.rateVal}>{kpis.resolution_rate}%</Text>
            <Text style={styles.rateLabel}>Clearance</Text>
          </View>
        </View>

        {kpis.urgent > 0 && (
          <TouchableOpacity
            style={styles.urgentBanner}
            onPress={() => onGoToQueue('Critical')}
          >
            <Ionicons name="flame" size={16} color="#FECDD3" />
            <Text style={styles.urgentText}>
              {kpis.urgent} Urgent / High-Priority Cases Active — Tap to View
            </Text>
          </TouchableOpacity>
        )}
      </View>

      {/* KPI Grid */}
      <View style={styles.kpiGrid}>
        <View style={styles.kpiCard}>
          <Text style={styles.kpiLabel}>Total Reports</Text>
          <Text style={styles.kpiVal}>{kpis.total}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#FFFBEB', borderColor: '#FDE68A' }]}>
          <Text style={[styles.kpiLabel, { color: '#92400E' }]}>Pending</Text>
          <Text style={[styles.kpiVal, { color: '#78350F' }]}>{kpis.pending}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#F0F9FF', borderColor: '#BAE6FD' }]}>
          <Text style={[styles.kpiLabel, { color: '#075985' }]}>Under Review</Text>
          <Text style={[styles.kpiVal, { color: '#0C4A6E' }]}>{kpis.under_review}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#EEF2FF', borderColor: '#C7D2FE' }]}>
          <Text style={[styles.kpiLabel, { color: '#3730A3' }]}>In Progress</Text>
          <Text style={[styles.kpiVal, { color: '#312E81' }]}>{kpis.in_progress}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#ECFDF5', borderColor: '#A7F3D0' }]}>
          <Text style={[styles.kpiLabel, { color: '#065F46' }]}>Resolved</Text>
          <Text style={[styles.kpiVal, { color: '#064E3B' }]}>{kpis.resolved}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#F5F3FF', borderColor: '#DDD6FE' }]}>
          <Text style={[styles.kpiLabel, { color: '#5B21B6' }]}>AI Triaged</Text>
          <Text style={[styles.kpiVal, { color: '#4C1D95' }]}>{kpis.ai_triaged}</Text>
        </View>
      </View>

      {/* Quick Actions */}
      <View style={styles.quickRow}>
        <TouchableOpacity style={styles.quickBtn} onPress={() => onGoToQueue()}>
          <Ionicons name="list" size={16} color="#fff" />
          <Text style={styles.quickBtnText}>Open Triage Queue</Text>
        </TouchableOpacity>
        <TouchableOpacity
          style={[styles.quickBtn, { backgroundColor: COLORS.johorBlue }]}
          onPress={onGoToManage}
        >
          <Ionicons name="settings" size={16} color="#fff" />
          <Text style={styles.quickBtnText}>Manage Directory</Text>
        </TouchableOpacity>
      </View>

      {/* Category Distribution Chart */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Issue Category Distribution</Text>
        <View style={{ gap: 10 }}>
          {data.category_breakdown.map((cat) => (
            <View key={cat.id}>
              <View style={styles.rowBetween}>
                <Text style={styles.barLabel} numberOfLines={1}>
                  {cat.name}
                </Text>
                <Text style={styles.barVal}>
                  {cat.count} ({cat.percentage}%)
                </Text>
              </View>
              <View style={styles.barTrack}>
                <View
                  style={[
                    styles.barFill,
                    { width: `${Math.max(4, cat.percentage)}%`, backgroundColor: COLORS.johorBlue },
                  ]}
                />
              </View>
            </View>
          ))}
        </View>
      </View>

      {/* District Volume Breakdown */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>District Jurisdiction Volume (10 Districts)</Text>
        <View style={{ gap: 8 }}>
          {data.district_breakdown.map((dist) => (
            <View key={dist.id}>
              <View style={styles.rowBetween}>
                <Text style={styles.barLabel}>{dist.name}</Text>
                <Text style={styles.barVal}>{dist.count}</Text>
              </View>
              <View style={styles.barTrack}>
                <View
                  style={[
                    styles.barFill,
                    {
                      width: `${Math.max(dist.count > 0 ? 6 : 0, (dist.count / maxDistrictCount) * 100)}%`,
                      backgroundColor: COLORS.johorRed,
                    },
                  ]}
                />
              </View>
            </View>
          ))}
        </View>
      </View>

      {/* Recent Complaints Queue */}
      <View style={styles.card}>
        <View style={[styles.rowBetween, { marginBottom: 10 }]}>
          <Text style={styles.sectionTitle}>Recent Complaints Queue</Text>
          <TouchableOpacity onPress={() => onGoToQueue()}>
            <Text style={styles.seeAll}>See all →</Text>
          </TouchableOpacity>
        </View>

        <View style={{ gap: 10 }}>
          {data.recent_complaints.map((c) => (
            <TouchableOpacity
              key={c.id}
              style={styles.queueItem}
              onPress={() => onOpenComplaint(c)}
            >
              <View style={styles.rowBetween}>
                <Text style={styles.refNo}>{c.complaint_no}</Text>
                <StatusBadge status={c.status} label={c.status_label} />
              </View>
              <View style={{ flexDirection: 'row', gap: 6, marginTop: 6, flexWrap: 'wrap' }}>
                <PriorityBadge priority={c.ai_triage?.priority} />
              </View>
              <Text style={styles.queueMeta} numberOfLines={1}>
                {c.category?.name} • {c.location}
              </Text>
              <Text style={styles.queueSub}>
                Council: {c.authority?.name || 'Unassigned'}
              </Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  content: { padding: 16, gap: 14, paddingBottom: 32 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
  retryBtn: { marginTop: 12, backgroundColor: COLORS.johorBlue, paddingHorizontal: 18, paddingVertical: 10, borderRadius: 10 },
  retryText: { color: '#fff', fontWeight: '800' },
  banner: { backgroundColor: COLORS.johorDark, borderRadius: 22, padding: 18 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  bannerTag: { color: COLORS.johorGold, fontSize: 10, fontWeight: '800', letterSpacing: 1 },
  bannerTitle: { color: '#fff', fontSize: 22, fontWeight: '900', marginTop: 2 },
  rateBox: { backgroundColor: 'rgba(255,255,255,0.12)', paddingHorizontal: 14, paddingVertical: 8, borderRadius: 14, alignItems: 'center' },
  rateVal: { color: '#fff', fontSize: 18, fontWeight: '900' },
  rateLabel: { color: '#CBD5E1', fontSize: 10, fontWeight: '700' },
  urgentBanner: {
    marginTop: 14,
    backgroundColor: 'rgba(218,41,28,0.85)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 9,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  urgentText: { color: '#fff', fontSize: 12, fontWeight: '800', flex: 1 },
  kpiGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  kpiCard: {
    width: '31.5%',
    backgroundColor: '#fff',
    borderRadius: 16,
    padding: 12,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  kpiLabel: { fontSize: 10, fontWeight: '800', color: COLORS.textSecondary, textTransform: 'uppercase' },
  kpiVal: { fontSize: 20, fontWeight: '900', color: COLORS.text, marginTop: 4 },
  quickRow: { flexDirection: 'row', gap: 10 },
  quickBtn: {
    flex: 1,
    backgroundColor: COLORS.johorRed,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    paddingVertical: 12,
    borderRadius: 14,
  },
  quickBtnText: { color: '#fff', fontSize: 12, fontWeight: '800' },
  card: { backgroundColor: '#fff', borderRadius: 20, padding: 16, borderWidth: 1, borderColor: COLORS.border },
  sectionTitle: { fontSize: 13, fontWeight: '800', color: COLORS.johorBlue, textTransform: 'uppercase', marginBottom: 10 },
  barLabel: { fontSize: 12, fontWeight: '700', color: COLORS.text, flex: 1, marginRight: 8 },
  barVal: { fontSize: 11, fontWeight: '800', color: COLORS.textSecondary },
  barTrack: { height: 8, backgroundColor: '#F1F5F9', borderRadius: 4, marginTop: 4, overflow: 'hidden' },
  barFill: { height: 8, borderRadius: 4 },
  seeAll: { fontSize: 12, fontWeight: '800', color: COLORS.johorBlue },
  queueItem: {
    backgroundColor: '#F8FAFC',
    borderRadius: 14,
    padding: 12,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  refNo: { fontSize: 14, fontWeight: '900', color: COLORS.johorBlue },
  queueMeta: { fontSize: 12, color: COLORS.text, marginTop: 6, fontWeight: '600' },
  queueSub: { fontSize: 11, color: COLORS.textSecondary, marginTop: 2 },
});
