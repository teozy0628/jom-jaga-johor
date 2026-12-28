import { Ionicons } from '@expo/vector-icons';
import * as Location from 'expo-location';
import React, { useEffect, useMemo, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Modal,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { useLocale } from '../context/LocaleContext';
import { COLORS } from '../theme/colors';
import {
  findNearestDistrict,
  JOHOR_DISTRICT_POINTS,
  JOHOR_LANDMARK_PRESETS,
} from '../utils/johorGeo';
import { JohorTileMapCanvas } from './JohorTileMapCanvas';

interface Props {
  visible: boolean;
  initialLat: number;
  initialLng: number;
  onConfirm: (coords: { latitude: number; longitude: number; resolvedAddress?: string }) => void;
  onClose: () => void;
}

export function JohorPinPickerModal({ visible, initialLat, initialLng, onConfirm, onClose }: Props) {
  const { t } = useLocale();
  const [lat, setLat] = useState(initialLat);
  const [lng, setLng] = useState(initialLng);
  const [zoom, setZoom] = useState(14);
  const [searchQuery, setSearchQuery] = useState('');
  const [resolvedAddress, setResolvedAddress] = useState<string>('');
  const [geocoding, setGeocoding] = useState(false);
  const [locating, setLocating] = useState(false);
  const [autoFillAddress, setAutoFillAddress] = useState(true);

  const geocodeReqIdRef = useRef(0);

  const resolveAddress = async (targetLat: number, targetLng: number, fallbackLabel?: string) => {
    const reqId = ++geocodeReqIdRef.current;
    setGeocoding(true);
    try {
      const places = await Location.reverseGeocodeAsync({
        latitude: targetLat,
        longitude: targetLng,
      });
      if (reqId !== geocodeReqIdRef.current) return;
      if (places.length > 0) {
        const p = places[0];
        const formatted = [p.name, p.street, p.district || p.city, p.region]
          .filter((v, idx, arr) => Boolean(v) && arr.indexOf(v) === idx)
          .slice(0, 3)
          .join(', ');
        if (formatted) {
          setResolvedAddress(formatted);
          return;
        }
      }
      if (fallbackLabel) setResolvedAddress(fallbackLabel);
    } catch {
      if (fallbackLabel) setResolvedAddress(fallbackLabel);
    } finally {
      if (reqId === geocodeReqIdRef.current) {
        setGeocoding(false);
      }
    }
  };

  useEffect(() => {
    if (visible) {
      setLat(initialLat);
      setLng(initialLng);
      setZoom(14);
      setSearchQuery('');
      setResolvedAddress('');
      resolveAddress(initialLat, initialLng);
    }
  }, [visible, initialLat, initialLng]);

  const filteredPresets = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    const all = [
      ...JOHOR_LANDMARK_PRESETS.map((l) => ({
        key: `lm-${l.id}`,
        label: l.name,
        district: l.district,
        lat: l.lat,
        lng: l.lng,
        targetZoom: 16,
      })),
      ...JOHOR_DISTRICT_POINTS.map((d) => ({
        key: `dist-${d.name}`,
        label: d.name,
        district: d.name,
        lat: d.lat,
        lng: d.lng,
        targetZoom: 13,
      })),
    ];

    if (!q) return all;
    return all.filter(
      (item) =>
        item.label.toLowerCase().includes(q) || item.district.toLowerCase().includes(q)
    );
  }, [searchQuery]);

  const nearest = useMemo(() => findNearestDistrict(lat, lng), [lat, lng]);

  const handleLocateMe = async () => {
    setLocating(true);
    try {
      const perm = await Location.requestForegroundPermissionsAsync();
      if (perm.status !== 'granted') {
        Alert.alert(t('alert_error'), t('sign_in_report_sub'));
        return;
      }
      const pos = await Location.getCurrentPositionAsync({
        accuracy: Location.Accuracy.Balanced,
      });
      const nextLat = Number(pos.coords.latitude.toFixed(6));
      const nextLng = Number(pos.coords.longitude.toFixed(6));
      setLat(nextLat);
      setLng(nextLng);
      setZoom(16);
      resolveAddress(nextLat, nextLng);
    } catch (err: unknown) {
      Alert.alert(t('alert_error'), err instanceof Error ? err.message : 'GPS unavailable.');
    } finally {
      setLocating(false);
    }
  };

  return (
    <Modal visible={visible} animationType="slide" transparent statusBarTranslucent onRequestClose={onClose}>
      <KeyboardAvoidingView behavior="padding" style={styles.backdrop}>
        <View style={styles.sheet}>
          {/* Header */}
          <View style={styles.header}>
            <View style={{ flex: 1 }}>
              <Text style={styles.title}>{t('pin_picker_title')}</Text>
              <Text style={styles.sub}>{t('pin_picker_sub')}</Text>
            </View>
            <TouchableOpacity onPress={onClose} style={styles.closeBtn}>
              <Ionicons name="close" size={20} color={COLORS.text} />
            </TouchableOpacity>
          </View>

          {/* Landmark / District Quick Search */}
          <View style={styles.searchBar}>
            <Ionicons name="search" size={15} color={COLORS.textMuted} />
            <TextInput
              style={styles.searchInput}
              placeholder={t('pin_search_ph')}
              placeholderTextColor={COLORS.textMuted}
              value={searchQuery}
              onChangeText={setSearchQuery}
            />
            {searchQuery.length > 0 && (
              <TouchableOpacity onPress={() => setSearchQuery('')}>
                <Ionicons name="close-circle" size={16} color={COLORS.textMuted} />
              </TouchableOpacity>
            )}
          </View>

          {/* Quick Jump Landmark & District Chips */}
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRow}>
            {filteredPresets.map((item) => (
              <TouchableOpacity
                key={item.key}
                style={styles.jumpChip}
                onPress={() => {
                  setLat(item.lat);
                  setLng(item.lng);
                  setZoom(item.targetZoom);
                  setResolvedAddress(`${item.label}, ${item.district}`);
                  resolveAddress(item.lat, item.lng, `${item.label}, ${item.district}`);
                }}
              >
                <Ionicons name="pin" size={12} color={COLORS.johorRed} />
                <Text style={styles.jumpChipText}>{item.label}</Text>
              </TouchableOpacity>
            ))}
          </ScrollView>

          {/* Real Interactive Street Tile Map */}
          <View style={styles.mapFrame}>
            <JohorTileMapCanvas
              latitude={lat}
              longitude={lng}
              zoom={zoom}
              minZoom={9}
              maxZoom={17}
              style={styles.mapCanvas}
              onZoomChange={setZoom}
              onChange={(c) => {
                setLat(c.latitude);
                setLng(c.longitude);
              }}
              onChangeEnd={(c) => {
                setLat(c.latitude);
                setLng(c.longitude);
                resolveAddress(c.latitude, c.longitude);
              }}
            />

            {/* Drag Instruction Pill */}
            <View style={styles.topMapHint} pointerEvents="none">
              <Ionicons name="move" size={12} color="#fff" />
              <Text style={styles.topMapHintText}>{t('pin_drag_hint')}</Text>
            </View>

            {/* Right Floating Zoom & GPS Controls */}
            <View style={styles.mapControls}>
              <TouchableOpacity
                style={styles.ctrlBtn}
                onPress={() => setZoom((z) => Math.min(17, z + 1))}
              >
                <Ionicons name="add" size={20} color={COLORS.text} />
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.ctrlBtn}
                onPress={() => setZoom((z) => Math.max(9, z - 1))}
              >
                <Ionicons name="remove" size={20} color={COLORS.text} />
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.ctrlBtn, { marginTop: 6, backgroundColor: COLORS.johorBlue }]}
                onPress={handleLocateMe}
                disabled={locating}
              >
                {locating ? (
                  <ActivityIndicator size="small" color="#fff" />
                ) : (
                  <Ionicons name="locate" size={18} color="#fff" />
                )}
              </TouchableOpacity>
            </View>

            {/* Bottom Map Attribution + Zoom Level */}
            <View style={styles.zoomBadge} pointerEvents="none">
              <Text style={styles.zoomBadgeText}>
                Zoom {zoom}x • © Esri Street Map
              </Text>
            </View>
          </View>

          {/* Live Resolved Address & District Info */}
          <View style={styles.infoBox}>
            <View style={styles.infoTopRow}>
              <View style={styles.distBadge}>
                <Ionicons name="compass" size={13} color={COLORS.johorBlue} />
                <Text style={styles.distBadgeText}>
                  {nearest.name} (~{nearest.distanceKm} km)
                </Text>
              </View>
              <Text style={styles.coordMono}>
                {lat.toFixed(5)}, {lng.toFixed(5)}
              </Text>
            </View>

            <View style={styles.addrRow}>
              {geocoding ? (
                <ActivityIndicator size="small" color={COLORS.johorBlue} />
              ) : (
                <Ionicons name="location-outline" size={15} color={COLORS.johorRed} />
              )}
              <Text style={styles.addrText} numberOfLines={2}>
                {geocoding
                  ? t('pin_resolving')
                  : resolvedAddress || `${nearest.name}, Johor`}
              </Text>
            </View>

            <TouchableOpacity
              style={styles.autoFillRow}
              onPress={() => setAutoFillAddress((v) => !v)}
            >
              <Ionicons
                name={autoFillAddress ? 'checkbox' : 'square-outline'}
                size={17}
                color={COLORS.johorBlue}
              />
              <Text style={styles.autoFillText}>{t('pin_autofill_addr')}</Text>
            </TouchableOpacity>
          </View>

          {/* Footer Buttons */}
          <View style={styles.actions}>
            <TouchableOpacity style={styles.cancelBtn} onPress={onClose}>
              <Text style={styles.cancelText}>{t('cancel')}</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.confirmBtn}
              onPress={() => {
                onConfirm({
                  latitude: lat,
                  longitude: lng,
                  resolvedAddress: autoFillAddress
                    ? (resolvedAddress || `${nearest.name}, Johor`)
                    : undefined,
                });
                onClose();
              }}
            >
              <Ionicons name="checkmark-circle" size={18} color="#fff" />
              <Text style={styles.confirmText}>{t('pin_confirm_btn')}</Text>
            </TouchableOpacity>
          </View>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: 'rgba(15,23,42,0.62)', justifyContent: 'flex-end' },
  sheet: {
    backgroundColor: '#fff',
    borderTopLeftRadius: 26,
    borderTopRightRadius: 26,
    padding: 16,
    gap: 10,
    maxHeight: '92%',
  },
  header: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  title: { fontSize: 16, fontWeight: '900', color: COLORS.text },
  sub: { fontSize: 11.5, color: COLORS.textSecondary, marginTop: 2 },
  closeBtn: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: '#F1F5F9',
    alignItems: 'center',
    justifyContent: 'center',
  },
  searchBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 12,
    paddingHorizontal: 10,
    gap: 7,
  },
  searchInput: { flex: 1, paddingVertical: 8, fontSize: 12.5, color: COLORS.text },
  chipRow: { gap: 7, paddingVertical: 2 },
  jumpChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#EFF6FF',
    borderWidth: 1,
    borderColor: '#BFDBFE',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 999,
  },
  jumpChipText: { fontSize: 11, fontWeight: '700', color: COLORS.johorBlue },
  mapFrame: {
    height: 300,
    borderRadius: 18,
    overflow: 'hidden',
    borderWidth: 1.5,
    borderColor: '#94A3B8',
    position: 'relative',
  },
  mapCanvas: { width: '100%', height: '100%' },
  topMapHint: {
    position: 'absolute',
    top: 10,
    left: 10,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: 'rgba(15,23,42,0.75)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
  },
  topMapHintText: { color: '#fff', fontSize: 10.5, fontWeight: '700' },
  mapControls: {
    position: 'absolute',
    right: 10,
    top: 10,
    gap: 6,
  },
  ctrlBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.95)',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 4,
    shadowColor: '#000',
    shadowOpacity: 0.15,
    shadowRadius: 4,
  },
  zoomBadge: {
    position: 'absolute',
    left: 8,
    bottom: 8,
    backgroundColor: 'rgba(255,255,255,0.88)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  zoomBadgeText: { fontSize: 9.5, fontWeight: '700', color: COLORS.textSecondary },
  infoBox: {
    backgroundColor: '#F8FAFC',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: 11,
    gap: 6,
  },
  infoTopRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  distBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  distBadgeText: { fontSize: 11, fontWeight: '800', color: COLORS.johorBlue },
  coordMono: { fontSize: 11, fontWeight: '700', color: COLORS.textMuted },
  addrRow: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  addrText: { flex: 1, fontSize: 12, fontWeight: '700', color: COLORS.text },
  autoFillRow: { flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 2 },
  autoFillText: { fontSize: 11.5, fontWeight: '700', color: COLORS.textSecondary },
  actions: { flexDirection: 'row', gap: 10 },
  cancelBtn: {
    flex: 1,
    paddingVertical: 13,
    borderRadius: 12,
    backgroundColor: '#F1F5F9',
    alignItems: 'center',
  },
  cancelText: { fontSize: 13, fontWeight: '800', color: COLORS.textSecondary },
  confirmBtn: {
    flex: 2,
    paddingVertical: 13,
    borderRadius: 12,
    backgroundColor: COLORS.johorRed,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  confirmText: { fontSize: 13, fontWeight: '900', color: '#fff' },
});
