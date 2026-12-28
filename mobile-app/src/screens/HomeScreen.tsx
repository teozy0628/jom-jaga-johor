import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import React, { useState } from 'react';
import {
  ActivityIndicator,
  Image,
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
import { useLocale } from '../context/LocaleContext';
import { api } from '../services/api';
import { COLORS } from '../theme/colors';
import type { Attraction, Complaint } from '../types';

interface Props {
  onNavigateTab: (tab: 'home' | 'attractions' | 'report' | 'reports' | 'profile') => void;
  onOpenComplaint: (complaintId: number, preloaded?: Complaint) => void;
  onReportAttraction: (attraction: Attraction) => void;
  onOpenChatbot?: (initialPrompt?: string) => void;
}

export function HomeScreen({ onNavigateTab, onOpenComplaint, onReportAttraction, onOpenChatbot }: Props) {
  const { user, meta, refreshMeta } = useAuth();
  const { t, tCategory, tDistrict, tAttractionName, tAttractionDesc } = useLocale();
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
  const featuredAttractions = meta?.featured_attractions ?? [];

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      keyboardShouldPersistTaps="handled"
      keyboardDismissMode="on-drag"
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      {/* Web-Matched Gradient Hero Banner */}
      <LinearGradient
        colors={['#001A4E', '#002B7F', '#0F172A']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.heroCard}
      >
        <View style={styles.ribbon}>
          <Ionicons name="diamond" size={11} color="#FDE68A" />
          <Text style={styles.ribbonText}>{t('hero_badge')}</Text>
        </View>

        <Text style={styles.heroTitle}>
          {t('hero_title_1')}{'\n'}
          <Text style={styles.heroHighlight}>{t('hero_title_2')}</Text>
        </Text>
        <Text style={styles.heroSubtitle}>{t('hero_desc')}</Text>

        {/* Primary & Secondary Actions */}
        <View style={styles.heroActions}>
          <TouchableOpacity
            style={styles.primaryBtnWrap}
            onPress={() => onNavigateTab(user ? 'report' : 'profile')}
          >
            <LinearGradient
              colors={['#DA291C', '#B91C1C']}
              start={{ x: 0, y: 0 }}
              end={{ x: 1, y: 0 }}
              style={styles.primaryBtn}
            >
              <Ionicons name="camera" size={17} color="#fff" />
              <Text style={styles.primaryBtnText}>
                {t('cta_lodge')}
              </Text>
            </LinearGradient>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.secondaryBtn}
            onPress={() => onNavigateTab('attractions')}
          >
            <Ionicons name="map" size={17} color="#fff" />
            <Text style={styles.secondaryBtnText}>{t('cta_explore')}</Text>
          </TouchableOpacity>
        </View>

        {/* Glassmorphic State Tourism Watch Widget (Matches Web Hero Card) */}
        <View style={styles.watchWidget}>
          <View style={styles.watchHeader}>
            <View>
              <Text style={styles.watchTitle}>{t('watch_title')}</Text>
              <Text style={styles.watchSub}>{t('watch_sub')}</Text>
            </View>
            <View style={styles.livePill}>
              <View style={styles.liveDot} />
              <Text style={styles.liveText}>{t('watch_live')}</Text>
            </View>
          </View>

          <View style={styles.watchGrid}>
            <View style={styles.watchCell}>
              <Text style={styles.watchLabel}>{t('watch_total')}</Text>
              <Text style={[styles.watchVal, { color: '#FCD34D' }]}>{stats?.total_complaints ?? '—'}</Text>
            </View>
            <View style={styles.watchCell}>
              <Text style={styles.watchLabel}>{t('watch_resolved')}</Text>
              <Text style={[styles.watchVal, { color: '#34D399' }]}>{stats?.resolved_complaints ?? '—'}</Text>
            </View>
            <View style={styles.watchCell}>
              <Text style={styles.watchLabel}>{t('watch_sites')}</Text>
              <Text style={[styles.watchVal, { color: '#7DD3FC' }]}>{stats?.attractions_count ?? '—'}</Text>
            </View>
            <View style={styles.watchCell}>
              <Text style={styles.watchLabel}>{t('watch_progress')}</Text>
              <Text style={[styles.watchVal, { color: '#FDA4AF' }]}>{stats?.in_progress ?? '—'}</Text>
            </View>
          </View>
        </View>
      </LinearGradient>

      {/* Dedicated Non-Overlapping AI Chatbot Entry Card */}
      <LinearGradient
        colors={['#312E81', '#4338CA', '#1E3A8A']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.aiChatCard}
      >
        <View style={styles.aiChatTop}>
          <View style={styles.aiAvatar}>
            <Ionicons name="sparkles" size={18} color="#FDE68A" />
          </View>
          <View style={{ flex: 1 }}>
            <View style={styles.aiOnlineRow}>
              <View style={styles.aiOnlineDot} />
              <Text style={styles.aiCardBadge}>{t('ai_card_badge')}</Text>
            </View>
            <Text style={styles.aiCardTitle}>{t('ai_card_title')}</Text>
          </View>
          <TouchableOpacity
            style={styles.aiOpenBtn}
            activeOpacity={0.85}
            onPress={() => onOpenChatbot?.()}
          >
            <Ionicons name="chatbubbles" size={14} color="#1E1B4B" />
            <Text style={styles.aiOpenBtnText}>{t('ai_open_btn')}</Text>
          </TouchableOpacity>
        </View>

        <Text style={styles.aiCardDesc}>{t('ai_card_desc')}</Text>

        <View style={styles.aiCapsRow}>
          <View style={styles.aiCapPill}>
            <Text style={styles.aiCapText}>{t('ai_cap_info')}</Text>
          </View>
          <View style={styles.aiCapPill}>
            <Text style={styles.aiCapText}>{t('ai_cap_report')}</Text>
          </View>
          <View style={styles.aiCapPill}>
            <Text style={styles.aiCapText}>{t('ai_cap_langs')}</Text>
          </View>
        </View>

        <View style={styles.aiChipsRow}>
          <TouchableOpacity
            style={styles.aiPromptChip}
            onPress={() => onOpenChatbot?.(t('chat_q1'))}
          >
            <Ionicons name="help-circle-outline" size={13} color="#FDE68A" />
            <Text style={styles.aiPromptText} numberOfLines={1}>
              {t('chat_q1')}
            </Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={styles.aiPromptChip}
            onPress={() => onOpenChatbot?.(t('chat_q2'))}
          >
            <Ionicons name="construct-outline" size={13} color="#93C5FD" />
            <Text style={styles.aiPromptText} numberOfLines={1}>
              {t('chat_q2')}
            </Text>
          </TouchableOpacity>
        </View>
      </LinearGradient>

      {/* Instant Track Reference Card */}
      <View style={styles.card}>
        <View style={styles.cardHeader}>
          <Ionicons name="receipt-outline" size={20} color={COLORS.johorBlue} />
          <Text style={styles.cardTitle}>{t('track_title')}</Text>
        </View>
        <Text style={styles.cardHint}>
          {t('track_hint')}
        </Text>

        <View style={styles.searchRow}>
          <TextInput
            style={styles.searchInput}
            placeholder={t('track_placeholder')}
            placeholderTextColor={COLORS.textMuted}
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
              <Text style={styles.trackBtnText}>{t('track_btn')}</Text>
            )}
          </TouchableOpacity>
        </View>

        <View style={styles.demoChips}>
          <Text style={styles.demoLabel}>{t('quick_test')}</Text>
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
              {tCategory(trackedComplaint.category?.name)} • {trackedComplaint.location}
            </Text>
            <Text style={styles.resultCouncil}>
              {t('council_prefix')}: {trackedComplaint.authority?.name || t('pending_assignment')}
            </Text>
            <Text style={styles.viewMore}>{t('tap_view_timeline')}</Text>
          </TouchableOpacity>
        )}
      </View>

      {/* Web-Matched: Simple 3-Step Process */}
      <View style={styles.sectionBlock}>
        <Text style={styles.eyebrowBlue}>{t('how_eyebrow')}</Text>
        <Text style={styles.sectionHeading}>{t('how_title')}</Text>
        <Text style={styles.sectionSub}>{t('how_sub')}</Text>

        <View style={{ gap: 10, marginTop: 12 }}>
          <View style={styles.stepCard}>
            <View style={[styles.stepIconBox, { backgroundColor: '#EFF6FF' }]}>
              <Ionicons name="camera" size={22} color={COLORS.johorBlue} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.stepTitle}>{t('step1_title')}</Text>
              <Text style={styles.stepDesc}>{t('step1_desc')}</Text>
            </View>
          </View>

          <View style={styles.stepCard}>
            <View style={[styles.stepIconBox, { backgroundColor: '#FFFBEB' }]}>
              <Ionicons name="sparkles" size={22} color="#D97706" />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.stepTitle}>{t('step2_title')}</Text>
              <Text style={styles.stepDesc}>{t('step2_desc')}</Text>
            </View>
          </View>

          <View style={styles.stepCard}>
            <View style={[styles.stepIconBox, { backgroundColor: '#ECFDF5' }]}>
              <Ionicons name="checkmark-done-circle" size={22} color={COLORS.success} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.stepTitle}>{t('step3_title')}</Text>
              <Text style={styles.stepDesc}>{t('step3_desc')}</Text>
            </View>
          </View>
        </View>
      </View>

      {/* Web-Matched: Featured Johor Attractions Horizontal Cards */}
      {featuredAttractions.length > 0 && (
        <View style={styles.sectionBlock}>
          <View style={styles.rowBetween}>
            <View>
              <Text style={styles.eyebrowRed}>{t('featured_eyebrow')}</Text>
              <Text style={styles.sectionHeading}>{t('featured_title')}</Text>
            </View>
            <TouchableOpacity onPress={() => onNavigateTab('attractions')}>
              <Text style={styles.viewAllLink}>{t('view_all')}</Text>
            </TouchableOpacity>
          </View>

          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={{ gap: 12, paddingTop: 12 }}
          >
            {featuredAttractions.map((item) => (
              <View key={item.id} style={styles.featuredCard}>
                <View style={styles.featuredImgWrap}>
                  <Image
                    source={{
                      uri:
                        item.image_url ||
                        'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?auto=format&fit=crop&w=800&q=80',
                    }}
                    style={styles.featuredImg}
                  />
                  <View style={styles.featuredDistBadge}>
                    <Ionicons name="location" size={10} color="#FBBF24" />
                    <Text style={styles.featuredDistText}>
                      {tDistrict(item.district?.district_name) || 'Johor'}
                    </Text>
                  </View>
                </View>

                <View style={styles.featuredBody}>
                  <Text style={styles.featuredTitle} numberOfLines={1}>
                    {tAttractionName(item.attraction_name)}
                  </Text>
                  <Text style={styles.featuredDesc} numberOfLines={2}>
                    {tAttractionDesc(item.attraction_name, item.description)}
                  </Text>
                  <Text style={styles.featuredLoc} numberOfLines={1}>
                    📍 {item.location}
                  </Text>

                  <View style={styles.featuredFooter}>
                    <TouchableOpacity onPress={() => onNavigateTab('attractions')}>
                      <Text style={styles.detailsText}>{t('details_btn')}</Text>
                    </TouchableOpacity>
                    <TouchableOpacity
                      style={styles.featuredReportBtn}
                      onPress={() => onReportAttraction(item)}
                    >
                      <Ionicons name="warning" size={12} color={COLORS.johorRed} />
                      <Text style={styles.featuredReportText}>{t('report_issue')}</Text>
                    </TouchableOpacity>
                  </View>
                </View>
              </View>
            ))}
          </ScrollView>
        </View>
      )}

      {/* Web-Matched Bottom Gradient CTA Banner */}
      <LinearGradient
        colors={['#002B7F', '#DA291C']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 0 }}
        style={styles.ctaBanner}
      >
        <Text style={styles.ctaEyebrow}>{t('cta_eyebrow')}</Text>
        <Text style={styles.ctaTitle}>{t('cta_title')}</Text>
        <Text style={styles.ctaSub}>{t('cta_sub')}</Text>
        <TouchableOpacity
          style={styles.ctaBtn}
          onPress={() => onNavigateTab(user ? 'report' : 'profile')}
        >
          <Ionicons name="add-circle" size={16} color={COLORS.johorRed} />
          <Text style={styles.ctaBtnText}>{t('cta_btn')}</Text>
        </TouchableOpacity>
      </LinearGradient>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  content: { padding: 16, paddingBottom: 32, gap: 16 },
  heroCard: {
    borderRadius: 24,
    padding: 20,
    shadowColor: '#000',
    shadowOpacity: 0.18,
    shadowRadius: 14,
    elevation: 5,
  },
  ribbon: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: 'rgba(255,255,255,0.12)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.2)',
    alignSelf: 'flex-start',
    paddingHorizontal: 11,
    paddingVertical: 4,
    borderRadius: 999,
    marginBottom: 12,
  },
  ribbonText: { color: '#FDE68A', fontSize: 10, fontWeight: '800', letterSpacing: 0.4 },
  heroTitle: { color: '#fff', fontSize: 25, fontWeight: '900', lineHeight: 32 },
  heroHighlight: { color: '#FCD34D' },
  heroSubtitle: { color: '#CBD5E1', fontSize: 12.5, lineHeight: 19, marginTop: 8 },
  heroActions: { flexDirection: 'row', gap: 10, marginTop: 16 },
  primaryBtnWrap: { flex: 1, borderRadius: 14, overflow: 'hidden' },
  primaryBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    paddingVertical: 13,
  },
  primaryBtnText: { color: '#fff', fontWeight: '800', fontSize: 13 },
  secondaryBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: 'rgba(255,255,255,0.12)',
    paddingHorizontal: 16,
    paddingVertical: 13,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.25)',
  },
  secondaryBtnText: { color: '#fff', fontWeight: '700', fontSize: 13 },
  watchWidget: {
    marginTop: 18,
    backgroundColor: 'rgba(255,255,255,0.09)',
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.18)',
  },
  watchHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingBottom: 10,
    borderBottomWidth: 1,
    borderColor: 'rgba(255,255,255,0.12)',
  },
  watchTitle: { color: '#fff', fontSize: 13, fontWeight: '800' },
  watchSub: { color: '#CBD5E1', fontSize: 10, marginTop: 1 },
  livePill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: 'rgba(16,185,129,0.2)',
    borderWidth: 1,
    borderColor: 'rgba(52,211,153,0.35)',
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: 999,
  },
  liveDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: '#34D399' },
  liveText: { color: '#6EE7B7', fontSize: 10, fontWeight: '800' },
  watchGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 10 },
  watchCell: {
    width: '48%',
    backgroundColor: 'rgba(255,255,255,0.06)',
    borderRadius: 12,
    padding: 10,
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.1)',
  },
  watchLabel: { color: '#CBD5E1', fontSize: 10, fontWeight: '600' },
  watchVal: { fontSize: 20, fontWeight: '900', marginTop: 2 },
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
  sectionBlock: { marginTop: 4 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-end' },
  eyebrowBlue: { fontSize: 10, fontWeight: '900', color: COLORS.johorBlue, letterSpacing: 1 },
  eyebrowRed: { fontSize: 10, fontWeight: '900', color: COLORS.johorRed, letterSpacing: 1 },
  sectionHeading: { fontSize: 19, fontWeight: '900', color: COLORS.text, marginTop: 2 },
  sectionSub: { fontSize: 12, color: COLORS.textSecondary, marginTop: 4, lineHeight: 17 },
  viewAllLink: { fontSize: 12, fontWeight: '800', color: COLORS.johorBlue },
  stepCard: {
    flexDirection: 'row',
    gap: 12,
    backgroundColor: '#fff',
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: COLORS.border,
    alignItems: 'center',
  },
  stepIconBox: {
    width: 46,
    height: 46,
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  stepTitle: { fontSize: 14, fontWeight: '800', color: COLORS.text },
  stepDesc: { fontSize: 11.5, color: COLORS.textSecondary, marginTop: 2, lineHeight: 16 },
  featuredCard: {
    width: 245,
    backgroundColor: '#fff',
    borderRadius: 20,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  featuredImgWrap: { position: 'relative' },
  featuredImg: { width: '100%', height: 130, backgroundColor: '#E2E8F0' },
  featuredDistBadge: {
    position: 'absolute',
    top: 10,
    left: 10,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: 'rgba(15,23,42,0.82)',
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: 999,
  },
  featuredDistText: { color: '#fff', fontSize: 10, fontWeight: '800' },
  featuredBody: { padding: 12 },
  featuredTitle: { fontSize: 14, fontWeight: '800', color: COLORS.text },
  featuredDesc: { fontSize: 11, color: COLORS.textSecondary, marginTop: 4, lineHeight: 16 },
  featuredLoc: { fontSize: 10.5, color: COLORS.textMuted, marginTop: 6 },
  featuredFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 10,
    paddingTop: 8,
    borderTopWidth: 1,
    borderColor: '#F1F5F9',
  },
  detailsText: { fontSize: 11, fontWeight: '700', color: COLORS.textSecondary },
  featuredReportBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#FFF1F2',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 10,
  },
  featuredReportText: { fontSize: 11, fontWeight: '800', color: COLORS.johorRed },
  ctaBanner: {
    borderRadius: 22,
    padding: 20,
    alignItems: 'flex-start',
  },
  ctaEyebrow: { fontSize: 10, fontWeight: '800', color: '#FCD34D', letterSpacing: 1 },
  ctaTitle: { fontSize: 20, fontWeight: '900', color: '#fff', marginTop: 4 },
  ctaSub: { fontSize: 12, color: '#F1F5F9', marginTop: 4, lineHeight: 18 },
  ctaBtn: {
    marginTop: 14,
    backgroundColor: '#fff',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
    paddingHorizontal: 16,
    paddingVertical: 11,
    borderRadius: 13,
  },
  ctaBtnText: { fontSize: 12, fontWeight: '900', color: '#0F172A' },
  aiChatCard: {
    borderRadius: 20,
    padding: 15,
    gap: 10,
    shadowColor: '#312E81',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.18,
    shadowRadius: 12,
    elevation: 4,
  },
  aiChatTop: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  aiAvatar: {
    width: 38,
    height: 38,
    borderRadius: 13,
    backgroundColor: 'rgba(255,255,255,0.16)',
    borderWidth: 1,
    borderColor: 'rgba(253,230,138,0.45)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  aiOnlineRow: { flexDirection: 'row', alignItems: 'center', gap: 5 },
  aiOnlineDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: '#34D399' },
  aiCardBadge: { fontSize: 9.5, fontWeight: '900', color: '#FDE68A', letterSpacing: 0.6 },
  aiCardTitle: { fontSize: 14.5, fontWeight: '900', color: '#fff', marginTop: 1 },
  aiOpenBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#FDE68A',
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderRadius: 11,
  },
  aiOpenBtnText: { fontSize: 11, fontWeight: '900', color: '#1E1B4B' },
  aiCardDesc: { fontSize: 11.5, color: '#E0E7FF', lineHeight: 16 },
  aiCapsRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  aiCapPill: {
    backgroundColor: 'rgba(15,23,42,0.28)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.2)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  aiCapText: { fontSize: 10, fontWeight: '700', color: '#E0E7FF' },
  aiChipsRow: { flexDirection: 'row', gap: 8 },
  aiPromptChip: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: 'rgba(255,255,255,0.12)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.18)',
    borderRadius: 10,
    paddingHorizontal: 9,
    paddingVertical: 7,
  },
  aiPromptText: { flex: 1, fontSize: 10.5, fontWeight: '700', color: '#F8FAFC' },
});
