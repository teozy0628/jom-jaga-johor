import { Ionicons } from '@expo/vector-icons';
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  FlatList,
  RefreshControl,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { PriorityBadge, StatusBadge } from '../../components/StatusBadge';
import { useLocale } from '../../context/LocaleContext';
import { api } from '../../services/api';
import { COLORS } from '../../theme/colors';
import type { Complaint } from '../../types';

interface Props {
  initialPriorityFilter?: string | null;
  initialSlaOverdue?: boolean;
  onOpenComplaint: (complaint: Complaint) => void;
}

const STATUSES = ['All', 'Pending', 'Under Review', 'In Progress', 'Resolved'] as const;
const PRIORITIES = ['All', 'Critical', 'High', 'Medium', 'Low'] as const;

export function AdminComplaintsScreen({ initialPriorityFilter, initialSlaOverdue = false, onOpenComplaint }: Props) {
  const { t, tCategory } = useLocale();
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState<string>('All');
  const [priority, setPriority] = useState<string>(initialPriorityFilter || 'All');
  const [slaOverdueOnly, setSlaOverdueOnly] = useState<boolean>(initialSlaOverdue);
  const [slaOverdueCount, setSlaOverdueCount] = useState<number>(0);
  const [complaints, setComplaints] = useState<Complaint[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [batching, setBatching] = useState(false);

  useEffect(() => {
    if (initialPriorityFilter) {
      setPriority(initialPriorityFilter);
    }
  }, [initialPriorityFilter]);

  useEffect(() => {
    setSlaOverdueOnly(Boolean(initialSlaOverdue));
  }, [initialSlaOverdue]);

  const load = useCallback(async () => {
    try {
      const res = await api.admin.getComplaints({
        search: search.trim() || undefined,
        status: status === 'All' ? undefined : status,
        priority: priority === 'All' ? undefined : priority,
        sla_overdue: slaOverdueOnly || undefined,
      });
      setComplaints(res.data);
      setTotal(res.meta.total);
      setSlaOverdueCount(res.sla_overdue_count ?? 0);
    } catch {
      setComplaints([]);
    } finally {
      setLoading(false);
    }
  }, [search, status, priority, slaOverdueOnly]);

  useEffect(() => {
    setLoading(true);
    load();
  }, [load]);

  const onRefresh = async () => {
    setRefreshing(true);
    await load();
    setRefreshing(false);
  };

  const handleExportCsv = async () => {
    try {
      const res = await api.admin.exportCsv({
        search: search.trim() || undefined,
        status: status === 'All' ? undefined : status,
        priority: priority === 'All' ? undefined : priority,
        sla_overdue: slaOverdueOnly || undefined,
      });
      await Share.share({
        title: res.filename,
        message: res.csv,
      });
    } catch (err: unknown) {
      Alert.alert(t('alert_error'), err instanceof Error ? err.message : 'Export failed.');
    }
  };

  const handleBatchTriage = async () => {
    setBatching(true);
    try {
      const res = await api.admin.batchAiTriage();
      Alert.alert('AI Batch Triage Complete', res.message);
      await load();
    } catch (err: unknown) {
      Alert.alert('Error', err instanceof Error ? err.message : 'Batch triage failed.');
    } finally {
      setBatching(false);
    }
  };

  return (
    <View style={styles.container}>
      {/* Top Toolbar */}
      <View style={styles.toolbar}>
        <View style={styles.topRow}>
          <View style={{ flexShrink: 1, minWidth: 165 }}>
            <Text style={styles.heading}>{t('admin_queue_title')}</Text>
            <Text style={styles.sub}>{t('matching_count', { count: total })}</Text>
          </View>
          <View style={{ flexDirection: 'row', gap: 6, flexShrink: 0 }}>
            <TouchableOpacity
              style={[styles.batchBtn, { backgroundColor: '#059669' }]}
              onPress={handleExportCsv}
            >
              <Ionicons name="download-outline" size={14} color="#fff" />
              <Text style={styles.batchBtnText}>CSV</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.batchBtn}
              onPress={handleBatchTriage}
              disabled={batching}
            >
              {batching ? (
                <ActivityIndicator size="small" color="#fff" />
              ) : (
                <>
                  <Ionicons name="sparkles" size={14} color="#fff" />
                  <Text style={styles.batchBtnText}>{t('admin_ai_batch')}</Text>
                </>
              )}
            </TouchableOpacity>
          </View>
        </View>

        <View style={styles.searchBar}>
          <Ionicons name="search" size={15} color={COLORS.textMuted} />
          <TextInput
            style={styles.searchInput}
            placeholder={t('search_queue_ph')}
            placeholderTextColor={COLORS.textMuted}
            value={search}
            onChangeText={setSearch}
          />
          {search.length > 0 && (
            <TouchableOpacity onPress={() => setSearch('')}>
              <Ionicons name="close-circle" size={17} color={COLORS.textMuted} />
            </TouchableOpacity>
          )}
        </View>

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filterRow}>
          {STATUSES.map((s) => (
            <TouchableOpacity
              key={s}
              style={[styles.pill, status === s && styles.pillActive]}
              onPress={() => setStatus(s)}
            >
              <Text style={[styles.pillText, status === s && styles.pillTextActive]}>
                {s === 'All' ? t('all') : t(`status_${s}`)}
              </Text>
            </TouchableOpacity>
          ))}
        </ScrollView>

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filterRow}>
          <TouchableOpacity
            style={[styles.pill, slaOverdueOnly ? { backgroundColor: '#DC2626' } : { backgroundColor: '#FFF1F2', borderWidth: 1, borderColor: '#FECDD3' }]}
            onPress={() => setSlaOverdueOnly((v) => !v)}
          >
            <Text style={[styles.pillText, slaOverdueOnly ? { color: '#fff' } : { color: '#BE123C' }]}>
              ⏰ {t('sla_overdue')} ({slaOverdueCount})
            </Text>
          </TouchableOpacity>
          {PRIORITIES.map((p) => (
            <TouchableOpacity
              key={p}
              style={[styles.pill, priority === p && styles.pillPriorityActive]}
              onPress={() => setPriority(p)}
            >
              <Text style={[styles.pillText, priority === p && styles.pillTextActive]}>
                {p === 'All' ? t('all') : t(`priority_${p}`)}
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
              <Text style={{ color: COLORS.textMuted }}>{t('no_matching_complaints')}</Text>
            </View>
          }
          renderItem={({ item }) => (
            <TouchableOpacity
              style={[
                styles.card,
                item.sla?.is_overdue && { backgroundColor: '#FFF1F2', borderColor: '#FDA4AF' },
              ]}
              onPress={() => onOpenComplaint(item)}
            >
              <View style={styles.topRow}>
                <Text style={styles.refNo}>{item.complaint_no}</Text>
                <StatusBadge status={item.status} label={item.status_label} />
              </View>

              <View style={styles.badges}>
                <PriorityBadge priority={item.ai_triage?.priority} />
                {item.sla?.is_overdue && (
                  <View style={styles.slaOverdueChip}>
                    <Text style={styles.slaOverdueText}>
                      {t('sla_overdue')} (+{item.sla.overdue_hours}h)
                    </Text>
                  </View>
                )}
                {item.parent_complaint ? (
                  <View style={styles.linkedChip}>
                    <Text style={styles.linkedChipText}>🔗 {item.parent_complaint.complaint_no}</Text>
                  </View>
                ) : (item.duplicates_count ?? 0) > 0 ? (
                  <View style={styles.linkedChip}>
                    <Text style={styles.linkedChipText}>{t('linked_dup_count', { count: item.duplicates_count ?? 0 })}</Text>
                  </View>
                ) : null}
                {item.category && (
                  <View style={styles.catChip}>
                    <Text style={styles.catText}>{tCategory(item.category.name)}</Text>
                  </View>
                )}
              </View>

              <Text style={styles.desc} numberOfLines={2}>
                {item.description}
              </Text>

              <Text style={styles.metaLine}>
                👤 {item.user?.name || 'Citizen'} • 📍 {item.location}
              </Text>
              <View style={styles.footer}>
                <Text style={styles.council}>
                  🏛️ {item.authority?.name || t('unassigned')}
                </Text>
                <Text style={styles.triageAction}>{t('admin_triage_assign')}</Text>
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
  toolbar: { backgroundColor: '#fff', paddingTop: 12, paddingBottom: 10, borderBottomWidth: 1, borderColor: COLORS.border },
  topRow: { flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'space-between', alignItems: 'center', gap: 8, paddingHorizontal: 16 },
  heading: { fontSize: 17, fontWeight: '900', color: COLORS.text },
  sub: { fontSize: 11, color: COLORS.textMuted },
  batchBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.indigo,
    paddingHorizontal: 10,
    paddingVertical: 7,
    borderRadius: 10,
  },
  batchBtnText: { color: '#fff', fontSize: 11, fontWeight: '800' },
  searchBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#F8FAFC',
    marginHorizontal: 16,
    marginTop: 10,
    paddingHorizontal: 10,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: COLORS.border,
    gap: 6,
  },
  searchInput: { flex: 1, paddingVertical: 8, fontSize: 12, color: COLORS.text },
  filterRow: { paddingHorizontal: 16, paddingTop: 8, gap: 6 },
  pill: { paddingHorizontal: 12, paddingVertical: 5, borderRadius: 999, backgroundColor: '#F1F5F9' },
  pillActive: { backgroundColor: COLORS.johorBlue },
  pillPriorityActive: { backgroundColor: COLORS.johorRed },
  pillText: { fontSize: 11, fontWeight: '700', color: COLORS.textSecondary },
  pillTextActive: { color: '#fff' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 28 },
  list: { padding: 16, gap: 12 },
  card: { backgroundColor: '#fff', borderRadius: 18, padding: 14, borderWidth: 1, borderColor: COLORS.border },
  refNo: { fontSize: 14, fontWeight: '900', color: COLORS.johorBlue },
  badges: { flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginTop: 8 },
  catChip: { backgroundColor: '#F1F5F9', paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999 },
  catText: { fontSize: 10, fontWeight: '700', color: COLORS.textSecondary },
  desc: { fontSize: 12, color: '#334155', marginTop: 8, lineHeight: 17 },
  metaLine: { fontSize: 11, color: COLORS.textSecondary, marginTop: 8 },
  footer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 10,
    paddingTop: 8,
    borderTopWidth: 1,
    borderColor: '#F1F5F9',
  },
  council: { fontSize: 11, fontWeight: '700', color: COLORS.text, flex: 1, marginRight: 8 },
  triageAction: { fontSize: 11, fontWeight: '800', color: COLORS.johorBlue },
  slaOverdueChip: {
    backgroundColor: '#DC2626',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 4,
  },
  slaOverdueText: { color: '#fff', fontSize: 10, fontWeight: '900' },
  linkedChip: {
    backgroundColor: '#EDE9FE',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 4,
  },
  linkedChipText: { color: '#6D28D9', fontSize: 10, fontWeight: '800' },
});
