import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import React, { useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  Linking,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { ImagePreviewModal, type PreviewImageItem } from '../../components/ImagePreviewModal';
import { PriorityBadge, StatusBadge } from '../../components/StatusBadge';
import { useAuth } from '../../context/AuthContext';
import { useLocale } from '../../context/LocaleContext';
import { api } from '../../services/api';
import { COLORS } from '../../theme/colors';
import type { Complaint } from '../../types';
import { compressEvidenceImage } from '../../utils/imageCompress';

interface Props {
  complaintId: number;
  initialComplaint?: Complaint;
  onBack: () => void;
}

const STATUSES = ['Pending', 'Under Review', 'In Progress', 'Resolved'] as const;

export function AdminComplaintDetailScreen({ complaintId, initialComplaint, onBack }: Props) {
  const scrollRef = useRef<React.ComponentRef<typeof ScrollView>>(null);
  const assignCardY = useRef(0);
  const statusCardY = useRef(0);
  const scrollToY = (y: number) => {
    setTimeout(() => scrollRef.current?.scrollTo({ y: Math.max(0, y), animated: true }), 180);
  };

  const { meta } = useAuth();
  const { t, tCategory, tAiReasoning, tSystemRemarks } = useLocale();
  const [complaint, setComplaint] = useState<Complaint | null>(initialComplaint ?? null);
  const [loading, setLoading] = useState(true);

  const [selectedAuthorityId, setSelectedAuthorityId] = useState<number | null>(
    initialComplaint?.authority?.id ?? null
  );
  const [assignRemarks, setAssignRemarks] = useState('');

  const [selectedStatus, setSelectedStatus] = useState<string>(
    initialComplaint?.status ?? 'Pending'
  );
  const [statusRemarks, setStatusRemarks] = useState('');
  const [resolutionCaption, setResolutionCaption] = useState('');
  const [afterImages, setAfterImages] = useState<Array<{ uri: string; name: string; type: string }>>([]);
  const [previewGallery, setPreviewGallery] = useState<{ items: PreviewImageItem[]; index: number } | null>(null);

  const [busy, setBusy] = useState(false);

  const loadDetail = async () => {
    setLoading(true);
    try {
      const res = await api.admin.getComplaint(complaintId);
      setComplaint(res.data);
      setSelectedAuthorityId(res.data.authority?.id ?? null);
      setSelectedStatus(res.data.status);
    } catch {
      // Keep fallback
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadDetail();
  }, [complaintId]);

  const handleAiTriage = async (apply: boolean) => {
    setBusy(true);
    try {
      const res = await api.admin.runAiTriage(complaintId, apply);
      setComplaint(res.data);
      setSelectedAuthorityId(res.data.authority?.id ?? null);
      setSelectedStatus(res.data.status);
      Alert.alert('AI Triage', res.message);
    } catch (err: unknown) {
      Alert.alert('AI Error', err instanceof Error ? err.message : 'Unable to run AI.');
    } finally {
      setBusy(false);
    }
  };

  const handleAssign = async () => {
    if (!selectedAuthorityId) {
      Alert.alert('Select Council', 'Please select a municipal council first.');
      return;
    }
    setBusy(true);
    try {
      const res = await api.admin.assignAuthority(complaintId, {
        authority_id: selectedAuthorityId,
        remarks: assignRemarks.trim() || undefined,
      });
      setComplaint(res.data);
      setSelectedStatus(res.data.status);
      setAssignRemarks('');
      Alert.alert('Assigned', res.message);
    } catch (err: unknown) {
      Alert.alert('Assign Failed', err instanceof Error ? err.message : 'Error assigning council.');
    } finally {
      setBusy(false);
    }
  };

  const pickAfterPhoto = async (useCamera: boolean) => {
    if (afterImages.length >= 5) {
      Alert.alert('Limit Reached', 'Maximum 5 restoration photos allowed.');
      return;
    }
    const perm = useCamera
      ? await ImagePicker.requestCameraPermissionsAsync()
      : await ImagePicker.requestMediaLibraryPermissionsAsync();

    if (!perm.granted) {
      Alert.alert('Permission Required', 'Allow camera/gallery access.');
      return;
    }
    const res = useCamera
      ? await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 0.75 })
      : await ImagePicker.launchImageLibraryAsync({
          mediaTypes: ['images'],
          allowsMultipleSelection: true,
          selectionLimit: 5 - afterImages.length,
          quality: 0.75,
        });

    if (!res.canceled && res.assets.length > 0) {
      const slice = res.assets.slice(0, 5 - afterImages.length);
      const compressed = await Promise.all(
        slice.map((a, idx) => compressEvidenceImage(a, `after_${idx}`))
      );
      setAfterImages((prev) => [...prev, ...compressed]);
    }
  };

  const handleUpdateStatus = async () => {
    if (statusRemarks.trim().length < 5) {
      Alert.alert('Remarks Required', 'Please enter official remarks (at least 5 characters).');
      return;
    }
    setBusy(true);
    try {
      const res = await api.admin.updateStatus(complaintId, {
        status: selectedStatus,
        remarks: statusRemarks.trim(),
        resolution_caption: resolutionCaption.trim() || undefined,
        after_images: afterImages.length > 0 ? afterImages : undefined,
      });
      setComplaint(res.data);
      setStatusRemarks('');
      setResolutionCaption('');
      setAfterImages([]);
      Alert.alert('Status Updated', res.message);
    } catch (err: unknown) {
      Alert.alert('Update Failed', err instanceof Error ? err.message : 'Error updating status.');
    } finally {
      setBusy(false);
    }
  };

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

  return (
    <View style={styles.container}>
      <View style={styles.topBar}>
        <TouchableOpacity onPress={onBack} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={20} color={COLORS.text} />
          <Text style={styles.backText}>{t('back')}</Text>
        </TouchableOpacity>
        <Text style={styles.headerRef}>{complaint.complaint_no}</Text>
        <View style={{ width: 50 }} />
      </View>

      <ScrollView
        ref={scrollRef}
        contentContainerStyle={styles.content}
        keyboardShouldPersistTaps="handled"
        keyboardDismissMode="on-drag"
      >
        {/* Status & Submitter Card */}
        <View style={styles.card}>
          <View style={styles.badgeRow}>
            <StatusBadge status={complaint.status} label={complaint.status_label} />
            <PriorityBadge priority={complaint.ai_triage?.priority} />
            {complaint.sla?.is_overdue ? (
              <View style={styles.slaBreachPill}>
                <Text style={styles.slaBreachText}>
                  {t('sla_breached_msg', {
                    hours: complaint.sla.overdue_hours,
                    target: complaint.sla.target_hours ?? 24,
                  })}
                </Text>
              </View>
            ) : complaint.sla?.target_hours && complaint.status !== 'Resolved' ? (
              <View style={styles.slaOkPill}>
                <Text style={styles.slaOkText}>
                  {t('sla_within_msg', {
                    hours: Math.max(0, complaint.sla.remaining_hours ?? 0),
                    target: complaint.sla.target_hours,
                  })}
                </Text>
              </View>
            ) : null}
          </View>
          <Text style={styles.catTitle}>{tCategory(complaint.category?.name)}</Text>
          <Text style={styles.subText}>
            {t('submitted_by')}: {complaint.user?.name || 'Citizen'} ({complaint.user?.email || ''})
          </Text>
          <Text style={styles.descText}>{complaint.description}</Text>

          {complaint.translated_description_ms && complaint.source_language !== 'ms' && (
            <View style={styles.msTranslationBox}>
              <Text style={styles.msTranslationLabel}>🌐 {t('ai_ms_translation')}</Text>
              <Text style={styles.msTranslationText}>{complaint.translated_description_ms}</Text>
            </View>
          )}

          {complaint.parent_complaint && (
            <View style={styles.clusterBox}>
              <Text style={styles.clusterText}>
                🔗 {t('dup_master_banner', { no: complaint.parent_complaint.complaint_no })}
              </Text>
            </View>
          )}

          {complaint.duplicates && complaint.duplicates.length > 0 && (
            <View style={styles.clusterBox}>
              <Text style={styles.clusterText}>
                🧩 {t('clustered_dups', { count: complaint.duplicates.length })}{' '}
                {complaint.duplicates.map((d) => d.complaint_no).join(', ')}
              </Text>
            </View>
          )}

          <TouchableOpacity
            style={styles.mapBtn}
            onPress={() =>
              Linking.openURL(
                `https://maps.google.com/?q=${complaint.latitude},${complaint.longitude}`
              )
            }
          >
            <Ionicons name="navigate" size={15} color={COLORS.johorBlue} />
            <Text style={styles.mapBtnText}>
              {complaint.location} ({Number(complaint.latitude).toFixed(4)}, {Number(complaint.longitude).toFixed(4)})
            </Text>
          </TouchableOpacity>
        </View>

        {/* Before & After Evidence Photos */}
        {(() => {
          const allEv = complaint.evidence ?? [];
          const beforeEv = allEv.filter((e) => (e.stage ?? 'before') === 'before');
          const afterEv = allEv.filter((e) => e.stage === 'after');
          const allPreviewItems: PreviewImageItem[] = [
            ...beforeEv.map((e) => ({ url: e.url, caption: e.caption, badge: t('before_label') })),
            ...afterEv.map((e) => ({ url: e.url, caption: e.caption, badge: t('after_label') })),
          ];
          return (
            <View style={styles.card}>
              <Text style={styles.sectionTitle}>{t('before_after_title')}</Text>
              <Text style={styles.stageRoseLabel}>{t('before_label')} ({beforeEv.length})</Text>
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
                <Text style={[styles.subText, { marginBottom: 10 }]}>—</Text>
              )}

              <Text style={styles.stageEmeraldLabel}>{t('after_label')} ({afterEv.length})</Text>
              {afterEv.length > 0 ? (
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
                  {afterEv.map((ev, idx) => (
                    <TouchableOpacity
                      key={ev.id}
                      style={{ width: 118 }}
                      activeOpacity={0.85}
                      onPress={() => setPreviewGallery({ items: allPreviewItems, index: beforeEv.length + idx })}
                    >
                      <Image source={{ uri: ev.url }} style={[styles.evidenceImg, { width: 118, borderWidth: 2, borderColor: '#6EE7B7' }]} />
                      {ev.caption && (
                        <Text style={{ fontSize: 10, color: '#065F46', fontWeight: '700', marginTop: 3 }} numberOfLines={2}>
                          {ev.caption}
                        </Text>
                      )}
                    </TouchableOpacity>
                  ))}
                </ScrollView>
              ) : (
                <Text style={styles.subText}>{t('no_after')}</Text>
              )}
            </View>
          );
        })()}

        {/* AI Smart Triage & Routing Card */}
        <View style={styles.aiCard}>
          <View style={styles.rowBetween}>
            <Text style={styles.aiTitle}>{t('admin_ai_card_title')}</Text>
            <Text style={styles.aiConf}>
              {complaint.ai_triage?.confidence ? `${complaint.ai_triage.confidence}%` : t('untriaged')}
            </Text>
          </View>

          {complaint.ai_triage?.triaged_at && (
            <>
              <Text style={styles.aiMeta}>
                {t('suggested_cat')}: <Text style={styles.bold}>{tCategory(complaint.ai_triage.suggested_category) || 'N/A'}</Text>
              </Text>
              <Text style={styles.aiMeta}>
                {t('suggested_council')}: <Text style={styles.bold}>{complaint.ai_triage.suggested_authority || 'N/A'}</Text>
              </Text>
              {complaint.ai_triage.reasoning && (
                <Text style={styles.aiReason}>{tAiReasoning(complaint.ai_triage.reasoning)}</Text>
              )}
            </>
          )}

          <View style={styles.aiBtns}>
            <TouchableOpacity
              style={styles.aiRefreshBtn}
              onPress={() => handleAiTriage(false)}
              disabled={busy}
            >
              <Text style={styles.aiRefreshText}>{t('refresh_ai')}</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.aiApplyBtn}
              onPress={() => handleAiTriage(true)}
              disabled={busy}
            >
              <Text style={styles.aiApplyText}>{t('apply_route_ai')}</Text>
            </TouchableOpacity>
          </View>
        </View>

        {/* 1. Assign Municipal Council */}
        <View style={styles.card} onLayout={(e) => { assignCardY.current = e.nativeEvent.layout.y; }}>
          <Text style={styles.sectionTitle}>{t('admin_assign_title')}</Text>
          <Text style={styles.subText}>
            {t('current_label')}: {complaint.authority?.name || t('unassigned')}
          </Text>

          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, marginTop: 8 }}>
            {meta?.authorities.map((auth) => (
              <TouchableOpacity
                key={auth.id}
                style={[
                  styles.optionPill,
                  selectedAuthorityId === auth.id && styles.optionPillActive,
                ]}
                onPress={() => setSelectedAuthorityId(auth.id)}
              >
                <Text
                  style={[
                    styles.optionText,
                    selectedAuthorityId === auth.id && styles.optionTextActive,
                  ]}
                >
                  {auth.authority_name}
                </Text>
              </TouchableOpacity>
            ))}
          </ScrollView>

          <TextInput
            style={styles.input}
            placeholder={t('assign_notes_ph')}
            placeholderTextColor={COLORS.textMuted}
            value={assignRemarks}
            onChangeText={setAssignRemarks}
            onFocus={() => scrollToY(assignCardY.current + 60)}
          />

          <TouchableOpacity style={styles.blueBtn} onPress={handleAssign} disabled={busy}>
            <Text style={styles.btnText}>{t('admin_assign_btn')}</Text>
          </TouchableOpacity>
        </View>

        {/* 2. Update Status & Remarks */}
        <View style={styles.card} onLayout={(e) => { statusCardY.current = e.nativeEvent.layout.y; }}>
          <Text style={styles.sectionTitle}>{t('admin_status_title')}</Text>

          <View style={styles.statusRow}>
            {STATUSES.map((st) => (
              <TouchableOpacity
                key={st}
                style={[styles.statusPill, selectedStatus === st && styles.statusPillActive]}
                onPress={() => setSelectedStatus(st)}
              >
                <Text style={[styles.statusText, selectedStatus === st && styles.optionTextActive]}>
                  {t(`status_${st}`)}
                </Text>
              </TouchableOpacity>
            ))}
          </View>

          <TextInput
            style={styles.textarea}
            multiline
            numberOfLines={3}
            placeholder={t('status_remarks_ph')}
            placeholderTextColor={COLORS.textMuted}
            value={statusRemarks}
            onChangeText={setStatusRemarks}
            onFocus={() => scrollToY(statusCardY.current + 20)}
            textAlignVertical="top"
          />

          {/* After-Restoration Proof Upload */}
          <View style={styles.afterUploadBox}>
            <Text style={styles.afterUploadTitle}>
              📸 {t('after_label')} ({afterImages.length}/5)
            </Text>
            <View style={{ flexDirection: 'row', gap: 8 }}>
              <TouchableOpacity style={styles.afterPickBtn} onPress={() => pickAfterPhoto(true)}>
                <Ionicons name="camera" size={14} color="#065F46" />
                <Text style={styles.afterPickText}>{t('chat_camera')}</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.afterPickBtn} onPress={() => pickAfterPhoto(false)}>
                <Ionicons name="images" size={14} color="#065F46" />
                <Text style={styles.afterPickText}>{t('chat_gallery')}</Text>
              </TouchableOpacity>
            </View>
            {afterImages.length > 0 && (
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
                {afterImages.map((img, i) => (
                  <View key={i} style={{ position: 'relative' }}>
                    <Image source={{ uri: img.uri }} style={{ width: 64, height: 64, borderRadius: 10 }} />
                    <TouchableOpacity
                      style={styles.removeAfterBtn}
                      onPress={() => setAfterImages((prev) => prev.filter((_, idx) => idx !== i))}
                    >
                      <Ionicons name="close" size={11} color="#fff" />
                    </TouchableOpacity>
                  </View>
                ))}
              </ScrollView>
            )}
            <TextInput
              style={styles.afterCaptionInput}
              placeholder={t('after_caption_ph')}
              placeholderTextColor={COLORS.textMuted}
              value={resolutionCaption}
              onChangeText={setResolutionCaption}
              onFocus={() => scrollToY(statusCardY.current + 210)}
            />
          </View>

          <TouchableOpacity style={styles.redBtn} onPress={handleUpdateStatus} disabled={busy}>
            <Text style={styles.btnText}>{t('admin_status_btn')}</Text>
          </TouchableOpacity>
        </View>

        {/* Audit History */}
        {complaint.status_histories && complaint.status_histories.length > 0 && (
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>{t('audit_timeline')}</Text>
            <View style={{ gap: 10 }}>
              {complaint.status_histories.map((h) => (
                <View key={h.id} style={styles.historyBox}>
                  <View style={styles.rowBetween}>
                    <Text style={styles.bold}>{t(`status_${h.status}`)}</Text>
                    <Text style={styles.smallDate}>
                      {h.created_at ? new Date(h.created_at).toLocaleString() : ''}
                    </Text>
                  </View>
                  {h.remarks && <Text style={styles.historyRemarks}>{tSystemRemarks(h.remarks)}</Text>}
                  {h.updated_by && (
                    <Text style={styles.smallDate}>{t('updated_by')}: {h.updated_by}</Text>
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
  content: { padding: 16, gap: 14, paddingBottom: 36 },
  card: { backgroundColor: '#fff', borderRadius: 20, padding: 16, borderWidth: 1, borderColor: COLORS.border },
  badgeRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 8 },
  catTitle: { fontSize: 17, fontWeight: '800', color: COLORS.text },
  subText: { fontSize: 12, color: COLORS.textSecondary, marginTop: 2 },
  descText: { fontSize: 13, color: '#334155', lineHeight: 19, marginTop: 10 },
  mapBtn: {
    marginTop: 12,
    backgroundColor: '#EFF6FF',
    padding: 10,
    borderRadius: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  mapBtnText: { fontSize: 12, fontWeight: '700', color: COLORS.johorBlue, flex: 1 },
  sectionTitle: { fontSize: 12, fontWeight: '800', color: COLORS.johorBlue, textTransform: 'uppercase', marginBottom: 8 },
  evidenceImg: { width: 110, height: 110, borderRadius: 12, backgroundColor: '#E2E8F0' },
  aiCard: { backgroundColor: COLORS.indigoLight, borderRadius: 20, padding: 16, borderWidth: 1, borderColor: '#C7D2FE', gap: 6 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  aiTitle: { fontSize: 13, fontWeight: '900', color: COLORS.indigo },
  aiConf: { fontSize: 12, fontWeight: '800', color: COLORS.indigo },
  aiMeta: { fontSize: 12, color: COLORS.textSecondary },
  bold: { fontWeight: '800', color: COLORS.text },
  aiReason: { fontSize: 11, color: '#334155', lineHeight: 16, marginTop: 2 },
  aiBtns: { flexDirection: 'row', gap: 8, marginTop: 6 },
  aiRefreshBtn: { flex: 1, backgroundColor: '#fff', borderWidth: 1, borderColor: '#A5B4FC', paddingVertical: 10, borderRadius: 10, alignItems: 'center' },
  aiRefreshText: { fontSize: 12, fontWeight: '800', color: COLORS.indigo },
  aiApplyBtn: { flex: 1, backgroundColor: COLORS.indigo, paddingVertical: 10, borderRadius: 10, alignItems: 'center' },
  aiApplyText: { fontSize: 12, fontWeight: '800', color: '#fff' },
  optionPill: { paddingHorizontal: 12, paddingVertical: 8, borderRadius: 12, backgroundColor: '#F1F5F9', borderWidth: 1, borderColor: COLORS.border },
  optionPillActive: { backgroundColor: COLORS.johorBlue, borderColor: COLORS.johorBlue },
  optionText: { fontSize: 11, fontWeight: '700', color: COLORS.text },
  optionTextActive: { color: '#fff' },
  input: { marginTop: 10, backgroundColor: '#F8FAFC', borderWidth: 1, borderColor: '#CBD5E1', borderRadius: 12, paddingHorizontal: 12, paddingVertical: 9, fontSize: 12 },
  textarea: { marginTop: 10, backgroundColor: '#F8FAFC', borderWidth: 1, borderColor: '#CBD5E1', borderRadius: 12, padding: 10, minHeight: 80, fontSize: 12 },
  blueBtn: { marginTop: 10, backgroundColor: COLORS.johorBlue, paddingVertical: 12, borderRadius: 12, alignItems: 'center' },
  redBtn: { marginTop: 10, backgroundColor: COLORS.johorRed, paddingVertical: 12, borderRadius: 12, alignItems: 'center' },
  btnText: { color: '#fff', fontSize: 13, fontWeight: '800' },
  statusRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  statusPill: { paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999, backgroundColor: '#F1F5F9', borderWidth: 1, borderColor: COLORS.border },
  statusPillActive: { backgroundColor: COLORS.johorRed, borderColor: COLORS.johorRed },
  statusText: { fontSize: 11, fontWeight: '700', color: COLORS.text },
  historyBox: { backgroundColor: '#F8FAFC', padding: 10, borderRadius: 12, borderWidth: 1, borderColor: '#E2E8F0' },
  historyRemarks: { fontSize: 12, color: '#334155', marginTop: 4 },
  smallDate: { fontSize: 10, color: COLORS.textMuted },
  slaBreachPill: { backgroundColor: '#DC2626', borderRadius: 999, paddingHorizontal: 9, paddingVertical: 3 },
  slaBreachText: { color: '#fff', fontSize: 10, fontWeight: '900' },
  slaOkPill: { backgroundColor: '#ECFDF5', borderWidth: 1, borderColor: '#A7F3D0', borderRadius: 999, paddingHorizontal: 9, paddingVertical: 3 },
  slaOkText: { color: '#047857', fontSize: 10, fontWeight: '800' },
  msTranslationBox: {
    marginTop: 10,
    backgroundColor: '#ECFDF5',
    borderWidth: 1,
    borderColor: '#A7F3D0',
    borderRadius: 12,
    padding: 10,
  },
  msTranslationLabel: { fontSize: 10, fontWeight: '900', color: '#065F46', marginBottom: 3 },
  msTranslationText: { fontSize: 12, color: '#064E3B', lineHeight: 17 },
  clusterBox: {
    marginTop: 8,
    backgroundColor: '#F5F3FF',
    borderWidth: 1,
    borderColor: '#DDD6FE',
    borderRadius: 10,
    padding: 9,
  },
  clusterText: { fontSize: 11, fontWeight: '700', color: '#5B21B6' },
  stageRoseLabel: { fontSize: 11, fontWeight: '800', color: '#BE123C', marginBottom: 6 },
  stageEmeraldLabel: { fontSize: 11, fontWeight: '800', color: '#047857', marginBottom: 6 },
  afterUploadBox: {
    marginTop: 10,
    backgroundColor: '#ECFDF5',
    borderWidth: 1,
    borderColor: '#A7F3D0',
    borderRadius: 14,
    padding: 11,
    gap: 8,
  },
  afterUploadTitle: { fontSize: 11, fontWeight: '900', color: '#065F46' },
  afterPickBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    backgroundColor: '#fff',
    borderWidth: 1,
    borderColor: '#6EE7B7',
    borderRadius: 10,
    paddingVertical: 8,
  },
  afterPickText: { fontSize: 11, fontWeight: '800', color: '#065F46' },
  removeAfterBtn: {
    position: 'absolute',
    top: -5,
    right: -5,
    backgroundColor: COLORS.johorRed,
    width: 18,
    height: 18,
    borderRadius: 9,
    alignItems: 'center',
    justifyContent: 'center',
  },
  afterCaptionInput: {
    backgroundColor: '#fff',
    borderWidth: 1,
    borderColor: '#A7F3D0',
    borderRadius: 10,
    paddingHorizontal: 10,
    paddingVertical: 7,
    fontSize: 11.5,
  },
});
