import { Ionicons } from '@expo/vector-icons';
import React, { useMemo, useState } from 'react';
import { StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { useLocale } from '../context/LocaleContext';
import { COLORS } from '../theme/colors';
import type { AdminDashboardData } from '../types';

type MapPoint = NonNullable<AdminDashboardData['map_complaints']>[number];

interface Props {
  points: MapPoint[];
  onSelectComplaintId: (id: number) => void;
}

const JOHOR_BOUNDS = {
  minLat: 1.22,
  maxLat: 2.65,
  minLng: 102.45,
  maxLng: 104.35,
};

const DISTRICT_LABELS = [
  { name: 'Segamat', lat: 2.51, lng: 102.81 },
  { name: 'Muar', lat: 2.04, lng: 102.57 },
  { name: 'Batu Pahat', lat: 1.85, lng: 102.93 },
  { name: 'Kluang', lat: 2.03, lng: 103.32 },
  { name: 'Mersing', lat: 2.43, lng: 103.84 },
  { name: 'Kota Tinggi', lat: 1.74, lng: 103.95 },
  { name: 'Pontian', lat: 1.48, lng: 103.39 },
  { name: 'Johor Bahru', lat: 1.47, lng: 103.76 },
];

const STATUS_COLORS: Record<string, string> = {
  Pending: '#F59E0B',
  'Under Review': '#0EA5E9',
  'In Progress': '#6366F1',
  Resolved: '#10B981',
};

function projectToPercent(lat: number, lng: number) {
  const clampedLat = Math.max(JOHOR_BOUNDS.minLat, Math.min(JOHOR_BOUNDS.maxLat, lat));
  const clampedLng = Math.max(JOHOR_BOUNDS.minLng, Math.min(JOHOR_BOUNDS.maxLng, lng));

  const x = ((clampedLng - JOHOR_BOUNDS.minLng) / (JOHOR_BOUNDS.maxLng - JOHOR_BOUNDS.minLng)) * 86 + 7;
  const y = (1 - (clampedLat - JOHOR_BOUNDS.minLat) / (JOHOR_BOUNDS.maxLat - JOHOR_BOUNDS.minLat)) * 82 + 9;

  return { leftPct: x, topPct: y };
}

export function JohorHotspotMapCard({ points, onSelectComplaintId }: Props) {
  const { t } = useLocale();
  const [filter, setFilter] = useState<'open' | 'all' | 'overdue'>('open');
  const [mode, setMode] = useState<'cluster' | 'heat'>('cluster');
  const [selectedPoint, setSelectedPoint] = useState<MapPoint | null>(null);

  const filteredPoints = useMemo(() => {
    return points.filter((p) => {
      if (filter === 'open') return p.status !== 'Resolved';
      if (filter === 'overdue') return p.is_sla_overdue;
      return true;
    });
  }, [points, filter]);

  return (
    <View style={styles.card}>
      <View style={styles.headerRow}>
        <View style={{ flex: 1 }}>
          <Text style={styles.title}>{t('gis_title')}</Text>
          <Text style={styles.sub}>{t('gis_sub')}</Text>
        </View>
        <View style={styles.countBadge}>
          <Text style={styles.countText}>{filteredPoints.length} pts</Text>
        </View>
      </View>

      {/* Filter & Layer Mode Controls */}
      <View style={styles.controlsRow}>
        <View style={styles.segGroup}>
          {(['open', 'all', 'overdue'] as const).map((key) => (
            <TouchableOpacity
              key={key}
              onPress={() => {
                setFilter(key);
                setSelectedPoint(null);
              }}
              style={[styles.segBtn, filter === key && styles.segBtnActiveBlue]}
            >
              <Text style={[styles.segText, filter === key && { color: '#fff' }]}>
                {t(`gis_${key}`)}
              </Text>
            </TouchableOpacity>
          ))}
        </View>

        <View style={styles.segGroup}>
          <TouchableOpacity
            onPress={() => setMode('cluster')}
            style={[styles.segBtn, mode === 'cluster' && styles.segBtnActiveDark]}
          >
            <Text style={[styles.segText, mode === 'cluster' && { color: '#fff' }]}>
              {t('gis_cluster')}
            </Text>
          </TouchableOpacity>
          <TouchableOpacity
            onPress={() => setMode('heat')}
            style={[styles.segBtn, mode === 'heat' && styles.segBtnActiveDark]}
          >
            <Text style={[styles.segText, mode === 'heat' && { color: '#fff' }]}>
              {t('gis_heat')}
            </Text>
          </TouchableOpacity>
        </View>
      </View>

      {/* Johor Geospatial Canvas */}
      <View style={styles.mapCanvas}>
        {/* Latitude / Longitude Grid Lines */}
        <View style={[styles.gridLineH, { top: '25%' }]} />
        <View style={[styles.gridLineH, { top: '50%' }]} />
        <View style={[styles.gridLineH, { top: '75%' }]} />
        <View style={[styles.gridLineV, { left: '25%' }]} />
        <View style={[styles.gridLineV, { left: '50%' }]} />
        <View style={[styles.gridLineV, { left: '75%' }]} />

        {/* District Anchor Labels */}
        {DISTRICT_LABELS.map((d) => {
          const pos = projectToPercent(d.lat, d.lng);
          return (
            <Text
              key={d.name}
              style={[styles.districtTag, { left: `${pos.leftPct}%`, top: `${pos.topPct}%` }]}
            >
              {d.name}
            </Text>
          );
        })}

        {/* Points / Heatmap Glow */}
        {filteredPoints.map((p) => {
          const pos = projectToPercent(p.latitude, p.longitude);
          const color = STATUS_COLORS[p.status] || '#64748B';
          const isSelected = selectedPoint?.id === p.id;

          if (mode === 'heat') {
            const glowColor = p.is_sla_overdue || p.ai_priority === 'Critical'
              ? 'rgba(220, 38, 38, 0.36)'
              : p.ai_priority === 'High'
                ? 'rgba(245, 158, 11, 0.34)'
                : 'rgba(14, 165, 233, 0.30)';
            return (
              <TouchableOpacity
                key={p.id}
                onPress={() => setSelectedPoint(p)}
                style={[
                  styles.heatAura,
                  {
                    left: `${pos.leftPct}%`,
                    top: `${pos.topPct}%`,
                    backgroundColor: glowColor,
                  },
                ]}
              >
                <View style={[styles.heatCore, { backgroundColor: color }]} />
              </TouchableOpacity>
            );
          }

          return (
            <TouchableOpacity
              key={p.id}
              onPress={() => setSelectedPoint(p)}
              style={[
                styles.pinDot,
                {
                  left: `${pos.leftPct}%`,
                  top: `${pos.topPct}%`,
                  backgroundColor: color,
                  borderColor: p.is_sla_overdue ? '#E11D48' : '#fff',
                  borderWidth: p.is_sla_overdue ? 2.5 : 2,
                  transform: [{ scale: isSelected ? 1.35 : 1 }],
                },
              ]}
            />
          );
        })}
      </View>

      {/* Selected Pin Popup Card */}
      {selectedPoint && (
        <TouchableOpacity
          style={styles.popupCard}
          onPress={() => onSelectComplaintId(selectedPoint.id)}
        >
          <View style={styles.popupTop}>
            <Text style={styles.popupNo}>{selectedPoint.complaint_no}</Text>
            <View style={{ flexDirection: 'row', gap: 6, alignItems: 'center' }}>
              {selectedPoint.is_sla_overdue && (
                <Text style={styles.popupSla}>
                  {t('sla_overdue')} (+{selectedPoint.overdue_hours}h)
                </Text>
              )}
              <Text style={[styles.popupStatus, { color: STATUS_COLORS[selectedPoint.status] || COLORS.text }]}>
                {selectedPoint.status}
              </Text>
            </View>
          </View>
          <Text style={styles.popupMeta} numberOfLines={1}>
            {selectedPoint.category} • {selectedPoint.district} ({selectedPoint.attraction || selectedPoint.location})
          </Text>
          <View style={styles.popupBottom}>
            <Text style={styles.popupCouncil} numberOfLines={1}>{selectedPoint.authority}</Text>
            <Text style={styles.popupAction}>Review Case →</Text>
          </View>
        </TouchableOpacity>
      )}

      {/* Legend */}
      <View style={styles.legendRow}>
        {[
          { label: 'Pending', color: '#F59E0B' },
          { label: 'Review', color: '#0EA5E9' },
          { label: 'In Progress', color: '#6366F1' },
          { label: 'Resolved', color: '#10B981' },
          { label: t('sla_overdue'), color: '#E11D48' },
        ].map((item) => (
          <View key={item.label} style={styles.legendItem}>
            <View style={[styles.legendDot, { backgroundColor: item.color }]} />
            <Text style={styles.legendText}>{item.label}</Text>
          </View>
        ))}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
    gap: 10,
  },
  headerRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start', gap: 8 },
  title: { fontSize: 13, fontWeight: '800', color: COLORS.johorBlue, textTransform: 'uppercase' },
  sub: { fontSize: 11, color: COLORS.textMuted, marginTop: 2 },
  countBadge: {
    backgroundColor: '#F1F5F9',
    borderRadius: 10,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  countText: { fontSize: 10, fontWeight: '800', color: COLORS.textSecondary },
  controlsRow: { gap: 6 },
  segGroup: {
    flexDirection: 'row',
    backgroundColor: '#F1F5F9',
    borderRadius: 12,
    padding: 3,
    gap: 4,
  },
  segBtn: { flex: 1, paddingVertical: 6, borderRadius: 9, alignItems: 'center' },
  segBtnActiveBlue: { backgroundColor: COLORS.johorBlue },
  segBtnActiveDark: { backgroundColor: '#0F172A' },
  segText: { fontSize: 10.5, fontWeight: '800', color: COLORS.textSecondary },
  mapCanvas: {
    height: 230,
    backgroundColor: '#E0F2FE',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: '#BAE6FD',
    overflow: 'hidden',
    position: 'relative',
  },
  gridLineH: { position: 'absolute', left: 0, right: 0, height: 1, backgroundColor: 'rgba(14,165,233,0.16)' },
  gridLineV: { position: 'absolute', top: 0, bottom: 0, width: 1, backgroundColor: 'rgba(14,165,233,0.16)' },
  districtTag: {
    position: 'absolute',
    fontSize: 9,
    fontWeight: '700',
    color: 'rgba(15,23,42,0.45)',
    marginLeft: -22,
    marginTop: 9,
  },
  pinDot: {
    position: 'absolute',
    width: 15,
    height: 15,
    borderRadius: 8,
    marginLeft: -7.5,
    marginTop: -7.5,
    elevation: 4,
    shadowColor: '#000',
    shadowOpacity: 0.25,
    shadowRadius: 3,
    shadowOffset: { width: 0, height: 1 },
  },
  heatAura: {
    position: 'absolute',
    width: 38,
    height: 38,
    borderRadius: 19,
    marginLeft: -19,
    marginTop: -19,
    alignItems: 'center',
    justifyContent: 'center',
  },
  heatCore: { width: 10, height: 10, borderRadius: 5, opacity: 0.9 },
  popupCard: {
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 14,
    padding: 11,
    gap: 4,
  },
  popupTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  popupNo: { fontSize: 13, fontWeight: '900', color: COLORS.johorBlue },
  popupSla: {
    fontSize: 9.5,
    fontWeight: '900',
    color: '#fff',
    backgroundColor: '#DC2626',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
  },
  popupStatus: { fontSize: 10.5, fontWeight: '800' },
  popupMeta: { fontSize: 11, fontWeight: '700', color: COLORS.text },
  popupBottom: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 2 },
  popupCouncil: { fontSize: 10.5, color: COLORS.textSecondary, flex: 1, marginRight: 8 },
  popupAction: { fontSize: 11, fontWeight: '900', color: COLORS.johorBlue },
  legendRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 10, paddingTop: 2 },
  legendItem: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  legendDot: { width: 8, height: 8, borderRadius: 4 },
  legendText: { fontSize: 10, fontWeight: '700', color: COLORS.textSecondary },
});
