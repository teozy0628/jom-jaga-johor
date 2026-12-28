import { Ionicons } from '@expo/vector-icons';
import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Linking,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { ImagePreviewModal, type PreviewImageItem } from '../components/ImagePreviewModal';
import { PriorityBadge, StatusBadge } from '../components/StatusBadge';
import { useLocale } from '../context/LocaleContext';
import { api } from '../services/api';
import { COLORS } from '../theme/colors';
import type { Complaint } from '../types';

interface Props {
  complaintId: number;
  initialComplaint?: Complaint;
  isPublicTrack?: boolean;
  onBack: () => void;
}

const STAGES = ['Pending', 'Under Review', 'In Progress', 'Resolved'] as const;

export function ComplaintDetailScreen({
  complaintId,
  initialComplaint,
  isPublicTrack = false,
  onBack,
}: Props) {
  const { t, tCategory, tDistrict, tAttractionName, tAiReasoning, tSystemRemarks, tContactInfo } = useLocale();
  const [complaint, setComplaint] = useState<Complaint | null>(initialComplaint ?? null);
  const [loading, setLoading] = useState(!initialComplaint?.status_histories);
  const [previewGallery, setPreviewGallery] = useState<{
    items: PreviewImageItem[];
    index: number;
  } | null>(null);

  useEffect(() => {
    (async () => {
      if (isPublicTrack && initialComplaint?.status_histories) {
        setLoading(false);
        return;
      }
      setLoading(true);
      try {
        const res = isPublicTrack && initialComplaint
          ? await api.trackComplaint(initialComplaint.complaint_no)
          : await api.getComplaint(complaintId);
        setComplaint(res.data);
      } catch {
        // Keep initial if fetch fails
      } finally {
        setLoading(false);
      }
    })();
  }, [complaintId, initialComplaint, isPublicTrack]);

  if (loading && !complaint) {
    return (
      <View style={styles.center}>
        <ActivityIndicator size="large" color={COLORS.johorBlue} />
      </View>
    );
  }

  if (!complaint) {
    return (
      <View style={styles.center}>
        <Text>{t('unable_load')}</Text>
        <TouchableOpacity onPress={onBack} style={{ marginTop: 12 }}>
          <Text style={{ color: COLORS.johorBlue, fontWeight: '700' }}>← {t('back')}</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const currentStageIndex = STAGES.indexOf(complaint.status);

  return (
    <View style={styles.container}>
      {/* Top Bar */}
      <View style={styles.topBar}>
        <TouchableOpacity onPress={onBack} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={20} color={COLORS.text} />
          <Text style={styles.backText}>{t('back')}</Text>
        </TouchableOpacity>
        <Text style={styles.headerRef}>{complaint.complaint_no}</Text>
        <View style={{ width: 50 }} />
      </View>

      <ScrollView contentContainerStyle={styles.content}>
        {/* Status & Priority Header */}
        <View style={styles.card}>
          <View style={styles.badgeRow}>
            <StatusBadge status={complaint.status} label={complaint.status_label} />
            <PriorityBadge priority={complaint.ai_triage?.priority} />
            {complaint.sla?.is_overdue && (
              <View style={styles.slaChip}>
                <Ionicons name="time" size={11} color="#fff" />
                <Text style={styles.slaChipText}>{t('sla_overdue')}</Text>
              </View>
            )}
          </View>
          <Text style={styles.categoryTitle}>{tCategory(complaint.category?.name) || t('tourism_issue')}</Text>
          <Text style={styles.dateText}>
            {t('lodged_on')} {new Date(complaint.created_at).toLocaleString()}
          </Text>

          {/* 4-Step Progress Stepper */}
          <View style={styles.stepper}>
            {STAGES.map((stage, idx) => {
              const done = idx < currentStageIndex;
              const active = idx === currentStageIndex;
              return (
                <View key={stage} style={styles.stepItem}>
                  <View
                    style={[
                      styles.stepCircle,
                      done && { backgroundColor: COLORS.success },
                      active && { backgroundColor: COLORS.johorBlue },
                    ]}
                  >
                    {done ? (
                      <Ionicons name="checkmark" size={14} color="#fff" />
                    ) : (
                      <Text style={[styles.stepNum, (active || done) && { color: '#fff' }]}>
                        {idx + 1}
                      </Text>
                    )}
                  </View>
                  <Text style={[styles.stepLabel, active && { color: COLORS.johorBlue, fontWeight: '800' }]}>
                    {t(`status_${stage}`)}
                  </Text>
                </View>
              );
            })}
          </View>
        </View>

        {/* Linked Master Duplicate Banner */}
        {complaint.parent_complaint && (
          <View style={styles.dupMasterCard}>
            <Ionicons name="link" size={16} color="#6D28D9" />
            <Text style={styles.dupMasterText}>
              {t('dup_master_banner', { no: complaint.parent_complaint.complaint_no })}
            </Text>
          </View>
        )}

        {/* AI Triage Insights */}
        {complaint.ai_triage?.reasoning && (
          <View style={styles.aiCard}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 6 }}>
              <Ionicons name="sparkles" size={16} color={COLORS.indigo} />
              <Text style={styles.aiHeading}>
                {t('ai_class_routing')} ({complaint.ai_triage.confidence ?? '--'}%)
              </Text>
            </View>
            <Text style={styles.aiReason}>{tAiReasoning(complaint.ai_triage.reasoning)}</Text>
          </View>
        )}

        {/* Particulars & Location */}
        <View style={styles.card}>
          <Text style={styles.sectionTitle}>{t('incident_details')}</Text>
          <Text style={styles.descText}>{complaint.description}</Text>

          <View style={styles.metaLine}>
            <Ionicons name="location" size={16} color={COLORS.johorRed} />
            <Text style={styles.metaText}>{complaint.location}</Text>
          </View>

          {complaint.attraction && (
            <View style={styles.metaLine}>
              <Ionicons name="business" size={16} color={COLORS.johorBlue} />
              <Text style={styles.metaText}>{tAttractionName(complaint.attraction.name)}</Text>
            </View>
          )}

          <TouchableOpacity
            style={styles.mapLinkBtn}
            onPress={() =>
              Linking.openURL(
                `https://maps.google.com/?q=${complaint.latitude},${complaint.longitude}`
              )
            }
          >
            <Ionicons name="navigate" size={15} color={COLORS.johorBlue} />
            <Text style={styles.mapLinkText}>
              {t('open_gps')} ({Number(complaint.latitude).toFixed(5)}, {Number(complaint.longitude).toFixed(5)})
            </Text>
          </TouchableOpacity>
        </View>

        {/* Assigned Council */}
        <View style={styles.card}>
          <Text style={styles.sectionTitle}>{t('assigned_council')}</Text>
          {complaint.authority ? (
            <View>
              <Text style={styles.councilName}>{complaint.authority.name}</Text>
              {complaint.authority.district && (
                <Text style={styles.councilDistrict}>
                  {t('district_suffix')}: {tDistrict(complaint.authority.district)}
                </Text>
              )}
              {complaint.authority.contact_info && (
                <Text style={styles.councilContact}>{tContactInfo(complaint.authority.contact_info)}</Text>
              )}
            </View>
          ) : (
            <Text style={styles.councilDistrict}>{t('pending_triage')}</Text>
          )}
        </View>

        {/* Before & After Restoration Photos */}
        {(() => {
          const allEv = complaint.evidence ?? [];
          const beforeEv = allEv.filter((e) => (e.stage ?? 'before') === 'before');
          const ownAfterEv = allEv.filter((e) => e.stage === 'after');
          const afterEv = ownAfterEv.length > 0 ? ownAfterEv : (complaint.parent_complaint?.after_evidence ?? []);
          const allPreviewItems: PreviewImageItem[] = [
            ...beforeEv.map((e) => ({ url: e.url, caption: e.caption, badge: t('before_label') })),
            ...afterEv.map((e) => ({ url: e.url, caption: e.caption, badge: t('after_label') })),
          ];
          return (
            <View style={styles.card}>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 }}>
                <Text style={[styles.sectionTitle, { marginBottom: 0 }]}>{t('before_after_title')}</Text>
                {afterEv.length > 0 && (
                  <View style={styles.verifiedBadge}>
                    <Ionicons name="checkmark-circle" size={12} color="#065F46" />
                    <Text style={styles.verifiedText}>{t('verified_badge')}</Text>
                  </View>
                )}
              </View>

              <Text style={styles.stageLabelRose}>{t('before_label')} ({beforeEv.length})</Text>
              {beforeEv.length > 0 ? (
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10, marginBottom: 12 }}>
                  {beforeEv.map((ev, idx) => (
                    <TouchableOpacity
                      key={ev.id}
                      activeOpacity={0.85}
                      onPress={() => setPreviewGallery({ items: allPreviewItems, index: idx })}
                    >
                      <Image source={{ uri: ev.url }} style={[styles.evidenceImg, { borderWidth: 1.5, borderColor: '#FECDD3' }]} />
                    </TouchableOpacity>
                  ))}
                </ScrollView>
              ) : (
                <Text style={[styles.councilDistrict, { marginBottom: 10 }]}>—</Text>
              )}

              <Text style={styles.stageLabelEmerald}>{t('after_label')} ({afterEv.length})</Text>
              {afterEv.length > 0 ? (
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
                  {afterEv.map((ev, idx) => (
                    <TouchableOpacity
                      key={ev.id}
                      style={{ width: 128 }}
                      activeOpacity={0.85}
                      onPress={() => setPreviewGallery({ items: allPreviewItems, index: beforeEv.length + idx })}
                    >
                      <Image source={{ uri: ev.url }} style={[styles.evidenceImg, { width: 128, borderWidth: 2, borderColor: '#6EE7B7' }]} />
                      {ev.caption && (
                        <Text style={styles.captionText} numberOfLines={2}>{ev.caption}</Text>
                      )}
                    </TouchableOpacity>
                  ))}
                </ScrollView>
              ) : (
                <View style={styles.noAfterBox}>
                  <Text style={styles.noAfterText}>{t('no_after')}</Text>
                </View>
              )}
            </View>
          );
        })()}

        {/* Audit Timeline */}
        {complaint.status_histories && complaint.status_histories.length > 0 && (
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>{t('audit_timeline')}</Text>
            <View style={{ gap: 12 }}>
              {complaint.status_histories.map((h) => (
                <View key={h.id} style={styles.historyItem}>
                  <View style={styles.historyTop}>
                    <Text style={styles.historyStatus}>{t(`status_${h.status}`)}</Text>
                    <Text style={styles.historyDate}>
                      {h.created_at ? new Date(h.created_at).toLocaleString() : ''}
                    </Text>
                  </View>
                  {h.remarks && <Text style={styles.historyRemarks}>{tSystemRemarks(h.remarks)}</Text>}
                  {h.translated_remarks && h.translated_remarks !== h.remarks && (
                    <View style={styles.translatedBox}>
                      <Text style={styles.translatedTag}>🌐 {t('ai_native_reply')}</Text>
                      <Text style={styles.translatedText}>{h.translated_remarks}</Text>
                    </View>
                  )}
                  {h.updated_by && (
                    <Text style={styles.historyUser}>{t('updated_by')}: {h.updated_by}</Text>
                  )}
                </View>
              ))}
            </View>
          </View>
        )}
      </ScrollView>

      <ImagePreviewModal
        visible={previewGallery !== null}
        images={previewGallery?.items ?? []}
        initialIndex={previewGallery?.index ?? 0}
        onClose={() => setPreviewGallery(null)}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: '#fff',
    paddingHorizontal: 16,
    paddingVertical: 14,
    borderBottomWidth: 1,
    borderColor: COLORS.border,
  },
  backBtn: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  backText: { fontSize: 14, fontWeight: '700', color: COLORS.text },
  headerRef: { fontSize: 15, fontWeight: '900', color: COLORS.johorBlue },
  content: { padding: 16, gap: 14, paddingBottom: 32 },
  card: {
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  badgeRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 10 },
  categoryTitle: { fontSize: 17, fontWeight: '800', color: COLORS.text },
  dateText: { fontSize: 12, color: COLORS.textMuted, marginTop: 2 },
  stepper: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 18 },
  stepItem: { alignItems: 'center', flex: 1 },
  stepCircle: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: '#E2E8F0',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 4,
  },
  stepNum: { fontSize: 12, fontWeight: '800', color: '#475569' },
  stepLabel: { fontSize: 10, color: COLORS.textSecondary, textAlign: 'center' },
  aiCard: {
    backgroundColor: COLORS.indigoLight,
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: '#C7D2FE',
  },
  aiHeading: { fontSize: 12, fontWeight: '800', color: COLORS.indigo },
  aiReason: { fontSize: 12, color: '#334155', lineHeight: 18 },
  sectionTitle: {
    fontSize: 12,
    fontWeight: '800',
    textTransform: 'uppercase',
    color: COLORS.johorBlue,
    marginBottom: 8,
    letterSpacing: 0.5,
  },
  descText: { fontSize: 13, color: '#334155', lineHeight: 20, marginBottom: 12 },
  metaLine: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 6 },
  metaText: { fontSize: 12, fontWeight: '600', color: COLORS.text, flex: 1 },
  mapLinkBtn: {
    marginTop: 12,
    backgroundColor: '#EFF6FF',
    paddingVertical: 10,
    paddingHorizontal: 12,
    borderRadius: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  mapLinkText: { fontSize: 12, fontWeight: '800', color: COLORS.johorBlue },
  councilName: { fontSize: 14, fontWeight: '800', color: COLORS.text },
  councilDistrict: { fontSize: 12, color: COLORS.textSecondary, marginTop: 2 },
  councilContact: { fontSize: 11, color: '#475569', marginTop: 8, lineHeight: 17 },
  evidenceImg: { width: 120, height: 120, borderRadius: 14, backgroundColor: '#E2E8F0' },
  historyItem: {
    backgroundColor: '#F8FAFC',
    padding: 12,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  historyTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  historyStatus: { fontSize: 13, fontWeight: '800', color: COLORS.text },
  historyDate: { fontSize: 10, color: COLORS.textMuted },
  historyRemarks: { fontSize: 12, color: '#475569', marginTop: 4, lineHeight: 17 },
  historyUser: { fontSize: 10, color: COLORS.textMuted, marginTop: 4 },
  slaChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#DC2626',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  slaChipText: { color: '#fff', fontSize: 10, fontWeight: '900' },
  dupMasterCard: {
    backgroundColor: '#F5F3FF',
    borderWidth: 1,
    borderColor: '#DDD6FE',
    borderRadius: 16,
    padding: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  dupMasterText: { flex: 1, fontSize: 12, fontWeight: '700', color: '#4C1D95', lineHeight: 17 },
  verifiedBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#ECFDF5',
    borderWidth: 1,
    borderColor: '#A7F3D0',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
  },
  verifiedText: { fontSize: 10, fontWeight: '800', color: '#065F46' },
  stageLabelRose: { fontSize: 11, fontWeight: '800', color: '#BE123C', marginBottom: 6 },
  stageLabelEmerald: { fontSize: 11, fontWeight: '800', color: '#047857', marginBottom: 6 },
  captionText: { fontSize: 10, color: '#065F46', fontWeight: '700', marginTop: 4 },
  noAfterBox: {
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderStyle: 'dashed',
    borderColor: '#CBD5E1',
    borderRadius: 12,
    padding: 12,
    alignItems: 'center',
  },
  noAfterText: { fontSize: 11, color: COLORS.textMuted, textAlign: 'center' },
  translatedBox: {
    marginTop: 8,
    backgroundColor: '#EEF2FF',
    borderWidth: 1,
    borderColor: '#C7D2FE',
    borderRadius: 10,
    padding: 9,
  },
  translatedTag: { fontSize: 10, fontWeight: '800', color: COLORS.indigo, marginBottom: 2 },
  translatedText: { fontSize: 12, color: '#1E1B4B', lineHeight: 17 },
});
