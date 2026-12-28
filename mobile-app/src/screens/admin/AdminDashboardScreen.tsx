import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  RefreshControl,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { PriorityBadge, StatusBadge } from '../../components/StatusBadge';
import { JohorHotspotMapCard } from '../../components/JohorHotspotMapCard';
import { useLocale } from '../../context/LocaleContext';
import { api } from '../../services/api';
import { COLORS } from '../../theme/colors';
import type { AdminDashboardData, Complaint } from '../../types';

interface Props {
  onOpenComplaint: (complaint: Complaint) => void;
  onGoToQueue: (filterPriority?: string, slaOverdue?: boolean) => void;
  onGoToManage: () => void;
}

const CHART_PALETTE = ['#DA291C', '#002B7F', '#F59E0B', '#10B981', '#8B5CF6', '#6B7280'];

export function AdminDashboardScreen({ onOpenComplaint, onGoToQueue, onGoToManage }: Props) {
  const { t, tCategory, tDistrict } = useLocale();
  const [data, setData] = useState<AdminDashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [exporting, setExporting] = useState(false);

  const handleExportCsv = async () => {
    setExporting(true);
    try {
      const res = await api.admin.exportCsv();
      await Share.share({
        title: res.filename,
        message: res.csv,
      });
    } catch (err: unknown) {
      Alert.alert(t('alert_error'), err instanceof Error ? err.message : 'Unable to export CSV.');
    } finally {
      setExporting(false);
    }
  };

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
        <Text style={{ color: COLORS.textSecondary }}>{t('unable_analytics')}</Text>
        <TouchableOpacity style={styles.retryBtn} onPress={load}>
          <Text style={styles.retryText}>{t('retry')}</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const { kpis } = data;
  const maxDistrictCount = Math.max(1, ...data.district_breakdown.map((d) => d.count));
  const maxMonthlyVal = Math.max(
    1,
    ...data.monthly_trends.map((m) => Math.max(Number(m.received || 0), Number(m.resolved || 0)))
  );

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      {/* Gradient Command Banner (Matches Web Admin Header) */}
      <LinearGradient
        colors={['#001A4E', '#002B7F', '#1E293B']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.banner}
      >
        <View style={styles.rowBetween}>
          <View style={{ flex: 1 }}>
            <Text style={styles.bannerTag}>JOHOR TOURISM COMMAND</Text>
            <Text style={styles.bannerTitle}>{t('admin_dash_title')}</Text>
            <Text style={styles.bannerSub}>
              {t('admin_ai_triaged_count', { done: kpis.ai_triaged, total: kpis.total })}
            </Text>
          </View>
          <LinearGradient
            colors={['#002B7F', '#001A4E']}
            style={styles.rateBox}
          >
            <Text style={styles.rateVal}>{kpis.resolution_rate}%</Text>
            <Text style={styles.rateLabel}>Clearance</Text>
          </LinearGradient>
        </View>

        {kpis.urgent > 0 && (
          <TouchableOpacity
            style={styles.urgentBanner}
            onPress={() => onGoToQueue('Critical')}
          >
            <Ionicons name="flame" size={16} color="#FECDD3" />
            <Text style={styles.urgentText}>
              {t('urgent_cases_banner', { count: kpis.urgent })}
            </Text>
          </TouchableOpacity>
        )}

        {(kpis.sla_overdue ?? 0) > 0 && (
          <TouchableOpacity
            style={[styles.urgentBanner, { backgroundColor: '#DC2626', marginTop: 8 }]}
            onPress={() => onGoToQueue(undefined, true)}
          >
            <Ionicons name="time" size={16} color="#FEF08A" />
            <Text style={styles.urgentText}>
              {t('sla_overdue_banner', { count: kpis.sla_overdue ?? 0 })}
            </Text>
          </TouchableOpacity>
        )}
      </LinearGradient>

      {/* 6 KPI Cards Grid (Matches Web admin/dashboard.blade.php) */}
      <View style={styles.kpiGrid}>
        <View style={styles.kpiCard}>
          <Text style={styles.kpiLabel}>{t('kpi_total')}</Text>
          <Text style={styles.kpiVal}>{kpis.total}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#FFFBEB', borderColor: '#FDE68A' }]}>
          <Text style={[styles.kpiLabel, { color: '#92400E' }]}>{t('kpi_pending')}</Text>
          <Text style={[styles.kpiVal, { color: '#78350F' }]}>{kpis.pending}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#F0F9FF', borderColor: '#BAE6FD' }]}>
          <Text style={[styles.kpiLabel, { color: '#075985' }]}>{t('kpi_review')}</Text>
          <Text style={[styles.kpiVal, { color: '#0C4A6E' }]}>{kpis.under_review}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#EEF2FF', borderColor: '#C7D2FE' }]}>
          <Text style={[styles.kpiLabel, { color: '#3730A3' }]}>{t('kpi_progress')}</Text>
          <Text style={[styles.kpiVal, { color: '#312E81' }]}>{kpis.in_progress}</Text>
        </View>
        <View style={[styles.kpiCard, { backgroundColor: '#ECFDF5', borderColor: '#A7F3D0' }]}>
          <Text style={[styles.kpiLabel, { color: '#065F46' }]}>{t('kpi_resolved')}</Text>
          <Text style={[styles.kpiVal, { color: '#064E3B' }]}>{kpis.resolved}</Text>
        </View>
        <LinearGradient
          colors={['#002B7F', '#001A4E']}
          style={[styles.kpiCard, { borderColor: '#002B7F' }]}
        >
          <Text style={[styles.kpiLabel, { color: '#FCD34D' }]}>{t('kpi_clearance')}</Text>
          <Text style={[styles.kpiVal, { color: '#fff' }]}>{kpis.resolution_rate}%</Text>
        </LinearGradient>
      </View>

      {/* Quick Actions */}
      <View style={styles.quickRow}>
        <TouchableOpacity style={styles.quickBtn} onPress={() => onGoToQueue()}>
          <Ionicons name="list" size={16} color="#fff" />
          <Text style={styles.quickBtnText}>{t('btn_open_queue')}</Text>
        </TouchableOpacity>
        <TouchableOpacity
          style={[styles.quickBtn, { backgroundColor: COLORS.johorBlue }]}
          onPress={onGoToManage}
        >
          <Ionicons name="settings" size={16} color="#fff" />
          <Text style={styles.quickBtnText}>{t('btn_manage_dir')}</Text>
        </TouchableOpacity>
      </View>
      <TouchableOpacity
        style={[styles.quickBtn, { backgroundColor: '#059669' }]}
        onPress={handleExportCsv}
        disabled={exporting}
      >
        {exporting ? (
          <ActivityIndicator size="small" color="#fff" />
        ) : (
          <>
            <Ionicons name="download-outline" size={16} color="#fff" />
            <Text style={styles.quickBtnText}>{t('btn_export_csv')}</Text>
          </>
        )}
      </TouchableOpacity>

      {/* Johor-Wide GIS Hotspot Map */}
      {data.map_complaints && data.map_complaints.length > 0 && (
        <JohorHotspotMapCard
          points={data.map_complaints}
          onSelectComplaintId={(id) => {
            const found = data.recent_complaints.find((r) => r.id === id);
            onOpenComplaint(
              found ?? ({ id, complaint_no: `Case #${id}`, status: 'Pending', status_label: 'Pending', description: '', location: '', latitude: 0, longitude: 0, created_at: '', updated_at: '' } as Complaint)
            );
          }}
        />
      )}

      {/* Monthly Inflow vs Resolution Trend Bar Chart (Matches Web Line/Trend Chart) */}
      <View style={styles.card}>
        <View style={styles.rowBetween}>
          <View>
            <Text style={styles.sectionTitle}>{t('admin_trend_title')}</Text>
            <Text style={styles.chartSub}>{t('trend_sub')}</Text>
          </View>
          <View style={styles.legendRow}>
            <View style={styles.legendItem}>
              <View style={[styles.legendDot, { backgroundColor: COLORS.johorBlue }]} />
              <Text style={styles.legendText}>{t('legend_received')}</Text>
            </View>
            <View style={styles.legendItem}>
              <View style={[styles.legendDot, { backgroundColor: COLORS.success }]} />
              <Text style={styles.legendText}>{t('legend_resolved')}</Text>
            </View>
          </View>
        </View>

        {data.monthly_trends.length === 0 ? (
          <Text style={styles.emptyChart}>{t('no_monthly_data')}</Text>
        ) : (
          <View style={styles.trendChartArea}>
            {data.monthly_trends.map((m) => {
              const recVal = Number(m.received || 0);
              const resVal = Number(m.resolved || 0);
              const recHeight = Math.max(recVal > 0 ? 12 : 4, (recVal / maxMonthlyVal) * 96);
              const resHeight = Math.max(resVal > 0 ? 12 : 4, (resVal / maxMonthlyVal) * 96);
              return (
                <View key={m.month_key} style={styles.trendCol}>
                  <View style={styles.trendBars}>
                    <View style={styles.trendBarGroup}>
                      <Text style={styles.barNum}>{recVal}</Text>
                      <View
                        style={[
                          styles.vertBar,
                          { height: recHeight, backgroundColor: COLORS.johorBlue },
                        ]}
                      />
                    </View>
                    <View style={styles.trendBarGroup}>
                      <Text style={styles.barNum}>{resVal}</Text>
                      <View
                        style={[
                          styles.vertBar,
                          { height: resHeight, backgroundColor: COLORS.success },
                        ]}
                      />
                    </View>
                  </View>
                  <Text style={styles.monthLabel}>{m.label}</Text>
                </View>
              );
            })}
          </View>
        )}
      </View>

      {/* Category Distribution Breakdown (Matches Web Chart.js Palette) */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>{t('admin_cat_title')}</Text>
        <View style={{ gap: 10 }}>
          {data.category_breakdown.map((cat, idx) => {
            const color = CHART_PALETTE[idx % CHART_PALETTE.length];
            return (
              <View key={cat.id}>
                <View style={styles.rowBetween}>
                  <View style={styles.catLabelWrap}>
                    <View style={[styles.colorDot, { backgroundColor: color }]} />
                    <Text style={styles.barLabel} numberOfLines={1}>
                      {tCategory(cat.name)}
                    </Text>
                  </View>
                  <Text style={styles.barVal}>
                    {cat.count} ({cat.percentage}%)
                  </Text>
                </View>
                <View style={styles.barTrack}>
                  <View
                    style={[
                      styles.barFill,
                      { width: `${Math.max(cat.count > 0 ? 5 : 0, cat.percentage)}%`, backgroundColor: color },
                    ]}
                  />
                </View>
              </View>
            );
          })}
        </View>
      </View>

      {/* District Volume Breakdown */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>{t('admin_dist_title')}</Text>
        <View style={{ gap: 8 }}>
          {data.district_breakdown.map((dist) => (
            <View key={dist.id}>
              <View style={styles.rowBetween}>
                <Text style={styles.barLabel}>{tDistrict(dist.name)}</Text>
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
          <Text style={styles.sectionTitle}>{t('admin_recent_title')}</Text>
          <TouchableOpacity onPress={() => onGoToQueue()}>
            <Text style={styles.seeAll}>{t('see_all')}</Text>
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
                {tCategory(c.category?.name)} • {c.location}
              </Text>
              <Text style={styles.queueSub}>
                {t('council_prefix')}: {c.authority?.name || t('unassigned')}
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
  banner: { borderRadius: 22, padding: 18 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  bannerTag: { color: COLORS.johorGold, fontSize: 10, fontWeight: '800', letterSpacing: 1 },
  bannerTitle: { color: '#fff', fontSize: 22, fontWeight: '900', marginTop: 2 },
  bannerSub: { color: '#CBD5E1', fontSize: 11, marginTop: 3 },
  rateBox: {
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 14,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.2)',
  },
  rateVal: { color: '#fff', fontSize: 18, fontWeight: '900' },
  rateLabel: { color: '#FCD34D', fontSize: 10, fontWeight: '800' },
  urgentBanner: {
    marginTop: 14,
    backgroundColor: 'rgba(218,41,28,0.9)',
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
  sectionTitle: { fontSize: 13, fontWeight: '800', color: COLORS.johorBlue, textTransform: 'uppercase', marginBottom: 4 },
  chartSub: { fontSize: 11, color: COLORS.textMuted, marginBottom: 10 },
  legendRow: { flexDirection: 'row', gap: 10 },
  legendItem: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  legendDot: { width: 8, height: 8, borderRadius: 4 },
  legendText: { fontSize: 10, fontWeight: '700', color: COLORS.textSecondary },
  emptyChart: { fontSize: 12, color: COLORS.textMuted, textAlign: 'center', paddingVertical: 20 },
  trendChartArea: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    alignItems: 'flex-end',
    paddingTop: 14,
    paddingBottom: 6,
    borderBottomWidth: 1,
    borderColor: '#E2E8F0',
  },
  trendCol: { alignItems: 'center', gap: 6 },
  trendBars: { flexDirection: 'row', alignItems: 'flex-end', gap: 4 },
  trendBarGroup: { alignItems: 'center', gap: 2 },
  barNum: { fontSize: 9, fontWeight: '800', color: COLORS.textSecondary },
  vertBar: { width: 14, borderRadius: 4 },
  monthLabel: { fontSize: 10, fontWeight: '700', color: COLORS.textSecondary },
  catLabelWrap: { flexDirection: 'row', alignItems: 'center', gap: 6, flex: 1, marginRight: 8 },
  colorDot: { width: 8, height: 8, borderRadius: 4 },
  barLabel: { fontSize: 12, fontWeight: '700', color: COLORS.text, flex: 1 },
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
