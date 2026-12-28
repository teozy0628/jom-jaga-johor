import { Ionicons } from '@expo/vector-icons';
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  Modal,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { ImagePreviewModal } from '../components/ImagePreviewModal';
import { useAuth } from '../context/AuthContext';
import { useLocale } from '../context/LocaleContext';
import { api } from '../services/api';
import { COLORS } from '../theme/colors';
import type { Attraction } from '../types';

interface Props {
  onReportAttraction: (attraction: Attraction) => void;
}

export function AttractionsScreen({ onReportAttraction }: Props) {
  const { meta } = useAuth();
  const { t, tDistrict, tAttractionName, tAttractionDesc, tContactInfo } = useLocale();
  const [districtId, setDistrictId] = useState<number | null>(null);
  const [search, setSearch] = useState('');
  const [attractions, setAttractions] = useState<Attraction[]>([]);
  const [loading, setLoading] = useState(true);
  const [selected, setSelected] = useState<Attraction | null>(null);
  const [zoomImageUrl, setZoomImageUrl] = useState<string | null>(null);

  const loadAttractions = useCallback(async () => {
    setLoading(true);
    try {
      const res = await api.getAttractions({
        district_id: districtId,
        search: search.trim() || undefined,
      });
      setAttractions(res.data);
    } catch {
      setAttractions([]);
    } finally {
      setLoading(false);
    }
  }, [districtId, search]);

  useEffect(() => {
    loadAttractions();
  }, [loadAttractions]);

  const openDetail = async (item: Attraction) => {
    setSelected(item);
    try {
      const res = await api.getAttraction(item.id);
      setSelected(res.data);
    } catch {
      // Keep basic item
    }
  };

  return (
    <View style={styles.container}>
      {/* Search + District Filter */}
      <View style={styles.filterBox}>
        <View style={styles.searchBar}>
          <Ionicons name="search" size={16} color={COLORS.textMuted} />
          <TextInput
            style={styles.searchInput}
            placeholder={t('sites_search_ph')}
            placeholderTextColor={COLORS.textMuted}
            value={search}
            onChangeText={setSearch}
            returnKeyType="search"
          />
          {search.length > 0 && (
            <TouchableOpacity onPress={() => setSearch('')}>
              <Ionicons name="close-circle" size={18} color={COLORS.textMuted} />
            </TouchableOpacity>
          )}
        </View>

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.districtScroll}>
          <TouchableOpacity
            style={[styles.pill, districtId === null && styles.pillActive]}
            onPress={() => setDistrictId(null)}
          >
            <Text style={[styles.pillText, districtId === null && styles.pillTextActive]}>{t('all_districts')}</Text>
          </TouchableOpacity>
          {meta?.districts.map((d) => (
            <TouchableOpacity
              key={d.id}
              style={[styles.pill, districtId === d.id && styles.pillActive]}
              onPress={() => setDistrictId(d.id)}
            >
              <Text style={[styles.pillText, districtId === d.id && styles.pillTextActive]}>
                {tDistrict(d.district_name)}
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
          data={attractions}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.list}
          ListEmptyComponent={
            <View style={styles.center}>
              <Text style={styles.emptyText}>{t('no_attractions')}</Text>
            </View>
          }
          renderItem={({ item }) => (
            <TouchableOpacity style={styles.card} onPress={() => openDetail(item)}>
              <Image
                source={{
                  uri:
                    item.image_url ||
                    'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?auto=format&fit=crop&w=800&q=80',
                }}
                style={styles.image}
              />
              <View style={styles.districtTag}>
                <Text style={styles.districtTagText}>{tDistrict(item.district?.district_name) || 'Johor'}</Text>
              </View>

              <View style={styles.cardBody}>
                <Text style={styles.title}>{tAttractionName(item.attraction_name)}</Text>
                <Text style={styles.desc} numberOfLines={2}>
                  {tAttractionDesc(item.attraction_name, item.description)}
                </Text>
                <Text style={styles.loc} numberOfLines={1}>
                  📍 {item.location}
                </Text>

                <View style={styles.cardFooter}>
                  <Text style={styles.reportsCount}>
                    {t('reports_lodged', { count: item.complaints_count ?? 0 })}
                  </Text>
                  <TouchableOpacity
                    style={styles.reportBtn}
                    onPress={() => onReportAttraction(item)}
                  >
                    <Ionicons name="warning" size={14} color={COLORS.johorRed} />
                    <Text style={styles.reportBtnText}>{t('report_issue')}</Text>
                  </TouchableOpacity>
                </View>
              </View>
            </TouchableOpacity>
          )}
        />
      )}

      {/* Detail Modal */}
      <Modal visible={!!selected} animationType="slide" onRequestClose={() => setSelected(null)}>
        {selected && (
          <View style={styles.modalContainer}>
            <ScrollView contentContainerStyle={{ paddingBottom: 32 }}>
              <TouchableOpacity
                activeOpacity={0.9}
                onPress={() =>
                  setZoomImageUrl(
                    selected.image_url ||
                      'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?auto=format&fit=crop&w=800&q=80'
                  )
                }
              >
                <Image
                  source={{
                    uri:
                      selected.image_url ||
                      'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?auto=format&fit=crop&w=800&q=80',
                  }}
                  style={styles.modalImage}
                />
              </TouchableOpacity>
              <TouchableOpacity style={styles.closeBtn} onPress={() => setSelected(null)}>
                <Ionicons name="close" size={22} color="#fff" />
              </TouchableOpacity>

              <View style={styles.modalBody}>
                <Text style={styles.modalDistrict}>
                  {tDistrict(selected.district?.district_name) || 'Johor'} {t('district_suffix')}
                </Text>
                <Text style={styles.modalTitle}>{tAttractionName(selected.attraction_name)}</Text>
                <Text style={styles.modalLoc}>📍 {selected.location}</Text>
                <Text style={styles.modalDesc}>{tAttractionDesc(selected.attraction_name, selected.description)}</Text>

                {selected.district?.authorities && selected.district.authorities.length > 0 && (
                  <View style={styles.authorityBox}>
                    <Text style={styles.authHeader}>{t('governing_councils')}</Text>
                    {selected.district.authorities.map((a) => (
                      <View key={a.id} style={styles.authItem}>
                        <Text style={styles.authName}>{a.authority_name}</Text>
                        {a.contact_info && <Text style={styles.authContact}>{tContactInfo(a.contact_info)}</Text>}
                      </View>
                    ))}
                  </View>
                )}

                <TouchableOpacity
                  style={styles.modalReportBtn}
                  onPress={() => {
                    const target = selected;
                    setSelected(null);
                    onReportAttraction(target);
                  }}
                >
                  <Ionicons name="camera" size={18} color="#fff" />
                  <Text style={styles.modalReportBtnText}>{t('report_at_landmark')}</Text>
                </TouchableOpacity>
              </View>
            </ScrollView>
          </View>
        )}
      </Modal>

      <ImagePreviewModal
        visible={zoomImageUrl !== null}
        images={zoomImageUrl ? [{ url: zoomImageUrl, caption: tAttractionName(selected?.attraction_name) }] : []}
        onClose={() => setZoomImageUrl(null)}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  filterBox: { backgroundColor: '#fff', paddingTop: 12, paddingBottom: 10, borderBottomWidth: 1, borderColor: COLORS.border },
  searchBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#F8FAFC',
    marginHorizontal: 16,
    paddingHorizontal: 12,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: COLORS.border,
    gap: 8,
  },
  searchInput: { flex: 1, paddingVertical: 9, fontSize: 13, color: COLORS.text },
  districtScroll: { paddingHorizontal: 16, paddingTop: 10, gap: 8 },
  pill: {
    paddingHorizontal: 14,
    paddingVertical: 6,
    borderRadius: 999,
    backgroundColor: '#F1F5F9',
  },
  pillActive: { backgroundColor: COLORS.johorBlue },
  pillText: { fontSize: 12, fontWeight: '700', color: COLORS.textSecondary },
  pillTextActive: { color: '#fff' },
  list: { padding: 16, gap: 14 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 32 },
  emptyText: { fontSize: 13, color: COLORS.textMuted },
  card: {
    backgroundColor: '#fff',
    borderRadius: 20,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  image: { width: '100%', height: 160, backgroundColor: '#E2E8F0' },
  districtTag: {
    position: 'absolute',
    top: 12,
    left: 12,
    backgroundColor: 'rgba(15,23,42,0.85)',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  districtTagText: { color: '#FDE68A', fontSize: 11, fontWeight: '800' },
  cardBody: { padding: 14 },
  title: { fontSize: 15, fontWeight: '800', color: COLORS.text },
  desc: { fontSize: 12, color: COLORS.textSecondary, marginTop: 4, lineHeight: 17 },
  loc: { fontSize: 11, color: COLORS.textMuted, marginTop: 8 },
  cardFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 12,
    paddingTop: 10,
    borderTopWidth: 1,
    borderColor: '#F1F5F9',
  },
  reportsCount: { fontSize: 11, fontWeight: '600', color: COLORS.textMuted },
  reportBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#FFF1F2',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 10,
  },
  reportBtnText: { fontSize: 12, fontWeight: '800', color: COLORS.johorRed },
  modalContainer: { flex: 1, backgroundColor: '#fff' },
  modalImage: { width: '100%', height: 260, backgroundColor: '#0F172A' },
  closeBtn: {
    position: 'absolute',
    top: 44,
    right: 16,
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: 'rgba(15,23,42,0.75)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalBody: { padding: 20 },
  modalDistrict: { fontSize: 11, fontWeight: '800', color: COLORS.johorBlue, textTransform: 'uppercase' },
  modalTitle: { fontSize: 22, fontWeight: '900', color: COLORS.text, marginTop: 4 },
  modalLoc: { fontSize: 13, color: COLORS.textSecondary, marginTop: 6 },
  modalDesc: { fontSize: 14, color: '#334155', lineHeight: 22, marginTop: 14 },
  authorityBox: {
    marginTop: 20,
    backgroundColor: '#F8FAFC',
    padding: 14,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  authHeader: { fontSize: 13, fontWeight: '800', color: COLORS.text, marginBottom: 8 },
  authItem: { marginBottom: 8 },
  authName: { fontSize: 12, fontWeight: '800', color: COLORS.johorBlue },
  authContact: { fontSize: 11, color: COLORS.textSecondary, marginTop: 2, lineHeight: 16 },
  modalReportBtn: {
    marginTop: 22,
    backgroundColor: COLORS.johorRed,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingVertical: 14,
    borderRadius: 14,
  },
  modalReportBtnText: { color: '#fff', fontSize: 14, fontWeight: '800' },
});
