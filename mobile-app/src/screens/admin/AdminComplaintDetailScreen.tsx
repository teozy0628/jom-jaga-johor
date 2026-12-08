import { Ionicons } from '@expo/vector-icons';
import React, { useEffect, useState } from 'react';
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
import { PriorityBadge, StatusBadge } from '../../components/StatusBadge';
import { useAuth } from '../../context/AuthContext';
import { api } from '../../services/api';
import { COLORS } from '../../theme/colors';
import type { Complaint } from '../../types';

interface Props {
  complaintId: number;
  initialComplaint?: Complaint;
  onBack: () => void;
}

const STATUSES = ['Pending', 'Under Review', 'In Progress', 'Resolved'] as const;

export function AdminComplaintDetailScreen({ complaintId, initialComplaint, onBack }: Props) {
  const { meta } = useAuth();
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
      });
      setComplaint(res.data);
      setStatusRemarks('');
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
        <Text>Unable to load complaint.</Text>
        <TouchableOpacity onPress={onBack} style={{ marginTop: 12 }}>
          <Text style={{ color: COLORS.johorBlue, fontWeight: '700' }}>← Back</Text>
        </TouchableOpacity>
      </View>
    );
  }

  return (
    <View style={styles.container}>
      <View style={styles.topBar}>
        <TouchableOpacity onPress={onBack} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={20} color={COLORS.text} />
          <Text style={styles.backText}>Back</Text>
        </TouchableOpacity>
        <Text style={styles.headerRef}>{complaint.complaint_no}</Text>
        <View style={{ width: 50 }} />
      </View>

      <ScrollView contentContainerStyle={styles.content}>
        {/* Status & Submitter Card */}
        <View style={styles.card}>
          <View style={styles.badgeRow}>
            <StatusBadge status={complaint.status} label={complaint.status_label} />
            <PriorityBadge priority={complaint.ai_triage?.priority} />
          </View>
          <Text style={styles.catTitle}>{complaint.category?.name}</Text>
          <Text style={styles.subText}>
            Submitted by: {complaint.user?.name || 'Citizen'} ({complaint.user?.email || ''})
          </Text>
          <Text style={styles.descText}>{complaint.description}</Text>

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

        {/* Evidence Photos */}
        {complaint.evidence && complaint.evidence.length > 0 && (
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Evidence Photos ({complaint.evidence.length})</Text>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
              {complaint.evidence.map((ev) => (
                <Image key={ev.id} source={{ uri: ev.url }} style={styles.evidenceImg} />
              ))}
            </ScrollView>
          </View>
        )}

        {/* AI Smart Triage & Routing Card */}
        <View style={styles.aiCard}>
          <View style={styles.rowBetween}>
            <Text style={styles.aiTitle}>🤖 AI Smart Triage & Routing</Text>
            <Text style={styles.aiConf}>
              {complaint.ai_triage?.confidence ? `${complaint.ai_triage.confidence}%` : 'Untriaged'}
            </Text>
          </View>

          {complaint.ai_triage?.triaged_at && (
            <>
              <Text style={styles.aiMeta}>
                Suggested Category: <Text style={styles.bold}>{complaint.ai_triage.suggested_category || 'N/A'}</Text>
              </Text>
              <Text style={styles.aiMeta}>
                Suggested Council: <Text style={styles.bold}>{complaint.ai_triage.suggested_authority || 'N/A'}</Text>
              </Text>
              {complaint.ai_triage.reasoning && (
                <Text style={styles.aiReason}>{complaint.ai_triage.reasoning}</Text>
              )}
            </>
          )}

          <View style={styles.aiBtns}>
            <TouchableOpacity
              style={styles.aiRefreshBtn}
              onPress={() => handleAiTriage(false)}
              disabled={busy}
            >
              <Text style={styles.aiRefreshText}>Refresh AI</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.aiApplyBtn}
              onPress={() => handleAiTriage(true)}
              disabled={busy}
            >
              <Text style={styles.aiApplyText}>Apply & Route</Text>
            </TouchableOpacity>
          </View>
        </View>

        {/* 1. Assign Municipal Council */}
        <View style={styles.card}>
          <Text style={styles.sectionTitle}>1. Assign Council Jurisdiction (PBT)</Text>
          <Text style={styles.subText}>
            Current: {complaint.authority?.name || 'Unassigned'}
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
            placeholder="Assignment notes (optional)..."
            value={assignRemarks}
            onChangeText={setAssignRemarks}
          />

          <TouchableOpacity style={styles.blueBtn} onPress={handleAssign} disabled={busy}>
            <Text style={styles.btnText}>Confirm Assignment</Text>
          </TouchableOpacity>
        </View>

        {/* 2. Update Status & Remarks */}
        <View style={styles.card}>
          <Text style={styles.sectionTitle}>2. Update Status & Notify Citizen</Text>

          <View style={styles.statusRow}>
            {STATUSES.map((st) => (
              <TouchableOpacity
                key={st}
                style={[styles.statusPill, selectedStatus === st && styles.statusPillActive]}
                onPress={() => setSelectedStatus(st)}
              >
                <Text style={[styles.statusText, selectedStatus === st && styles.optionTextActive]}>
                  {st}
                </Text>
              </TouchableOpacity>
            ))}
          </View>

          <TextInput
            style={styles.textarea}
            multiline
            numberOfLines={3}
            placeholder="Official action remarks (min 5 chars, sent to citizen)..."
            value={statusRemarks}
            onChangeText={setStatusRemarks}
            textAlignVertical="top"
          />

          <TouchableOpacity style={styles.redBtn} onPress={handleUpdateStatus} disabled={busy}>
            <Text style={styles.btnText}>Update Status & Notify User</Text>
          </TouchableOpacity>
        </View>

        {/* Audit History */}
        {complaint.status_histories && complaint.status_histories.length > 0 && (
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Audit Trail</Text>
            <View style={{ gap: 10 }}>
              {complaint.status_histories.map((h) => (
                <View key={h.id} style={styles.historyBox}>
                  <View style={styles.rowBetween}>
                    <Text style={styles.bold}>{h.status}</Text>
                    <Text style={styles.smallDate}>
                      {h.created_at ? new Date(h.created_at).toLocaleString() : ''}
                    </Text>
                  </View>
                  {h.remarks && <Text style={styles.historyRemarks}>{h.remarks}</Text>}
                  {h.updated_by && <Text style={styles.smallDate}>By: {h.updated_by}</Text>}
                </View>
              ))}
            </View>
          </View>
        )}
      </ScrollView>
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
});
