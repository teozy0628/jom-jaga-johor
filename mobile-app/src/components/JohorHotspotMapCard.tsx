import { Ionicons } from '@expo/vector-icons';
import React, { useMemo, useState } from 'react';
import { ScrollView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { useLocale } from '../context/LocaleContext';
import { COLORS } from '../theme/colors';
import type { AdminDashboardData } from '../types';
import {
  clusterGeoPoints,
  JOHOR_DISTRICT_POINTS,
  latLngToWorldPixel,
} from '../utils/johorGeo';
import { JohorTileMapCanvas } from './JohorTileMapCanvas';

type MapPoint = NonNullable<AdminDashboardData['map_complaints']>[number];

interface Props {
  points: MapPoint[];
  onSelectComplaintId: (id: number) => void;
}

const STATUS_COLORS: Record<string, string> = {
  Pending: '#F59E0B',
  'Under Review': '#0EA5E9',
  'In Progress': '#6366F1',
  Resolved: '#10B981',
};

const DEFAULT_CENTER = { lat: 1.68, lng: 103.52, zoom: 9 };

export function JohorHotspotMapCard({ points, onSelectComplaintId }: Props) {
  const { t, tDistrict } = useLocale();
  const [filter, setFilter] = useState<'open' | 'all' | 'overdue'>('open');
  const [mode, setMode] = useState<'cluster' | 'heat'>('cluster');
  const [focusedDistrict, setFocusedDistrict] = useState<string | null>(null);
  const [selectedPoint, setSelectedPoint] = useState<MapPoint | null>(null);

  const [centerLat, setCenterLat] = useState(DEFAULT_CENTER.lat);
  const [centerLng, setCenterLng] = useState(DEFAULT_CENTER.lng);
  const [zoom, setZoom] = useState(DEFAULT_CENTER.zoom);
  const [viewport, setViewport] = useState({ width: 320, height: 250 });

  const filteredPoints = useMemo(() => {
    return points.filter((p) => {
      if (filter === 'open' && p.status === 'Resolved') return false;
      if (filter === 'overdue' && !p.is_sla_overdue) return false;
      if (focusedDistrict && p.district !== focusedDistrict) return false;
      return true;
    });
  }, [points, filter, focusedDistrict]);

  const clusters = useMemo(
    () =>
      clusterGeoPoints(
        filteredPoints,
        centerLat,
        centerLng,
        zoom,
        viewport.width,
        viewport.height,
        42
      ),
    [filteredPoints, centerLat, centerLng, zoom, viewport]
  );

  const heatMarkers = useMemo(() => {
    const centerPx = latLngToWorldPixel(centerLat, centerLng, zoom);
    return filteredPoints
      .map((p) => {
        const px = latLngToWorldPixel(p.latitude, p.longitude, zoom);
        const sx = viewport.width / 2 + (px.x - centerPx.x);
        const sy = viewport.height / 2 + (px.y - centerPx.y);
        return { p, sx, sy };
      })
      .filter(
        ({ sx, sy }) => sx >= -40 && sx <= viewport.width + 40 && sy >= -40 && sy <= viewport.height + 40
      );
  }, [filteredPoints, centerLat, centerLng, zoom, viewport]);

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

      {/* Filter, Layer Mode & District Zoom */}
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

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 6 }}>
          <TouchableOpacity
            onPress={() => {
              setFocusedDistrict(null);
              setSelectedPoint(null);
              setCenterLat(DEFAULT_CENTER.lat);
              setCenterLng(DEFAULT_CENTER.lng);
              setZoom(DEFAULT_CENTER.zoom);
            }}
            style={[styles.zoomPill, focusedDistrict === null && styles.zoomPillActive]}
          >
            <Text style={[styles.zoomPillText, focusedDistrict === null && { color: '#fff' }]}>
              {t('gis_all_johor')}
            </Text>
          </TouchableOpacity>
          {JOHOR_DISTRICT_POINTS.map((d) => (
            <TouchableOpacity
              key={d.name}
              onPress={() => {
                setFocusedDistrict(d.name);
                setSelectedPoint(null);
                setCenterLat(d.lat);
                setCenterLng(d.lng);
                setZoom(11);
              }}
              style={[styles.zoomPill, focusedDistrict === d.name && styles.zoomPillActive]}
            >
              <Text style={[styles.zoomPillText, focusedDistrict === d.name && { color: '#fff' }]}>
                {tDistrict(d.name)}
              </Text>
            </TouchableOpacity>
          ))}
        </ScrollView>
      </View>

      {/* Real OpenStreetMap Leaflet-Style Viewport */}
      <View style={styles.mapFrame}>
        <JohorTileMapCanvas
          latitude={centerLat}
          longitude={centerLng}
          zoom={zoom}
          minZoom={8}
          maxZoom={17}
          showCenterPin={false}
          hasInteractiveOverlays
          style={styles.mapCanvas}
          onViewportChange={setViewport}
          onZoomChange={setZoom}
          onChange={(c) => {
            setCenterLat(c.latitude);
            setCenterLng(c.longitude);
          }}
        >
          {mode === 'heat'
            ? heatMarkers.map(({ p, sx, sy }) => {
                const isCrit = p.is_sla_overdue || p.ai_priority === 'Critical';
                const outerColor = isCrit
                  ? 'rgba(220, 38, 38, 0.28)'
                  : p.ai_priority === 'High'
                    ? 'rgba(245, 158, 11, 0.28)'
                    : 'rgba(14, 165, 233, 0.26)';
                const innerColor = isCrit
                  ? 'rgba(220, 38, 38, 0.55)'
                  : p.ai_priority === 'High'
                    ? 'rgba(245, 158, 11, 0.55)'
                    : 'rgba(14, 165, 233, 0.52)';
                return (
                  <TouchableOpacity
                    key={p.id}
                    onPress={() => setSelectedPoint(p)}
                    style={[
                      styles.heatHalo,
                      { left: sx - 22, top: sy - 22, backgroundColor: outerColor },
                    ]}
                  >
                    <View style={[styles.heatInner, { backgroundColor: innerColor }]} />
                  </TouchableOpacity>
                );
              })
            : clusters.map((cluster) => {
                if (cluster.items.length > 1) {
                  const count = cluster.items.length;
                  const palette =
                    count >= 100
                      ? { outer: 'rgba(253, 156, 115, 0.62)', inner: '#F18017' }
                      : count >= 10
                        ? { outer: 'rgba(241, 211, 87, 0.62)', inner: '#F0C20C' }
                        : { outer: 'rgba(181, 226, 140, 0.62)', inner: '#6ECC39' };
                  return (
                    <TouchableOpacity
                      key={cluster.id}
                      onPress={() => {
                        setCenterLat(cluster.lat);
                        setCenterLng(cluster.lng);
                        setZoom((z) => Math.min(17, z + 2));
                      }}
                      style={[
                        styles.clusterOuter,
                        {
                          left: cluster.screenX - 19,
                          top: cluster.screenY - 19,
                          backgroundColor: palette.outer,
                        },
                      ]}
                    >
                      <View style={[styles.clusterInner, { backgroundColor: palette.inner }]}>
                        <Text style={styles.clusterCount}>{count}</Text>
                      </View>
                    </TouchableOpacity>
                  );
                }

                const pt = cluster.items[0];
                const color = STATUS_COLORS[pt.status] || '#64748B';
                const isSelected = selectedPoint?.id === pt.id;
                return (
                  <TouchableOpacity
                    key={pt.id}
                    onPress={() => setSelectedPoint(pt)}
                    style={[
                      styles.pinOuterRing,
                      {
                        left: cluster.screenX - 12,
                        top: cluster.screenY - 12,
                        backgroundColor: pt.is_sla_overdue
                          ? 'rgba(225, 29, 72, 0.42)'
                          : isSelected
                            ? 'rgba(0, 43, 127, 0.35)'
                            : 'rgba(225, 29, 72, 0.22)',
                        transform: [{ scale: isSelected ? 1.25 : 1 }],
                      },
                    ]}
                  >
                    <View style={[styles.pinCore, { backgroundColor: color }]} />
                  </TouchableOpacity>
                );
              })}
        </JohorTileMapCanvas>

        {/* Map Zoom + Reset Controls */}
        <View style={styles.mapCtrlCol}>
          <TouchableOpacity
            style={styles.mapCtrlBtn}
            onPress={() => setZoom((z) => Math.min(17, z + 1))}
          >
            <Ionicons name="add" size={17} color={COLORS.text} />
          </TouchableOpacity>
          <TouchableOpacity
            style={styles.mapCtrlBtn}
            onPress={() => setZoom((z) => Math.max(8, z - 1))}
          >
            <Ionicons name="remove" size={17} color={COLORS.text} />
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.mapCtrlBtn, { marginTop: 4 }]}
            onPress={() => {
              setFocusedDistrict(null);
              setCenterLat(DEFAULT_CENTER.lat);
              setCenterLng(DEFAULT_CENTER.lng);
              setZoom(DEFAULT_CENTER.zoom);
            }}
          >
            <Ionicons name="scan-outline" size={15} color={COLORS.johorBlue} />
          </TouchableOpacity>
        </View>

        <View style={styles.osmBadge} pointerEvents="none">
          <Text style={styles.osmText}>© Esri GIS • {zoom}x</Text>
        </View>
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
                {t(`status_${selectedPoint.status}`) !== `status_${selectedPoint.status}`
                  ? t(`status_${selectedPoint.status}`)
                  : selectedPoint.status}
              </Text>
            </View>
          </View>
          <Text style={styles.popupMeta} numberOfLines={1}>
            {selectedPoint.category} • {selectedPoint.district} ({selectedPoint.attraction || selectedPoint.location})
          </Text>
          <View style={styles.popupBottom}>
            <Text style={styles.popupCouncil} numberOfLines={1}>{selectedPoint.authority}</Text>
            <Text style={styles.popupAction}>{t('gis_review_case')}</Text>
          </View>
        </TouchableOpacity>
      )}

      {/* Legend */}
      <View style={styles.legendRow}>
        {[
          { label: t('status_Pending'), color: '#F59E0B' },
          { label: t('status_Under Review'), color: '#0EA5E9' },
          { label: t('status_In Progress'), color: '#6366F1' },
          { label: t('status_Resolved'), color: '#10B981' },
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
  zoomPill: {
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
    backgroundColor: '#F1F5F9',
  },
  zoomPillActive: { backgroundColor: COLORS.johorRed },
  zoomPillText: { fontSize: 10, fontWeight: '800', color: COLORS.textSecondary },
  mapFrame: {
    height: 255,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: '#94A3B8',
    overflow: 'hidden',
    position: 'relative',
  },
  mapCanvas: { width: '100%', height: '100%' },
  mapCtrlCol: { position: 'absolute', right: 8, top: 8, gap: 4 },
  mapCtrlBtn: {
    width: 30,
    height: 30,
    borderRadius: 9,
    backgroundColor: 'rgba(255,255,255,0.95)',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 3,
  },
  osmBadge: {
    position: 'absolute',
    left: 8,
    bottom: 6,
    backgroundColor: 'rgba(255,255,255,0.86)',
    paddingHorizontal: 7,
    paddingVertical: 2,
    borderRadius: 6,
  },
  osmText: { fontSize: 9, fontWeight: '700', color: COLORS.textSecondary },
  clusterOuter: {
    position: 'absolute',
    width: 38,
    height: 38,
    borderRadius: 19,
    alignItems: 'center',
    justifyContent: 'center',
  },
  clusterInner: {
    width: 28,
    height: 28,
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  clusterCount: { fontSize: 12, fontWeight: '900', color: '#0F172A' },
  pinOuterRing: {
    position: 'absolute',
    width: 24,
    height: 24,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  pinCore: {
    width: 14,
    height: 14,
    borderRadius: 7,
    borderWidth: 2,
    borderColor: '#fff',
    elevation: 3,
  },
  heatHalo: {
    position: 'absolute',
    width: 44,
    height: 44,
    borderRadius: 22,
    alignItems: 'center',
    justifyContent: 'center',
  },
  heatInner: { width: 20, height: 20, borderRadius: 10 },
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
