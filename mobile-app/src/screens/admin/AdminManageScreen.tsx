import { Ionicons } from '@expo/vector-icons';
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  FlatList,
  KeyboardAvoidingView,
  Modal,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { useAuth } from '../../context/AuthContext';
import { useLocale } from '../../context/LocaleContext';
import { api } from '../../services/api';
import { COLORS } from '../../theme/colors';
import type { AdminResourcesData, Attraction, Authority, Category } from '../../types';

type SubTab = 'attractions' | 'authorities' | 'categories';

export function AdminManageScreen() {
  const { refreshMeta } = useAuth();
  const { t, tCategory, tCategoryDesc, tDistrict, tAttractionName, tContactInfo } = useLocale();
  const [subTab, setSubTab] = useState<SubTab>('attractions');
  const [resources, setResources] = useState<AdminResourcesData | null>(null);
  const [loading, setLoading] = useState(true);

  // Shared modal state
  const [modalVisible, setModalVisible] = useState(false);
  const [editingId, setEditingId] = useState<number | null>(null);
  const [districtId, setDistrictId] = useState<number>(1);
  const [nameField, setNameField] = useState('');
  const [locationField, setLocationField] = useState('');
  const [latField, setLatField] = useState('');
  const [lngField, setLngField] = useState('');
  const [descOrContact, setDescOrContact] = useState('');
  const [imageUrl, setImageUrl] = useState('');
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await api.admin.getResources();
      setResources(res);
      if (res.districts.length > 0 && !editingId) {
        setDistrictId(res.districts[0].id);
      }
    } catch {
      setResources(null);
    } finally {
      setLoading(false);
    }
  }, [editingId]);

  useEffect(() => {
    load();
  }, [load]);

  const openCreate = () => {
    setEditingId(null);
    setDistrictId(resources?.districts[0]?.id || 1);
    setNameField('');
    setLocationField('');
    setLatField('');
    setLngField('');
    setDescOrContact('');
    setImageUrl('');
    setModalVisible(true);
  };

  const openEditAttraction = (item: Attraction) => {
    setEditingId(item.id);
    setDistrictId(item.district_id);
    setNameField(item.attraction_name);
    setLocationField(item.location);
    setLatField(item.latitude !== null && item.latitude !== undefined ? String(item.latitude) : '');
    setLngField(item.longitude !== null && item.longitude !== undefined ? String(item.longitude) : '');
    setDescOrContact(item.description || '');
    setImageUrl(item.image_url || '');
    setModalVisible(true);
  };

  const openEditAuthority = (item: Authority) => {
    setEditingId(item.id);
    setDistrictId(item.district_id);
    setNameField(item.authority_name);
    setDescOrContact(item.contact_info || '');
    setModalVisible(true);
  };

  const openEditCategory = (item: Category) => {
    setEditingId(item.id);
    setNameField(item.category_name);
    setDescOrContact(item.description || '');
    setModalVisible(true);
  };

  const handleSave = async () => {
    if (!nameField.trim()) {
      Alert.alert('Validation', 'Name is required.');
      return;
    }

    setSaving(true);
    try {
      if (subTab === 'attractions') {
        const parsedLat = latField.trim() ? Number(latField.trim()) : undefined;
        const parsedLng = lngField.trim() ? Number(lngField.trim()) : undefined;
        const payload = {
          district_id: districtId,
          attraction_name: nameField.trim(),
          location: locationField.trim() || 'Johor',
          latitude: parsedLat !== undefined && !Number.isNaN(parsedLat) ? parsedLat : undefined,
          longitude: parsedLng !== undefined && !Number.isNaN(parsedLng) ? parsedLng : undefined,
          description: descOrContact.trim() || undefined,
          image_url: imageUrl.trim() || undefined,
        };
        if (editingId) await api.admin.updateAttraction(editingId, payload);
        else await api.admin.createAttraction(payload);
      } else if (subTab === 'authorities') {
        const payload = {
          district_id: districtId,
          authority_name: nameField.trim(),
          contact_info: descOrContact.trim() || undefined,
        };
        if (editingId) await api.admin.updateAuthority(editingId, payload);
        else await api.admin.createAuthority(payload);
      } else {
        const payload = {
          category_name: nameField.trim(),
          description: descOrContact.trim() || undefined,
        };
        if (editingId) await api.admin.updateCategory(editingId, payload);
        else await api.admin.createCategory(payload);
      }

      setModalVisible(false);
      await Promise.all([load(), refreshMeta()]);
    } catch (err: unknown) {
      Alert.alert('Save Failed', err instanceof Error ? err.message : 'Unable to save.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (id: number, label: string) => {
    Alert.alert(t('confirm_delete'), t('confirm_delete_msg', { name: label }), [
      { text: t('cancel'), style: 'cancel' },
      {
        text: t('delete'),
        style: 'destructive',
        onPress: async () => {
          try {
            if (subTab === 'attractions') await api.admin.deleteAttraction(id);
            else if (subTab === 'authorities') await api.admin.deleteAuthority(id);
            else await api.admin.deleteCategory(id);
            await Promise.all([load(), refreshMeta()]);
          } catch (err: unknown) {
            Alert.alert('Delete Failed', err instanceof Error ? err.message : 'Cannot delete.');
          }
        },
      },
    ]);
  };

  return (
    <View style={styles.container}>
      {/* Header & Segmented Switcher */}
      <View style={styles.header}>
        <View style={styles.rowBetween}>
          <Text style={styles.heading}>{t('admin_manage_title')}</Text>
          <TouchableOpacity style={styles.addBtn} onPress={openCreate}>
            <Ionicons name="add" size={16} color="#fff" />
            <Text style={styles.addBtnText}>{t('admin_add_new')}</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.tabs}>
          {(['attractions', 'authorities', 'categories'] as const).map((tabKey) => (
            <TouchableOpacity
              key={tabKey}
              style={[styles.tab, subTab === tabKey && styles.tabActive]}
              onPress={() => setSubTab(tabKey)}
            >
              <Text style={[styles.tabText, subTab === tabKey && styles.tabTextActive]}>
                {tabKey === 'attractions'
                  ? t('tab_attractions')
                  : tabKey === 'authorities'
                    ? t('tab_councils')
                    : t('tab_categories')}
              </Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>

      {loading || !resources ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={COLORS.johorBlue} />
        </View>
      ) : (
        <FlatList
          data={
            (subTab === 'attractions'
              ? resources.attractions
              : subTab === 'authorities'
                ? resources.authorities
                : resources.categories) as Array<Attraction & Authority & Category & { complaints_count?: number }>
          }
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.list}
          renderItem={({ item }) => (
            <View style={styles.card}>
              <View style={styles.rowBetween}>
                <Text style={styles.itemTitle}>
                  {subTab === 'attractions'
                    ? tAttractionName(item.attraction_name)
                    : subTab === 'authorities'
                      ? item.authority_name
                      : tCategory(item.category_name)}
                </Text>
                <Text style={styles.countBadge}>
                  {item.complaints_count ?? 0} {t('cases_suffix')}
                </Text>
              </View>

              {subTab !== 'categories' && item.district && (
                <Text style={styles.itemSub}>
                  {t('district_suffix')}: {tDistrict(item.district.district_name)}
                </Text>
              )}

              <Text style={styles.itemDesc} numberOfLines={2}>
                {subTab === 'attractions'
                  ? item.location
                  : subTab === 'authorities'
                    ? tContactInfo(item.contact_info) || '—'
                    : tCategoryDesc(item.category_name, item.description) || '—'}
              </Text>

              <View style={styles.actions}>
                <TouchableOpacity
                  onPress={() => {
                    if (subTab === 'attractions') openEditAttraction(item);
                    else if (subTab === 'authorities') openEditAuthority(item);
                    else openEditCategory(item);
                  }}
                >
                  <Text style={styles.editText}>{t('edit')}</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  onPress={() =>
                    handleDelete(
                      item.id,
                      subTab === 'attractions'
                        ? tAttractionName(item.attraction_name)
                        : subTab === 'authorities'
                          ? item.authority_name
                          : tCategory(item.category_name)
                    )
                  }
                >
                  <Text style={styles.delText}>{t('delete')}</Text>
                </TouchableOpacity>
              </View>
            </View>
          )}
        />
      )}

      {/* Create / Edit Modal */}
      <Modal visible={modalVisible} transparent statusBarTranslucent animationType="slide" onRequestClose={() => setModalVisible(false)}>
        <KeyboardAvoidingView behavior="padding" style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>
              {editingId ? t('edit') : t('admin_add_new')} —{' '}
              {subTab === 'attractions'
                ? t('tab_attractions')
                : subTab === 'authorities'
                  ? t('tab_councils')
                  : t('tab_categories')}
            </Text>

            <ScrollView keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
              {subTab !== 'categories' && (
                <View>
                  <Text style={styles.label}>{t('form_district')}</Text>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 6 }}>
                    {resources?.districts.map((d) => (
                      <TouchableOpacity
                        key={d.id}
                        style={[styles.distPill, districtId === d.id && styles.distPillActive]}
                        onPress={() => setDistrictId(d.id)}
                      >
                        <Text style={[styles.distText, districtId === d.id && { color: '#fff' }]}>
                          {tDistrict(d.district_name)}
                        </Text>
                      </TouchableOpacity>
                    ))}
                  </ScrollView>
                </View>
              )}

              <View>
                <Text style={styles.label}>{t('form_name')}</Text>
                <TextInput
                  style={styles.input}
                  value={nameField}
                  onChangeText={setNameField}
                  placeholder={t('form_name_ph')}
                />
              </View>

              {subTab === 'attractions' && (
                <>
                  <View>
                    <Text style={styles.label}>{t('form_location')}</Text>
                    <TextInput
                      style={styles.input}
                      value={locationField}
                      onChangeText={setLocationField}
                      placeholder={t('form_location_ph')}
                    />
                  </View>
                  <View style={{ flexDirection: 'row', gap: 8 }}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.label}>{t('form_lat')}</Text>
                      <TextInput
                        style={styles.input}
                        value={latField}
                        onChangeText={setLatField}
                        keyboardType="numeric"
                        placeholder="1.45714"
                      />
                    </View>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.label}>{t('form_lng')}</Text>
                      <TextInput
                        style={styles.input}
                        value={lngField}
                        onChangeText={setLngField}
                        keyboardType="numeric"
                        placeholder="103.76342"
                      />
                    </View>
                  </View>
                  <View>
                    <Text style={styles.label}>{t('form_image_url')}</Text>
                    <TextInput
                      style={styles.input}
                      value={imageUrl}
                      onChangeText={setImageUrl}
                      placeholder="https://..."
                      autoCapitalize="none"
                    />
                  </View>
                </>
              )}

              <View>
                <Text style={styles.label}>
                  {subTab === 'authorities' ? t('form_contact_info') : t('form_description')}
                </Text>
                <TextInput
                  style={[styles.input, { minHeight: 72 }]}
                  multiline
                  value={descOrContact}
                  onChangeText={setDescOrContact}
                  textAlignVertical="top"
                />
              </View>
            </ScrollView>

            <View style={styles.modalBtns}>
              <TouchableOpacity style={styles.cancelBtn} onPress={() => setModalVisible(false)}>
                <Text style={styles.cancelText}>{t('cancel')}</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.saveBtn} onPress={handleSave} disabled={saving}>
                {saving ? (
                  <ActivityIndicator size="small" color="#fff" />
                ) : (
                  <Text style={styles.saveText}>{t('save')}</Text>
                )}
              </TouchableOpacity>
            </View>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.bg },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  header: { backgroundColor: '#fff', padding: 16, borderBottomWidth: 1, borderColor: COLORS.border, gap: 12 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  heading: { fontSize: 18, fontWeight: '900', color: COLORS.text },
  addBtn: { flexDirection: 'row', alignItems: 'center', gap: 4, backgroundColor: COLORS.johorBlue, paddingHorizontal: 12, paddingVertical: 8, borderRadius: 10 },
  addBtnText: { color: '#fff', fontSize: 12, fontWeight: '800' },
  tabs: { flexDirection: 'row', backgroundColor: '#F1F5F9', borderRadius: 12, padding: 4 },
  tab: { flex: 1, paddingVertical: 8, borderRadius: 9, alignItems: 'center' },
  tabActive: { backgroundColor: '#fff' },
  tabText: { fontSize: 12, fontWeight: '700', color: COLORS.textSecondary },
  tabTextActive: { color: COLORS.johorBlue, fontWeight: '800' },
  list: { padding: 16, gap: 10 },
  card: { backgroundColor: '#fff', borderRadius: 16, padding: 14, borderWidth: 1, borderColor: COLORS.border },
  itemTitle: { fontSize: 14, fontWeight: '800', color: COLORS.text, flex: 1, marginRight: 8 },
  countBadge: { fontSize: 10, fontWeight: '800', color: COLORS.johorBlue, backgroundColor: '#EFF6FF', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999 },
  itemSub: { fontSize: 11, fontWeight: '700', color: COLORS.textSecondary, marginTop: 3 },
  itemDesc: { fontSize: 12, color: COLORS.textMuted, marginTop: 4 },
  actions: { flexDirection: 'row', justifyContent: 'flex-end', gap: 16, marginTop: 10, paddingTop: 8, borderTopWidth: 1, borderColor: '#F1F5F9' },
  editText: { fontSize: 12, fontWeight: '800', color: COLORS.johorBlue },
  delText: { fontSize: 12, fontWeight: '800', color: COLORS.johorRed },
  modalBackdrop: { flex: 1, backgroundColor: 'rgba(15,23,42,0.6)', justifyContent: 'flex-end' },
  modalCard: { backgroundColor: '#fff', borderTopLeftRadius: 24, borderTopRightRadius: 24, padding: 20, maxHeight: '85%' },
  modalTitle: { fontSize: 18, fontWeight: '900', color: COLORS.text, marginBottom: 12 },
  label: { fontSize: 11, fontWeight: '800', color: COLORS.textSecondary, textTransform: 'uppercase', marginBottom: 4 },
  distPill: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, backgroundColor: '#F1F5F9' },
  distPillActive: { backgroundColor: COLORS.johorBlue },
  distText: { fontSize: 11, fontWeight: '700', color: COLORS.text },
  input: { backgroundColor: '#F8FAFC', borderWidth: 1, borderColor: '#CBD5E1', borderRadius: 12, paddingHorizontal: 12, paddingVertical: 9, fontSize: 13 },
  modalBtns: { flexDirection: 'row', gap: 10, marginTop: 16 },
  cancelBtn: { flex: 1, backgroundColor: '#F1F5F9', paddingVertical: 12, borderRadius: 12, alignItems: 'center' },
  cancelText: { fontWeight: '800', color: COLORS.textSecondary },
  saveBtn: { flex: 1, backgroundColor: COLORS.johorBlue, paddingVertical: 12, borderRadius: 12, alignItems: 'center' },
  saveText: { fontWeight: '800', color: '#fff' },
});
