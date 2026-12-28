import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import * as Notifications from 'expo-notifications';
import { StatusBar } from 'expo-status-bar';
import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Keyboard,
  KeyboardAvoidingView,
  Platform,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { AuthProvider, useAuth } from './src/context/AuthContext';
import { LocaleProvider, useLocale, type AppLocale } from './src/context/LocaleContext';
import { ChatbotModal } from './src/components/ChatbotModal';
import { AttractionsScreen } from './src/screens/AttractionsScreen';
import { ComplaintDetailScreen } from './src/screens/ComplaintDetailScreen';
import { HomeScreen } from './src/screens/HomeScreen';
import { MyReportsScreen } from './src/screens/MyReportsScreen';
import { ProfileScreen } from './src/screens/ProfileScreen';
import { ReportScreen } from './src/screens/ReportScreen';
import { AdminComplaintDetailScreen } from './src/screens/admin/AdminComplaintDetailScreen';
import { AdminComplaintsScreen } from './src/screens/admin/AdminComplaintsScreen';
import { AdminDashboardScreen } from './src/screens/admin/AdminDashboardScreen';
import { AdminManageScreen } from './src/screens/admin/AdminManageScreen';
import { COLORS } from './src/theme/colors';
import type { Attraction, Complaint } from './src/types';

type PublicTab = 'home' | 'attractions' | 'report' | 'reports' | 'profile';
type AdminTab = 'admin_dashboard' | 'admin_complaints' | 'admin_manage' | 'attractions' | 'profile';

function MainApp() {
  const { user, loading, serverReachable, unreadNotifications, liveNotification, dismissLiveNotification, refreshUser } = useAuth();
  const { locale, setLocale, t } = useLocale();
  const [isAdminMode, setIsAdminMode] = useState(false);
  const [publicTab, setPublicTab] = useState<PublicTab>('home');
  const [adminTab, setAdminTab] = useState<AdminTab>('admin_dashboard');
  const [adminPriorityFilter, setAdminPriorityFilter] = useState<string | null>(null);
  const [adminSlaOverdueFilter, setAdminSlaOverdueFilter] = useState<boolean>(false);
  const [chatVisible, setChatVisible] = useState(false);
  const [chatInitialPrompt, setChatInitialPrompt] = useState<string | null>(null);
  const [serverTrigger, setServerTrigger] = useState(0);
  const [keyboardVisible, setKeyboardVisible] = useState(false);

  useEffect(() => {
    const showEv = Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow';
    const hideEv = Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide';
    const s1 = Keyboard.addListener(showEv, () => setKeyboardVisible(true));
    const s2 = Keyboard.addListener(hideEv, () => setKeyboardVisible(false));
    return () => {
      s1.remove();
      s2.remove();
    };
  }, []);

  const openChatbot = (prompt?: string) => {
    setChatInitialPrompt(prompt ?? null);
    setChatVisible(true);
  };

  const [selectedAttraction, setSelectedAttraction] = useState<Attraction | null>(null);
  const [detailState, setDetailState] = useState<{
    id: number;
    preloaded?: Complaint;
    isPublic?: boolean;
    asAdmin?: boolean;
  } | null>(null);

  useEffect(() => {
    if (user?.role === 'admin') {
      setIsAdminMode(true);
      setAdminTab('admin_dashboard');
    } else {
      setIsAdminMode(false);
    }
  }, [user?.id, user?.role]);

  // System push notification listeners (lock-screen tap deep-link + instant badge sync)
  useEffect(() => {
    const receiveSub = Notifications.addNotificationReceivedListener(() => {
      refreshUser();
    });
    const responseSub = Notifications.addNotificationResponseReceivedListener((response) => {
      const data = response.notification.request.content.data as { complaint_id?: number } | undefined;
      const cid = data?.complaint_id ? Number(data.complaint_id) : null;
      if (cid) {
        setDetailState({ id: cid, asAdmin: user?.role === 'admin' && isAdminMode });
      }
    });

    return () => {
      receiveSub.remove();
      responseSub.remove();
    };
  }, [refreshUser, user?.role, isAdminMode]);

  if (loading) {
    return (
      <View style={styles.splash}>
        <ActivityIndicator size="large" color={COLORS.johorBlue} />
        <Text style={styles.splashText}>{t('loading_app')}</Text>
      </View>
    );
  }

  if (detailState) {
    return (
      <View style={styles.rootShell}>
        <KeyboardAvoidingView behavior="padding" style={styles.rootShell}>
          <SafeAreaView style={styles.safe} edges={keyboardVisible ? ['top'] : ['top', 'bottom']}>
            <StatusBar style="dark" />
            {detailState.asAdmin ? (
              <AdminComplaintDetailScreen
                complaintId={detailState.id}
                initialComplaint={detailState.preloaded}
                onBack={() => setDetailState(null)}
              />
            ) : (
              <ComplaintDetailScreen
                complaintId={detailState.id}
                initialComplaint={detailState.preloaded}
                isPublicTrack={detailState.isPublic}
                onBack={() => setDetailState(null)}
              />
            )}
          </SafeAreaView>
        </KeyboardAvoidingView>
      </View>
    );
  }

  const showOfficerUi = user?.role === 'admin' && isAdminMode;

  return (
    <View style={styles.rootShell}>
      <KeyboardAvoidingView behavior="padding" style={styles.rootShell}>
        <SafeAreaView style={styles.safe} edges={keyboardVisible ? ['top'] : ['top', 'bottom']}>
          <StatusBar style="light" />

      {/* Top Ribbon: Matches Web layouts/app.blade.php */}
      <LinearGradient
        colors={['#002B7F', '#001A4E', '#DA291C']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 0 }}
        style={styles.topRibbon}
      >
        <Text style={styles.topRibbonText} numberOfLines={1}>
          ✨ {t('ribbon')}
        </Text>
      </LinearGradient>

      {/* Clean White Web-Matched Navbar */}
      <View style={styles.header}>
        <View style={styles.brandRow}>
          <LinearGradient
            colors={['#002B7F', '#DA291C']}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.logoBadge}
          >
            <Ionicons
              name={showOfficerUi ? 'shield-half' : 'business'}
              size={18}
              color="#fff"
            />
          </LinearGradient>
          <View>
            <Text style={styles.brandTitle}>
              JOM JAGA <Text style={{ color: COLORS.johorRed }}>JOHOR</Text>
            </Text>
            <Text style={styles.brandSub} numberOfLines={1}>
              {showOfficerUi ? t('brand_sub_admin') : t('brand_sub_public')}
            </Text>
          </View>
        </View>

        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 5 }}>
          {/* EN / BM / 中文 Trilingual Switcher */}
          <View style={styles.langPill}>
            {(['en', 'ms', 'zh'] as AppLocale[]).map((code) => (
              <TouchableOpacity
                key={code}
                onPress={() => setLocale(code)}
                style={[styles.langBtn, locale === code && styles.langBtnActive]}
              >
                <Text style={[styles.langBtnText, locale === code && { color: '#fff' }]}>
                  {code === 'en' ? 'EN' : code === 'ms' ? 'BM' : '中'}
                </Text>
              </TouchableOpacity>
            ))}
          </View>

          {user?.role === 'admin' && (
            <TouchableOpacity
              style={styles.modeChip}
              onPress={() => setIsAdminMode((v) => !v)}
            >
              <Text style={styles.modeChipText}>
                {showOfficerUi ? t('mode_admin') : t('mode_public')}
              </Text>
            </TouchableOpacity>
          )}

          <TouchableOpacity
            style={styles.bellBtn}
            onPress={() => (showOfficerUi ? setAdminTab('profile') : setPublicTab('profile'))}
          >
            <Ionicons name="notifications-outline" size={22} color={COLORS.textSecondary} />
            {unreadNotifications > 0 && (
              <View style={styles.badgeDot}>
                <Text style={styles.badgeNum}>
                  {unreadNotifications > 9 ? '9+' : unreadNotifications}
                </Text>
              </View>
            )}
          </TouchableOpacity>
        </View>
      </View>

      {/* Offline / Server Unreachable Quick Switch Banner */}
      {!serverReachable && (
        <TouchableOpacity
          style={styles.offlineBanner}
          onPress={() => {
            setServerTrigger((n) => n + 1);
            if (showOfficerUi) setAdminTab('profile');
            else setPublicTab('profile');
          }}
        >
          <Ionicons name="cloud-offline-outline" size={16} color="#92400E" />
          <Text style={styles.offlineBannerText} numberOfLines={2}>
            {t('offline_banner')}
          </Text>
          <Ionicons name="chevron-forward" size={15} color="#92400E" />
        </TouchableOpacity>
      )}

      {/* Live Foreground Notification Toast */}
      {liveNotification && (
        <View style={styles.liveToast}>
          <TouchableOpacity
            style={styles.liveToastBody}
            onPress={() => {
              const cid = liveNotification.complaint_id;
              dismissLiveNotification();
              if (cid) {
                setDetailState({ id: cid, asAdmin: showOfficerUi });
              } else {
                showOfficerUi ? setAdminTab('profile') : setPublicTab('profile');
              }
            }}
          >
            <Ionicons name="notifications" size={17} color="#FDE68A" />
            <View style={{ flex: 1 }}>
              <Text style={styles.liveToastTitle}>{t('live_notif_title')}</Text>
              <Text style={styles.liveToastMsg} numberOfLines={2}>
                {liveNotification.message}
              </Text>
            </View>
          </TouchableOpacity>
          <TouchableOpacity onPress={dismissLiveNotification} style={{ padding: 4 }}>
            <Ionicons name="close" size={17} color="#CBD5E1" />
          </TouchableOpacity>
        </View>
      )}

      {/* Active Screen */}
      <View style={styles.body}>
        {showOfficerUi ? (
          <>
            {adminTab === 'admin_dashboard' && (
              <AdminDashboardScreen
                onOpenComplaint={(c) =>
                  setDetailState({ id: c.id, preloaded: c, asAdmin: true })
                }
                onGoToQueue={(prio, slaOverdue) => {
                  setAdminPriorityFilter(prio || null);
                  setAdminSlaOverdueFilter(Boolean(slaOverdue));
                  setAdminTab('admin_complaints');
                }}
                onGoToManage={() => setAdminTab('admin_manage')}
              />
            )}

            {adminTab === 'admin_complaints' && (
              <AdminComplaintsScreen
                initialPriorityFilter={adminPriorityFilter}
                initialSlaOverdue={adminSlaOverdueFilter}
                onOpenComplaint={(c) =>
                  setDetailState({ id: c.id, preloaded: c, asAdmin: true })
                }
              />
            )}

            {adminTab === 'admin_manage' && <AdminManageScreen />}

            {adminTab === 'attractions' && (
              <AttractionsScreen
                onReportAttraction={(attraction) => {
                  setSelectedAttraction(attraction);
                  setIsAdminMode(false);
                  setPublicTab('report');
                }}
              />
            )}

            {adminTab === 'profile' && (
              <ProfileScreen
                isAdminMode={isAdminMode}
                onToggleAdminMode={() => setIsAdminMode((v) => !v)}
                autoExpandServerTrigger={serverTrigger}
                onOpenComplaintById={(id) =>
                  setDetailState({ id, asAdmin: true })
                }
              />
            )}
          </>
        ) : (
          <>
            {publicTab === 'home' && (
              <HomeScreen
                onNavigateTab={setPublicTab}
                onOpenComplaint={(id, preloaded) =>
                  setDetailState({ id, preloaded, isPublic: true })
                }
                onReportAttraction={(attraction) => {
                  setSelectedAttraction(attraction);
                  setPublicTab('report');
                }}
                onOpenChatbot={openChatbot}
              />
            )}

            {publicTab === 'attractions' && (
              <AttractionsScreen
                onReportAttraction={(attraction) => {
                  setSelectedAttraction(attraction);
                  setPublicTab('report');
                }}
              />
            )}

            {publicTab === 'report' && (
              <ReportScreen
                preselectedAttraction={selectedAttraction}
                onClearAttraction={() => setSelectedAttraction(null)}
                onGoToLogin={() => setPublicTab('profile')}
                onSubmitted={(complaint) => {
                  setDetailState({ id: complaint.id, preloaded: complaint, isPublic: false });
                  setPublicTab('reports');
                }}
              />
            )}

            {publicTab === 'reports' && (
              <MyReportsScreen
                onGoToLogin={() => setPublicTab('profile')}
                onGoToReport={() => setPublicTab('report')}
                onOpenComplaint={(complaint) =>
                  setDetailState({ id: complaint.id, preloaded: complaint, isPublic: false })
                }
              />
            )}

            {publicTab === 'profile' && (
              <ProfileScreen
                isAdminMode={isAdminMode}
                onToggleAdminMode={() => setIsAdminMode((v) => !v)}
                autoExpandServerTrigger={serverTrigger}
                onOpenComplaintById={(id) => setDetailState({ id, isPublic: false })}
              />
            )}
          </>
        )}
      </View>

      {/* Bottom Tab Bar (hidden while keyboard is active so inputs have full space) */}
      {!keyboardVisible && (showOfficerUi ? (
        <View style={styles.tabBar}>
          <TabButton
            icon="stats-chart"
            label={t('tab_overview')}
            active={adminTab === 'admin_dashboard'}
            onPress={() => setAdminTab('admin_dashboard')}
          />
          <TabButton
            icon="file-tray-full"
            label={t('tab_queue')}
            active={adminTab === 'admin_complaints'}
            onPress={() => {
              setAdminPriorityFilter(null);
              setAdminSlaOverdueFilter(false);
              setAdminTab('admin_complaints');
            }}
          />
          <TabButton
            icon="construct"
            label={t('tab_manage')}
            active={adminTab === 'admin_manage'}
            onPress={() => setAdminTab('admin_manage')}
          />
          <TabButton
            icon="map"
            label={t('tab_sites')}
            active={adminTab === 'attractions'}
            onPress={() => setAdminTab('attractions')}
          />
          <TabButton
            icon="person"
            label={t('tab_account')}
            active={adminTab === 'profile'}
            badge={unreadNotifications}
            onPress={() => setAdminTab('profile')}
          />
        </View>
      ) : (
        <View style={styles.tabBar}>
          <TabButton
            icon="home"
            label={t('tab_home')}
            active={publicTab === 'home'}
            onPress={() => setPublicTab('home')}
          />
          <TabButton
            icon="map"
            label={t('tab_sites')}
            active={publicTab === 'attractions'}
            onPress={() => setPublicTab('attractions')}
          />
          <TabButton
            icon="add-circle"
            label={t('tab_report')}
            active={publicTab === 'report'}
            accent
            onPress={() => setPublicTab('report')}
          />
          <TabButton
            icon="list"
            label={t('tab_reports')}
            active={publicTab === 'reports'}
            onPress={() => setPublicTab('reports')}
          />
          <TouchableOpacity style={styles.tabBtn} onPress={() => openChatbot()}>
            <LinearGradient colors={['#4F46E5', '#002B7F']} style={styles.aiTabBadge}>
              <Ionicons name="sparkles" size={14} color="#FDE68A" />
              <Text style={styles.aiTabBadgeCode}>AI</Text>
            </LinearGradient>
            <Text style={[styles.tabLabel, { color: '#4338CA', fontWeight: '800' }]} numberOfLines={1}>
              {t('tab_ai')}
            </Text>
          </TouchableOpacity>
          <TabButton
            icon="person"
            label={t('tab_account')}
            active={publicTab === 'profile'}
            badge={unreadNotifications}
            onPress={() => setPublicTab('profile')}
          />
        </View>
      ))}
        </SafeAreaView>
      </KeyboardAvoidingView>

      <ChatbotModal
        visible={chatVisible}
        initialPrompt={chatInitialPrompt}
        onClearInitialPrompt={() => setChatInitialPrompt(null)}
        onClose={() => setChatVisible(false)}
        onGoToLogin={() => setPublicTab('profile')}
        onOpenComplaint={(c) => setDetailState({ id: c.id, preloaded: c, isPublic: false })}
      />
    </View>
  );
}

function TabButton({
  icon,
  label,
  active,
  accent = false,
  badge = 0,
  onPress,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  label: string;
  active: boolean;
  accent?: boolean;
  badge?: number;
  onPress: () => void;
}) {
  const color = accent
    ? COLORS.johorRed
    : active
      ? COLORS.johorBlue
      : COLORS.textMuted;

  return (
    <TouchableOpacity style={styles.tabBtn} onPress={onPress}>
      <View>
        <Ionicons name={icon} size={accent ? 26 : 22} color={color} />
        {badge > 0 && <View style={styles.tabSmallDot} />}
      </View>
      <Text style={[styles.tabLabel, { color }, active && { fontWeight: '800' }]}>
        {label}
      </Text>
    </TouchableOpacity>
  );
}

export default function App() {
  return (
    <SafeAreaProvider>
      <LocaleProvider>
        <AuthProvider>
          <MainApp />
        </AuthProvider>
      </LocaleProvider>
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  rootShell: { flex: 1, backgroundColor: COLORS.johorDark },
  safe: { flex: 1, backgroundColor: COLORS.johorDark },
  splash: { flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: COLORS.bg, gap: 12 },
  splashText: { fontSize: 13, fontWeight: '700', color: COLORS.textSecondary },
  topRibbon: { paddingVertical: 5, paddingHorizontal: 12, alignItems: 'center' },
  topRibbonText: { color: '#fff', fontSize: 10.5, fontWeight: '700', letterSpacing: 0.3 },
  header: {
    backgroundColor: '#fff',
    paddingHorizontal: 16,
    paddingVertical: 11,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderBottomWidth: 1,
    borderColor: COLORS.border,
  },
  brandRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  logoBadge: {
    width: 38,
    height: 38,
    borderRadius: 11,
    alignItems: 'center',
    justifyContent: 'center',
  },
  brandTitle: { color: COLORS.johorBlue, fontSize: 16, fontWeight: '900', letterSpacing: 0.4 },
  brandSub: { color: COLORS.textMuted, fontSize: 9, fontWeight: '700', letterSpacing: 0.4 },
  modeChip: {
    backgroundColor: '#EFF6FF',
    borderWidth: 1,
    borderColor: '#BFDBFE',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  modeChipText: { color: COLORS.johorBlue, fontSize: 10, fontWeight: '800' },
  bellBtn: { padding: 6, position: 'relative' },
  badgeDot: {
    position: 'absolute',
    top: 2,
    right: 2,
    minWidth: 16,
    height: 16,
    borderRadius: 8,
    backgroundColor: COLORS.johorRed,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
  },
  badgeNum: { color: '#fff', fontSize: 9, fontWeight: '900' },
  body: { flex: 1, backgroundColor: COLORS.bg },
  tabBar: {
    flexDirection: 'row',
    backgroundColor: '#fff',
    borderTopWidth: 1,
    borderColor: COLORS.border,
    paddingTop: 6,
    paddingBottom: 6,
  },
  tabBtn: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 2 },
  tabLabel: { fontSize: 10, fontWeight: '600' },
  tabSmallDot: {
    position: 'absolute',
    top: -1,
    right: -3,
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: COLORS.johorRed,
  },
  langPill: {
    flexDirection: 'row',
    backgroundColor: '#F1F5F9',
    borderRadius: 10,
    padding: 2,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  langBtn: { paddingHorizontal: 6, paddingVertical: 3, borderRadius: 7 },
  langBtnActive: { backgroundColor: COLORS.johorBlue },
  langBtnText: { fontSize: 10, fontWeight: '800', color: COLORS.textSecondary },
  aiTabBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2,
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: 999,
  },
  aiTabBadgeCode: { color: '#fff', fontSize: 10, fontWeight: '900', letterSpacing: 0.3 },
  liveToast: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#0F172A',
    marginHorizontal: 12,
    marginTop: 8,
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderRadius: 14,
    gap: 8,
    borderWidth: 1,
    borderColor: '#334155',
    elevation: 6,
  },
  liveToastBody: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 9 },
  liveToastTitle: { color: '#FDE68A', fontSize: 10.5, fontWeight: '900', textTransform: 'uppercase' },
  liveToastMsg: { color: '#F8FAFC', fontSize: 11.5, fontWeight: '600', marginTop: 1 },
  offlineBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#FEF3C7',
    borderBottomWidth: 1,
    borderColor: '#FDE68A',
    paddingHorizontal: 14,
    paddingVertical: 8,
    gap: 8,
  },
  offlineBannerText: {
    flex: 1,
    fontSize: 11,
    fontWeight: '800',
    color: '#92400E',
  },
});
