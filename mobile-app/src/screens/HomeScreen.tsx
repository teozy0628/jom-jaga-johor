import { Ionicons } from '@expo/vector-icons';
import React, { useState } from 'react';
import {
  ActivityIndicator,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { PriorityBadge, StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import { api } from '../services/api';
import { COLORS } from '../theme/colors';
import type { Complaint } from '../types';

interface Props {
  onNavigateTab: (tab: 'home' | 'attractions' | 'report' | 'reports' | 'profile') => void;
  onOpenComplaint: (complaintId: number, preloaded?: Complaint) => void;
}

export function HomeScreen({ onNavigateTab, onOpenComplaint }: Props) {
  const { user, meta, refreshMeta } = useAuth();
  const [refCode, setRefCode] = useState('');
  const [tracking, setTracking] = useState(false);
  const [trackedComplaint, setTrackedComplaint] = useState<Complaint | null>(null);
  const [trackError, setTrackError] = useState<string | null>(null);
  const [refreshing, setRefreshing] = useState(false);

  const handleTrack = async (codeOverride?: string) => {
    const query = (codeOverride ?? refCode).trim().toUpperCase();
    if (!query) return;
    if (codeOverride) setRefCode(query);

    setTracking(true);
    setTrackError(null);
    setTrackedComplaint(null);

    try {
      const res = await api.trackComplaint(query);
      setTrackedComplaint(res.data);
    } catch (err: unknown) {
      setTrackError(err instanceof Error ? err.message : 'Unable to find case.');
    } finally {
      setTracking(false);
    }
  };

  const onRefresh = async () => {
    setRefreshing(true);
    await refreshMeta();
    setRefreshing(false);
  };

  const stats = meta?.stats;

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      {/* Hero Banner */}
      <View style={styles.heroCard}>
        <View style={styles.ribbon}>
          <Text style={styles.ribbonText}>✨ JOHOR TOURISM YEAR 2026</Text>
        </View>
        <Text style={styles.heroTitle}>Jom Jaga Johor</Text>
        <Text style={styles.heroSubtitle}>
          Snap vandalism, pin GPS coordinates, and let AI auto-classify & route reports to Johor local councils.
        </Text>

        <View style={styles.heroActions}>
          <TouchableOpacity
            style={styles.primaryBtn}
            onPress={() => onNavigateTab(user ? 'report' : 'profile')}
          >
            <Ionicons name="camera" size={18} color="#fff" />
            <Text style={styles.primaryBtnText}>
              {user ? 'Lodge Report Now' : 'Sign In to Report'}
            </Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.secondaryBtn}
            onPress={() => onNavigateTab('attractions')}
          >
            <Ionicons name="map" size={18} color="#fff" />
            <Text style={styles.secondaryBtnText}>Attractions</Text>
          </TouchableOpacity>
        </View>
      </View>

      {/* Live State Stats */}
      <View style={styles.statsGrid}>
        <View style={styles.statBox}>
          <Text style={styles.statValue}>{stats?.total_complaints ?? '—'}</Text>
          <Text style={styles.statLabel}>Total Cases</Text>
        </View>
        <View style={styles.statBox}>
          <Text style={[styles.statValue, { color: COLORS.success }]}>
            {stats?.resolved_complaints ?? '—'}
          </Text>
          <Text style={styles.statLabel}>Resolved</Text>
        </View>
        <View style={styles.statBox}>
          <Text style={[styles.statValue, { color: COLORS.indigo }]}>
            {stats?.in_progress ?? '—'}
          </Text>
          <Text style={styles.statLabel}>In Progress</Text>
        </View>
        <View style={styles.statBox}>
          <Text style={[styles.statValue, { color: COLORS.johorBlue }]}>
            {stats?.attractions_count ?? '—'}
          </Text>
          <Text style={styles.statLabel}>Attractions</Text>
        </View>
      </View>

      {/* Public Reference Tracker */}
      <View style={styles.card}>
        <View style={styles.cardHeader}>
          <Ionicons name="search-circle" size={22} color={COLORS.johorBlue} />
          <Text style={styles.cardTitle}>Public Case Tracker</Text>
        </View>
        <Text style={styles.cardHint}>
          Enter a reference number (e.g. CMP-2026-0001) to track resolution status without logging in.
        </Text>

        <View style={styles.searchRow}>
          <TextInput
            style={styles.searchInput}
            placeholder="CMP-2026-0001"
            autoCapitalize="characters"
            value={refCode}
            onChangeText={setRefCode}
          />
          <TouchableOpacity
            style={styles.trackBtn}
            onPress={() => handleTrack()}
            disabled={tracking}
          >
            {tracking ? (
              <ActivityIndicator size="small" color="#0F172A" />
            ) : (
              <Text style={styles.trackBtnText}>Track</Text>
            )}
          </TouchableOpacity>
        </View>

        <View style={styles.demoChips}>
          <Text style={styles.demoLabel}>Quick test:</Text>
          {['CMP-2026-0001', 'CMP-2026-0002', 'CMP-2026-0004'].map((code) => (
            <TouchableOpacity key={code} onPress={() => handleTrack(code)}>
              <Text style={styles.demoChip}>{code}</Text>
            </TouchableOpacity>
          ))}
        </View>

        {trackError && <Text style={styles.errorText}>{trackError}</Text>}

        {trackedComplaint && (
          <TouchableOpacity
            style={styles.resultCard}
            onPress={() => onOpenComplaint(trackedComplaint.id, trackedComplaint)}
          >
            <View style={styles.resultTop}>
              <Text style={styles.resultNo}>{trackedComplaint.complaint_no}</Text>
              <StatusBadge status={trackedComplaint.status} label={trackedComplaint.status_label} />
            </View>
            <View style={{ marginTop: 6, flexDirection: 'row', gap: 6, flexWrap: 'wrap' }}>
              <PriorityBadge priority={trackedComplaint.ai_triage?.priority} />
            </View>
            <Text style={styles.resultMeta} numberOfLines={2}>
              {trackedComplaint.category?.name} • {trackedComplaint.location}
            </Text>
            <Text style={styles.resultCouncil}>
              Council: {trackedComplaint.authority?.name || 'Pending Assignment'}
            </Text>
            <Text style={styles.viewMore}>Tap to view full timeline →</Text>
          </TouchableOpacity>
        )}
      </View>

      {/* AI Feature Callout */}
      <View style={styles.aiBanner}>
        <View style={styles.aiIcon}>
          <Ionicons name="sparkles" size={20} color="#fff" />
        </View>
        <View style={{ flex: 1 }}>
          <Text style={styles.aiTitle}>AI Auto-Classify & Smart Routing</Text>
          <Text style={styles.aiDesc}>
            Supports English, Bahasa Melayu & 中文. Automatically detects vandalism severity and dispatches to the nearest Johor PBT council via GPS.
          </Text>
        </View>
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  content: { padding: 16, paddingBottom: 32, gap: 16 },
  heroCard: {
    backgroundColor: COLORS.johorBlue,
    borderRadius: 24,
    padding: 20,
    shadowColor: '#000',
    shadowOpacity: 0.15,
    shadowRadius: 12,
    elevation: 4,
  },
  ribbon: {
    backgroundColor: 'rgba(255,255,255,0.15)',
    alignSelf: 'flex-start',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    marginBottom: 10,
  },
  ribbonText: { color: '#FDE68A', fontSize: 10, fontWeight: '800', letterSpacing: 0.8 },
  heroTitle: { color: '#fff', fontSize: 28, fontWeight: '900' },
  heroSubtitle: { color: '#CBD5E1', fontSize: 13, lineHeight: 19, marginTop: 6 },
  heroActions: { flexDirection: 'row', gap: 10, marginTop: 18 },
  primaryBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: COLORS.johorRed,
    paddingVertical: 13,
    borderRadius: 14,
  },
  primaryBtnText: { color: '#fff', fontWeight: '800', fontSize: 13 },
  secondaryBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: 'rgba(255,255,255,0.14)',
    paddingHorizontal: 16,
    paddingVertical: 13,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.25)',
  },
  secondaryBtnText: { color: '#fff', fontWeight: '700', fontSize: 13 },
  statsGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  statBox: {
    width: '48%',
    backgroundColor: '#fff',
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  statValue: { fontSize: 22, fontWeight: '900', color: COLORS.text },
  statLabel: { fontSize: 11, fontWeight: '600', color: COLORS.textSecondary, marginTop: 2 },
  card: {
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  cardHeader: { flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 4 },
  cardTitle: { fontSize: 16, fontWeight: '800', color: COLORS.text },
  cardHint: { fontSize: 12, color: COLORS.textSecondary, lineHeight: 17, marginBottom: 12 },
  searchRow: { flexDirection: 'row', gap: 8 },
  searchInput: {
    flex: 1,
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.text,
  },
  trackBtn: {
    backgroundColor: COLORS.johorGold,
    paddingHorizontal: 18,
    justifyContent: 'center',
    borderRadius: 12,
  },
  trackBtnText: { fontWeight: '800', fontSize: 13, color: '#0F172A' },
  demoChips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 10, alignItems: 'center' },
  demoLabel: { fontSize: 11, color: COLORS.textMuted },
  demoChip: { fontSize: 11, fontWeight: '700', color: COLORS.johorBlue },
  errorText: { color: COLORS.danger, fontSize: 12, marginTop: 10, fontWeight: '600' },
  resultCard: {
    marginTop: 14,
    backgroundColor: '#F8FAFC',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#CBD5E1',
  },
  resultTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  resultNo: { fontSize: 15, fontWeight: '900', color: COLORS.text },
  resultMeta: { fontSize: 12, color: COLORS.textSecondary, marginTop: 8, lineHeight: 17 },
  resultCouncil: { fontSize: 12, fontWeight: '700', color: COLORS.johorBlue, marginTop: 4 },
  viewMore: { fontSize: 12, fontWeight: '800', color: COLORS.johorRed, marginTop: 8 },
  aiBanner: {
    flexDirection: 'row',
    gap: 12,
    backgroundColor: COLORS.indigoLight,
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: '#C7D2FE',
    alignItems: 'center',
  },
  aiIcon: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: COLORS.indigo,
    alignItems: 'center',
    justifyContent: 'center',
  },
  aiTitle: { fontSize: 14, fontWeight: '800', color: COLORS.text },
  aiDesc: { fontSize: 12, color: COLORS.textSecondary, marginTop: 3, lineHeight: 17 },
});
