import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import * as Location from 'expo-location';
import React, { useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { ImagePreviewModal } from '../components/ImagePreviewModal';
import { JohorPinPickerModal } from '../components/JohorPinPickerModal';
import { JohorTileMapCanvas } from '../components/JohorTileMapCanvas';
import { PriorityBadge } from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import { useLocale } from '../context/LocaleContext';
import { api } from '../services/api';
import { COLORS } from '../theme/colors';
import type { AiTriagePreview, Attraction, Complaint } from '../types';
import { compressEvidenceImage } from '../utils/imageCompress';
import { resolveAttractionCoords } from '../utils/johorGeo';

interface Props {
  preselectedAttraction: Attraction | null;
  onClearAttraction: () => void;
  onGoToLogin: () => void;
  onSubmitted: (complaint: Complaint) => void;
}

interface PickedImage {
  uri: string;
  name: string;
  type: string;
}

export function ReportScreen({
  preselectedAttraction,
  onClearAttraction,
  onGoToLogin,
  onSubmitted,
}: Props) {
  const { user, meta, refreshUser } = useAuth();
  const { t, tCategory, tDistrict, tAttractionName, tAiReasoning } = useLocale();

  const scrollRef = useRef<React.ComponentRef<typeof ScrollView>>(null);
  const gpsCardY = useRef(0);
  const descCardY = useRef(0);

  const scrollToY = (y: number) => {
    setTimeout(() => scrollRef.current?.scrollTo({ y: Math.max(0, y), animated: true }), 180);
  };

  const [categoryId, setCategoryId] = useState<number | null>(null); // null => AI Auto-Detect
  const [locationText, setLocationText] = useState('');
  const [latitude, setLatitude] = useState<number>(1.4927);
  const [longitude, setLongitude] = useState<number>(103.7414);
  const [description, setDescription] = useState('');
  const [images, setImages] = useState<PickedImage[]>([]);

  const [locating, setLocating] = useState(false);
  const [analyzing, setAnalyzing] = useState(false);
  const [aiPreview, setAiPreview] = useState<AiTriagePreview | null>(null);
  const [nearbyDuplicate, setNearbyDuplicate] = useState<{
    complaint_no: string;
    distance_meters: number;
    created_at_human?: string;
  } | null>(null);
  const [pinPickerVisible, setPinPickerVisible] = useState(false);
  const [previewIdx, setPreviewIdx] = useState<number | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (preselectedAttraction) {
      setLocationText(preselectedAttraction.location);
      if (
        typeof preselectedAttraction.latitude === 'number' &&
        typeof preselectedAttraction.longitude === 'number'
      ) {
        setLatitude(preselectedAttraction.latitude);
        setLongitude(preselectedAttraction.longitude);
      } else {
        const coords = resolveAttractionCoords(
          preselectedAttraction.attraction_name,
          preselectedAttraction.district?.district_name
        );
        setLatitude(coords.latitude);
        setLongitude(coords.longitude);
      }
    }
  }, [preselectedAttraction]);

  useEffect(() => {
    if (!user) return;
    if (!categoryId && description.trim().length === 0) {
      setNearbyDuplicate(null);
      return;
    }

    const timer = setTimeout(async () => {
      try {
        const res = await api.checkDuplicates({
          latitude,
          longitude,
          category_id: categoryId,
          description: description.trim(),
        });
        setNearbyDuplicate(res.found && res.master ? res.master : null);
      } catch {
        // Non-blocking
      }
    }, 450);

    return () => clearTimeout(timer);
  }, [user, latitude, longitude, categoryId, description]);

  if (!user) {
    return (
      <View style={styles.authGate}>
        <View style={styles.gateIcon}>
          <Ionicons name="lock-closed" size={34} color={COLORS.johorBlue} />
        </View>
        <Text style={styles.gateTitle}>{t('sign_in_required')}</Text>
        <Text style={styles.gateSub}>{t('sign_in_report_sub')}</Text>
        <TouchableOpacity style={styles.gateBtn} onPress={onGoToLogin}>
          <Text style={styles.gateBtnText}>{t('go_to_login')}</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const handleGetGps = async () => {
    setLocating(true);
    try {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted') {
        Alert.alert('Permission Required', 'Location permission is needed to pin GPS coordinates.');
        return;
      }

      const pos = await Location.getCurrentPositionAsync({
        accuracy: Location.Accuracy.Balanced,
      });

      setLatitude(Number(pos.coords.latitude.toFixed(7)));
      setLongitude(Number(pos.coords.longitude.toFixed(7)));

      if (!locationText.trim()) {
        const places = await Location.reverseGeocodeAsync({
          latitude: pos.coords.latitude,
          longitude: pos.coords.longitude,
        });
        if (places.length > 0) {
          const p = places[0];
          const formatted = [p.street, p.district || p.city, p.region].filter(Boolean).join(', ');
          if (formatted) setLocationText(formatted);
        }
      }
    } catch (err: unknown) {
      Alert.alert('GPS Error', err instanceof Error ? err.message : 'Could not fetch GPS.');
    } finally {
      setLocating(false);
    }
  };

  const pickFromCamera = async () => {
    if (images.length >= 5) {
      Alert.alert('Limit Reached', 'Maximum 5 evidence photos allowed.');
      return;
    }

    const perm = await ImagePicker.requestCameraPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Permission Required', 'Camera access is needed to snap evidence photos.');
      return;
    }

    const result = await ImagePicker.launchCameraAsync({
      mediaTypes: ['images'],
      quality: 0.75,
    });

    if (result.canceled || result.assets.length === 0) return;

    const compressed = await compressEvidenceImage(result.assets[0], 'camera');
    setImages((prev) => [...prev, compressed]);
  };

  const pickFromGallery = async () => {
    if (images.length >= 5) {
      Alert.alert(t('alert_error'), t('sec_photos', { count: 5 }));
      return;
    }

    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert(t('alert_error'), t('from_gallery'));
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsMultipleSelection: true,
      selectionLimit: 5 - images.length,
      quality: 0.75,
    });

    if (!result.canceled && result.assets.length > 0) {
      const slice = result.assets.slice(0, 5 - images.length);
      const compressedList = await Promise.all(
        slice.map((asset, i) => compressEvidenceImage(asset, `photo_${i}`))
      );
      setImages((prev) => [...prev, ...compressedList]);
    }
  };

  const handleAiPreview = async () => {
    if (description.trim().length === 0) {
      Alert.alert('Description Needed', 'Please enter a brief description of the issue.');
      return;
    }
    setAnalyzing(true);
    try {
      const res = await api.analyzeWithAi({
        description: description.trim(),
        location: locationText.trim(),
        attraction_id: preselectedAttraction?.id || null,
        latitude,
        longitude,
      });
      setAiPreview(res.data);
      if (!categoryId && res.data.category_id) {
        setCategoryId(res.data.category_id);
      }
    } catch (err: unknown) {
      Alert.alert('AI Analysis Error', err instanceof Error ? err.message : 'Unable to analyze.');
    } finally {
      setAnalyzing(false);
    }
  };

  const handleSubmit = async () => {
    if (!locationText.trim()) {
      Alert.alert('Location Required', 'Please enter the landmark or street address.');
      return;
    }
    if (description.trim().length === 0) {
      Alert.alert('Description Required', 'Please provide remarks about the issue.');
      return;
    }
    if (images.length === 0) {
      Alert.alert('Evidence Photo Required', 'Please take or select at least 1 evidence photo.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await api.submitComplaint({
        category_id: categoryId,
        auto_classify: categoryId === null,
        attraction_id: preselectedAttraction?.id || null,
        location: locationText.trim(),
        latitude,
        longitude,
        description: description.trim(),
        images,
      });

      await refreshUser();

      // Reset form
      setCategoryId(null);
      setDescription('');
      setImages([]);
      setAiPreview(null);
      setNearbyDuplicate(null);
      onClearAttraction();

      const dupNotice = res.duplicate_master
        ? `\n\n${t('dup_master_banner', { no: res.duplicate_master.complaint_no })}`
        : '';
      Alert.alert(t('report_submitted'), `${res.message}${dupNotice}`);
      onSubmitted(res.data);
    } catch (err: unknown) {
      Alert.alert(t('alert_error'), err instanceof Error ? err.message : 'Please try again.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <ScrollView
      ref={scrollRef}
      style={styles.container}
      contentContainerStyle={styles.content}
      keyboardShouldPersistTaps="handled"
      keyboardDismissMode="on-drag"
    >
      <Text style={styles.pageTitle}>{t('report_page_title')}</Text>
      <Text style={styles.pageSub}>
        {t('report_page_sub')}
      </Text>

      {/* Preselected Attraction */}
      {preselectedAttraction && (
        <View style={styles.selectedAttraction}>
          <View style={{ flex: 1 }}>
            <Text style={styles.selectedLabel}>{t('linked_attraction')}</Text>
            <Text style={styles.selectedName}>{tAttractionName(preselectedAttraction.attraction_name)}</Text>
          </View>
          <TouchableOpacity onPress={onClearAttraction}>
            <Ionicons name="close-circle" size={22} color={COLORS.johorBlue} />
          </TouchableOpacity>
        </View>
      )}

      {/* 1. Evidence Photos */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>{t('sec_photos', { count: images.length })}</Text>
        <View style={styles.photoBtnRow}>
          <TouchableOpacity style={styles.photoActionBtn} onPress={pickFromCamera}>
            <Ionicons name="camera" size={18} color={COLORS.johorBlue} />
            <Text style={styles.photoActionText}>{t('take_photo')}</Text>
          </TouchableOpacity>
          <TouchableOpacity style={styles.photoActionBtn} onPress={pickFromGallery}>
            <Ionicons name="images" size={18} color={COLORS.johorBlue} />
            <Text style={styles.photoActionText}>{t('from_gallery')}</Text>
          </TouchableOpacity>
        </View>

        {images.length > 0 && (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10, marginTop: 12 }}>
            {images.map((img, idx) => (
              <View key={`${img.uri}-${idx}`} style={styles.thumbWrap}>
                <TouchableOpacity onPress={() => setPreviewIdx(idx)} activeOpacity={0.85}>
                  <Image source={{ uri: img.uri }} style={styles.thumb} />
                </TouchableOpacity>
                <TouchableOpacity
                  style={styles.removeThumb}
                  onPress={() => setImages((prev) => prev.filter((_, i) => i !== idx))}
                >
                  <Ionicons name="close" size={14} color="#fff" />
                </TouchableOpacity>
              </View>
            ))}
          </ScrollView>
        )}
      </View>

      {/* 2. GPS Location */}
      <View style={styles.card} onLayout={(e) => { gpsCardY.current = e.nativeEvent.layout.y; }}>
        <View style={styles.rowBetween}>
          <Text style={styles.sectionTitle}>{t('sec_gps')}</Text>
          <View style={{ flexDirection: 'row', gap: 6 }}>
            <TouchableOpacity style={styles.gpsBtn} onPress={handleGetGps} disabled={locating}>
              {locating ? (
                <ActivityIndicator size="small" color={COLORS.johorBlue} />
              ) : (
                <>
                  <Ionicons name="locate" size={15} color={COLORS.johorBlue} />
                  <Text style={styles.gpsBtnText}>{t('use_my_gps')}</Text>
                </>
              )}
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.gpsBtn, { backgroundColor: '#FFF1F2', borderColor: '#FECDD3' }]}
              onPress={() => setPinPickerVisible(true)}
            >
              <Ionicons name="map" size={15} color={COLORS.johorRed} />
              <Text style={[styles.gpsBtnText, { color: COLORS.johorRed }]}>{t('pick_on_map')}</Text>
            </TouchableOpacity>
          </View>
        </View>

        <Text style={styles.coordLabel}>
          📍 {t('pinned_gps_label')}: {latitude.toFixed(6)}, {longitude.toFixed(6)}
        </Text>

        {/* Live Street-Level Map Preview (Tap to adjust pin) */}
        <TouchableOpacity
          activeOpacity={0.9}
          onPress={() => setPinPickerVisible(true)}
          style={styles.mapPreviewWrap}
        >
          <JohorTileMapCanvas
            latitude={latitude}
            longitude={longitude}
            zoom={15}
            interactive={false}
            style={styles.mapPreviewCanvas}
          />
          <View style={styles.mapPreviewOverlay}>
            <Ionicons name="expand-outline" size={13} color="#fff" />
            <Text style={styles.mapPreviewBtnText}>{t('pick_on_map')}</Text>
          </View>
        </TouchableOpacity>

        {nearbyDuplicate && (
          <View style={styles.dupBox}>
            <Ionicons name="layers" size={18} color="#B45309" />
            <View style={{ flex: 1 }}>
              <Text style={styles.dupTitle}>
                {t('dup_nearby_title', { no: nearbyDuplicate.complaint_no })}
              </Text>
              <Text style={styles.dupDesc}>
                {t('dup_nearby_desc', {
                  distance: nearbyDuplicate.distance_meters,
                  time: nearbyDuplicate.created_at_human || '',
                })}
              </Text>
            </View>
          </View>
        )}

        <TextInput
          style={styles.input}
          placeholder={t('location_ph')}
          placeholderTextColor={COLORS.textMuted}
          value={locationText}
          onChangeText={setLocationText}
          onFocus={() => scrollToY(gpsCardY.current + 120)}
        />
      </View>

      {/* 3. Issue Category (Optional - AI Auto-Detect) */}
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>{t('sec_cat')}</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
          <TouchableOpacity
            style={[styles.catPill, categoryId === null && styles.catPillAiActive]}
            onPress={() => setCategoryId(null)}
          >
            <Ionicons
              name="sparkles"
              size={13}
              color={categoryId === null ? '#fff' : COLORS.indigo}
            />
            <Text style={[styles.catText, categoryId === null && { color: '#fff' }]}>
              {t('ai_auto_detect')}
            </Text>
          </TouchableOpacity>

          {meta?.categories.map((c) => (
            <TouchableOpacity
              key={c.id}
              style={[styles.catPill, categoryId === c.id && styles.catPillActive]}
              onPress={() => setCategoryId(c.id)}
            >
              <Text style={[styles.catText, categoryId === c.id && { color: '#fff' }]}>
                {tCategory(c.category_name)}
              </Text>
            </TouchableOpacity>
          ))}
        </ScrollView>
      </View>

      {/* 4. Description & AI Preview */}
      <View style={styles.card} onLayout={(e) => { descCardY.current = e.nativeEvent.layout.y; }}>
        <Text style={styles.sectionTitle}>{t('sec_desc')}</Text>
        <TextInput
          style={styles.textarea}
          multiline
          numberOfLines={4}
          placeholder={t('desc_ph')}
          placeholderTextColor={COLORS.textMuted}
          value={description}
          onChangeText={setDescription}
          onFocus={() => scrollToY(descCardY.current - 12)}
          textAlignVertical="top"
        />

        <TouchableOpacity
          style={styles.aiPreviewBtn}
          onPress={handleAiPreview}
          disabled={analyzing}
        >
          {analyzing ? (
            <ActivityIndicator size="small" color="#fff" />
          ) : (
            <>
              <Ionicons name="sparkles" size={16} color="#fff" />
              <Text style={styles.aiPreviewBtnText}>{t('ai_preview_btn')}</Text>
            </>
          )}
        </TouchableOpacity>

        {aiPreview && (
          <View style={styles.aiBox}>
            <View style={styles.rowBetween}>
              <Text style={styles.aiBoxTitle}>{t('ai_prediction')} ({aiPreview.confidence}%)</Text>
              <PriorityBadge priority={aiPreview.priority} />
            </View>
            <Text style={styles.aiField}>
              {t('category_label')}: <Text style={styles.aiVal}>{tCategory(aiPreview.category_name)}</Text>
            </Text>
            <Text style={styles.aiField}>
              {t('smart_council')}: <Text style={styles.aiVal}>{aiPreview.authority_name} ({tDistrict(aiPreview.district_name)})</Text>
            </Text>
            <Text style={styles.aiReason}>{tAiReasoning(aiPreview.reasoning)}</Text>
          </View>
        )}
      </View>

      {/* Submit Button */}
      <TouchableOpacity
        style={[styles.submitBtn, submitting && { opacity: 0.7 }]}
        onPress={handleSubmit}
        disabled={submitting}
      >
        {submitting ? (
          <ActivityIndicator color="#fff" />
        ) : (
          <>
            <Ionicons name="paper-plane" size={18} color="#fff" />
            <Text style={styles.submitBtnText}>{t('submit_complaint_btn')}</Text>
          </>
        )}
      </TouchableOpacity>

      <JohorPinPickerModal
        visible={pinPickerVisible}
        initialLat={latitude}
        initialLng={longitude}
        onConfirm={({ latitude: newLat, longitude: newLng, resolvedAddress }) => {
          setLatitude(newLat);
          setLongitude(newLng);
          if (resolvedAddress) {
            setLocationText(resolvedAddress);
          }
        }}
        onClose={() => setPinPickerVisible(false)}
      />

      <ImagePreviewModal
        visible={previewIdx !== null}
        images={images.map((img) => ({ url: img.uri, badge: t('before_label') }))}
        initialIndex={previewIdx ?? 0}
        onClose={() => setPreviewIdx(null)}
      />
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  content: { padding: 16, gap: 14, paddingBottom: 72 },
  authGate: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 28, backgroundColor: COLORS.bg },
  gateIcon: {
    width: 72,
    height: 72,
    borderRadius: 24,
    backgroundColor: '#DBEAFE',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 16,
  },
  gateTitle: { fontSize: 20, fontWeight: '900', color: COLORS.text },
  gateSub: { fontSize: 13, color: COLORS.textSecondary, textAlign: 'center', marginTop: 8, lineHeight: 19 },
  gateBtn: {
    marginTop: 20,
    backgroundColor: COLORS.johorBlue,
    paddingHorizontal: 24,
    paddingVertical: 14,
    borderRadius: 14,
  },
  gateBtnText: { color: '#fff', fontWeight: '800', fontSize: 14 },
  pageTitle: { fontSize: 21, fontWeight: '900', color: COLORS.text },
  pageSub: { fontSize: 12, color: COLORS.textSecondary, lineHeight: 18, marginTop: -6 },
  selectedAttraction: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#EFF6FF',
    padding: 12,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: '#BFDBFE',
  },
  selectedLabel: { fontSize: 10, fontWeight: '800', color: COLORS.johorBlue },
  selectedName: { fontSize: 14, fontWeight: '800', color: COLORS.text, marginTop: 2 },
  card: {
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  sectionTitle: { fontSize: 13, fontWeight: '800', color: COLORS.johorBlue, marginBottom: 10 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  photoBtnRow: { flexDirection: 'row', gap: 10 },
  photoActionBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: '#EFF6FF',
    paddingVertical: 12,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#BFDBFE',
  },
  photoActionText: { fontSize: 13, fontWeight: '700', color: COLORS.johorBlue },
  thumbWrap: { position: 'relative' },
  thumb: { width: 84, height: 84, borderRadius: 12, backgroundColor: '#E2E8F0' },
  removeThumb: {
    position: 'absolute',
    top: 4,
    right: 4,
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: 'rgba(15,23,42,0.8)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  gpsBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 10,
    marginBottom: 8,
  },
  gpsBtnText: { fontSize: 11, fontWeight: '800', color: COLORS.johorBlue },
  coordLabel: { fontSize: 11, fontWeight: '700', color: COLORS.textSecondary, marginBottom: 10 },
  input: {
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
    color: COLORS.text,
  },
  catPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
    backgroundColor: '#F1F5F9',
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  catPillAiActive: { backgroundColor: COLORS.indigo, borderColor: COLORS.indigo },
  catPillActive: { backgroundColor: COLORS.johorBlue, borderColor: COLORS.johorBlue },
  catText: { fontSize: 12, fontWeight: '700', color: COLORS.textSecondary },
  textarea: {
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 14,
    padding: 12,
    minHeight: 100,
    fontSize: 13,
    color: COLORS.text,
  },
  aiPreviewBtn: {
    marginTop: 12,
    backgroundColor: COLORS.indigo,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingVertical: 11,
    borderRadius: 12,
  },
  aiPreviewBtnText: { color: '#fff', fontSize: 12, fontWeight: '800' },
  aiBox: {
    marginTop: 12,
    backgroundColor: COLORS.indigoLight,
    borderRadius: 14,
    padding: 12,
    borderWidth: 1,
    borderColor: '#C7D2FE',
    gap: 4,
  },
  aiBoxTitle: { fontSize: 12, fontWeight: '800', color: COLORS.indigo },
  aiField: { fontSize: 12, color: COLORS.textSecondary, marginTop: 2 },
  aiVal: { fontWeight: '800', color: COLORS.text },
  aiReason: { fontSize: 11, color: '#475569', marginTop: 4, lineHeight: 16 },
  submitBtn: {
    backgroundColor: COLORS.johorRed,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingVertical: 16,
    borderRadius: 16,
    shadowColor: COLORS.johorRed,
    shadowOpacity: 0.25,
    shadowRadius: 10,
    elevation: 4,
  },
  submitBtnText: { color: '#fff', fontSize: 15, fontWeight: '900' },
  dupBox: {
    marginTop: 10,
    backgroundColor: '#FFFBEB',
    borderWidth: 1.5,
    borderColor: '#FCD34D',
    borderRadius: 14,
    padding: 11,
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 9,
  },
  dupTitle: { fontSize: 12, fontWeight: '900', color: '#78350F' },
  dupDesc: { fontSize: 11, color: '#92400E', marginTop: 2, lineHeight: 16 },
  mapPreviewWrap: {
    height: 135,
    borderRadius: 14,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: '#CBD5E1',
    marginBottom: 10,
    position: 'relative',
  },
  mapPreviewCanvas: { width: '100%', height: '100%' },
  mapPreviewOverlay: {
    position: 'absolute',
    right: 8,
    bottom: 8,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: 'rgba(15,23,42,0.82)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
  },
  mapPreviewBtnText: { color: '#fff', fontSize: 10.5, fontWeight: '800' },
});
