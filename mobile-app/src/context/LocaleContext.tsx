import AsyncStorage from '@react-native-async-storage/async-storage';
import React, { createContext, useContext, useEffect, useState } from 'react';

export type AppLocale = 'en' | 'ms' | 'zh';

const LOCALE_STORAGE_KEY = 'jjj_ui_locale';

const DICTIONARY: Record<AppLocale, Record<string, string>> = {
  en: {
    ribbon: 'Johor Tourism Year 2026 — Preserve Heritage Together!',
    brand_sub_public: 'TOURISM COMPLAINT & HERITAGE SYSTEM',
    brand_sub_admin: 'OFFICER COMMAND • ADMIN PORTAL',
    tab_home: 'Home',
    tab_sites: 'Sites',
    tab_report: 'Report',
    tab_reports: 'Reports',
    tab_ai: 'AI Chat',
    tab_account: 'Account',
    ai_card_badge: 'AI CHATBOT • 24/7 ONLINE',
    ai_card_title: 'Johor Tourism AI Chatbot',
    ai_card_desc: 'Ask heritage history & opening hours, or report broken facilities with GPS + photo right in chat.',
    ai_cap_info: '🏛️ Attraction Hours',
    ai_cap_report: '📸 Snap & GPS Report',
    ai_cap_langs: '🌐 EN / BM / 中文',
    ai_open_btn: 'Open AI Chat',
    tab_overview: 'Overview',
    tab_queue: 'Queue',
    tab_manage: 'Manage',
    status_Pending: 'Pending Review',
    'status_Under Review': 'Under Review',
    'status_In Progress': 'In Progress',
    status_Resolved: 'Resolved',
    priority_Low: 'Low Priority',
    priority_Medium: 'Medium Priority',
    priority_High: 'High Priority',
    priority_Critical: 'Critical Priority',
    hero_badge: 'Johor Tourism Year 2026 Initiative',
    hero_title_1: 'Preserve Our Heritage.',
    hero_title_2: 'Jom Jaga Johor!',
    hero_desc: 'Spot vandalism or broken facilities? Snap a photo, pin GPS, and alert Johor city councils with AI smart triage.',
    cta_lodge: 'Lodge Complaint Now',
    cta_explore: 'Explore Attractions',
    watch_title: 'State Tourism Watch',
    watch_sub: '10 Districts & 15 Local Councils Connected',
    watch_live: 'Live',
    watch_total: 'Total Cases',
    watch_resolved: 'Resolved',
    watch_sites: 'Attractions',
    watch_progress: 'In Progress',
    track_title: 'Public Case Tracker',
    track_hint: 'Already have a Complaint Reference ID? Track live municipal council progress without signing in.',
    track_placeholder: 'Enter Ref No (e.g. CMP-2026-0001)',
    track_btn: 'Track',
    how_eyebrow: 'SIMPLE 3-STEP PROCESS',
    how_title: 'How Jom Jaga Johor Works',
    step1_title: '1. Snap & Pin GPS',
    step1_desc: 'Take site photos and let GPS auto-pin exact coordinates.',
    step2_title: '2. AI Smart Dispatch',
    step2_desc: 'Auto-classifies issue & routes to one of 15 Johor councils.',
    step3_title: '3. Before & After Track',
    step3_desc: 'Follow real-time council updates & restoration photos.',
    featured_title: 'Featured Heritage & Eco Sites',
    sites_search_ph: 'Search landmark (e.g. Tanjung Piai, Sultan Ibrahim)...',
    all_districts: 'All Districts',
    report_issue: 'Report Issue',
    reports_lodged: '{count} reports lodged',
    governing_councils: 'Governing Local Councils',
    my_reports_title: 'My Reports',
    total_submitted: 'Total submitted: {count}',
    new_btn: 'New',
    all: 'All',
    report_page_title: 'Report Tourism / Heritage Issue',
    report_page_sub: 'Capture photos, pin GPS, and let AI automatically classify & route to the right Johor council.',
    sec_photos: '1. Evidence Photos ({count}/5) *',
    take_photo: 'Take Photo',
    from_gallery: 'From Gallery',
    sec_gps: '2. GPS & Location *',
    use_my_gps: 'Use My GPS',
    sec_cat: '3. Category (AI Auto-Detect Supported)',
    ai_auto_detect: 'AI Auto-Detect',
    sec_desc: '4. Incident Description *',
    ai_preview_btn: 'Preview AI Classification & Routing',
    submit_complaint_btn: 'Submit Complaint Now',
    auth_sign_in_title: 'Sign In to JJJ App',
    auth_register_title: 'Create Tourist Account',
    auth_sign_in_btn: 'Sign In',
    auth_create_btn: 'Create Account',
    auth_demo_title: '⚡ 1-Tap Demo Accounts',
    notifications_title: 'Notifications',
    mark_all_read: 'Mark all read',
    no_notifications: 'No notifications yet.',
    mode_admin_active: 'Officer Command Mode Active',
    mode_public_active: 'Public Tourist Mode Active',
    before_after_title: 'Before & After Restoration',
    before_label: 'Before (Citizen Evidence)',
    after_label: 'After (Council Proof)',
    no_after: 'Awaiting post-restoration verification photo from municipal team.',
    verified_badge: 'Restoration Verified',
    sla_overdue: 'SLA Overdue',
    sla_breached_msg: 'SLA Breached (+{hours}h over {target}h limit)',
    sla_within_msg: 'Within SLA ({hours}h left of {target}h)',
    dup_nearby_title: 'Similar Nearby Report Open ({no})',
    dup_nearby_desc: 'Reported {distance}m away ({time}). Submitting links automatically to avoid duplicate council dispatch.',
    dup_master_banner: 'Clustered under master ticket {no} — Council remediation is tracked centrally.',
    gis_title: 'Johor-Wide GIS Hotspot Map',
    gis_sub: 'Geospatial incident distribution across 10 Johor districts',
    gis_open: 'Open Only',
    gis_all: 'All Cases',
    gis_overdue: 'SLA Overdue',
    gis_cluster: 'Cluster Pins',
    gis_heat: 'Heatmap Glow',
    admin_dash_title: 'Analytics Dashboard',
    admin_queue_title: 'Intake & Triage Queue',
    admin_manage_title: 'Directory Management',
    admin_add_new: 'Add New',
    admin_ai_batch: 'AI Batch Route',
    admin_triage_assign: 'Triage & Assign →',
    admin_trend_title: 'Monthly Inflow vs Resolution',
    admin_cat_title: 'Issue Category Distribution',
    admin_dist_title: 'District Jurisdiction Volume (10 Districts)',
    admin_recent_title: 'Recent Complaints Queue',
    admin_assign_title: '1. Assign Council Jurisdiction (PBT)',
    admin_assign_btn: 'Confirm Assignment',
    admin_status_title: '2. Update Status & Notify Citizen',
    admin_status_btn: 'Update Status & Notify User',
    chat_title: 'Johor Tourism AI Assistant',
    chat_sub: 'Heritage Concierge • Multilingual • Instant Intake',
    chat_welcome: 'Welcome to Johor Tourism Year 2026! Tap a capability card below or try a quick scenario:',
    chat_q1_short: '🏮 Hours',
    chat_q1: 'When does Tan Hiok Nee close?',
    chat_q2_short: '💡 Broken Lamp',
    chat_q2: 'I see a broken streetlight here',
    chat_q3_short: '🎨 Graffiti',
    chat_q3: 'Graffiti vandalism on heritage wall',
    chat_q4_short: '🗑️ Litter Bin',
    chat_q4: 'Overflowing trash bin near tourist walk',
    chat_q5_short: '🤖 Capabilities',
    chat_q5: 'What can you help me with?',
    chat_cap_1_t: '🏛️ Attraction Info & Visiting Hours',
    chat_cap_1_d: 'Ask heritage stories & opening times across Johor (Tap to test)',
    chat_cap_2_t: '📸 Chat-to-Report with GPS + Photo',
    chat_cap_2_d: 'Describe defects or vandalism to launch a smart-routed GPS + photo ticket',
    chat_cap_3_t: '🌐 Trilingual Auto Detection',
    chat_step_1: '① Pin GPS',
    chat_step_2: '② Photo',
    chat_step_3: '③ Submit',
    chat_placeholder: 'Ask or describe issue (EN/BM/中文)...',
    chat_gps: 'Pin My Current GPS',
    chat_photo: 'Attach site photo(s) (min 1)',
    chat_submit: 'Create Ticket from Chat',
    ai_ms_translation: 'AI Official Malay Translation (PBT)',
    ai_native_reply: 'AI Auto-Translation',
    loading_app: 'Loading Jom Jaga Johor...',
    mode_admin: 'Admin',
    mode_public: 'Public',
    cancel: 'Cancel',
    save: 'Save',
    back: 'Back',
    edit: 'Edit',
    delete: 'Delete',
    ok: 'OK',
    sign_in_required: 'Sign In Required',
    sign_in_report_sub: 'Please sign in with your tourist or resident account to submit vandalism or facility complaints.',
    go_to_login: 'Go to Sign In / Register',
    my_reports_gate_title: 'Sign In to View Your Reports',
    my_reports_gate_sub: 'Track live resolution updates and receive notifications from Johor city councils.',
    incident_details: 'Incident Details',
    assigned_council: 'Assigned Municipal Council',
    audit_timeline: 'Status Audit Timeline',
    pending_triage: 'Pending triage by Tourism Johor operations.',
    open_gps: 'Open GPS',
    updated_by: 'Updated by',
    unable_load: 'Unable to load complaint details.',
    no_attractions: 'No attractions matched your filter.',
    district_suffix: 'District',
    report_at_landmark: 'Report Issue at This Landmark',
    linked_attraction: 'LINKED ATTRACTION',
    pick_on_map: 'Pick on Johor Map',
    pin_picker_title: 'Pin Location on Johor Street Map',
    pin_picker_sub: 'Drag map smoothly, search a landmark, or tap + / - to zoom.',
    pin_confirm_btn: 'Use This Location',
    pin_search_ph: 'Search Johor landmark or district (e.g. Desaru, Tan Hiok Nee)...',
    pin_drag_hint: 'Drag or tap street map to move pin',
    pin_resolving: 'Resolving street address...',
    pin_autofill_addr: 'Auto-fill address field from map pin',
    pinned_gps_label: 'Pinned GPS',
    location_ph: 'Street address or landmark (e.g. Jalan Tan Hiok Nee, JB)',
    desc_ph: 'Describe the graffiti, broken walkway, litter, or safety hazard (English / BM / 中文)...',
    image_preview_hint: 'Pinch or browse photos above • Tap X to close',
    gis_all_johor: 'All Johor',
    gis_review_case: 'Review Case →',
    urgent_cases_banner: '{count} Urgent / High-Priority Cases Active — Tap to Triage',
    sla_overdue_banner: '{count} SLA Overdue — Tap to View Overdue Cases',
    kpi_total: 'Total Reports',
    kpi_pending: 'Pending',
    kpi_review: 'Under Review',
    kpi_progress: 'In Progress',
    kpi_resolved: 'Resolved',
    kpi_clearance: 'Clearance',
    btn_open_queue: 'Open Triage Queue',
    btn_manage_dir: 'Manage Directory',
    btn_export_csv: 'Export CSV Report',
    export_csv_done: 'Exported {count} complaint(s) to CSV.',
    trend_sub: 'Received cases vs resolved issues',
    legend_received: 'Received',
    legend_resolved: 'Resolved',
    see_all: 'See all →',
    council_prefix: 'Council',
    unassigned: 'Unassigned',
    search_queue_ph: 'Search case no, citizen, location...',
    matching_count: '{count} matching complaint(s)',
    tab_attractions: 'Attractions',
    tab_councils: 'Councils',
    tab_categories: 'Categories',
    submitted_by: 'Submitted by',
    clustered_dups: 'Clustered Duplicate Reports ({count}):',
    forgot_pw_link: 'Forgot Password?',
    forgot_pw_title: 'Reset Your Password',
    forgot_pw_sub: 'Enter your registered email to receive a 6-digit verification code.',
    forgot_send_btn: 'Send Verification Code',
    reset_code_ph: '6-digit verification code',
    new_pw_ph: 'New Password (6+ chars)',
    confirm_pw_ph: 'Confirm New Password',
    reset_confirm_btn: 'Reset Password',
    demo_code_hint: 'Local Demo Code: {code}',
    auth_sub_login: 'Sign in as Tourist/Resident or Tourism Officer/Admin.',
    auth_sub_reg: 'Register in seconds to report issues across Johor.',
    live_notif_title: 'New Council Update',
    ph_full_name: 'Full Name',
    ph_email: 'Email Address',
    ph_phone: 'Phone Number (Optional)',
    ph_password: 'Password',
    ph_confirm_password: 'Confirm Password',
    alert_error: 'Notice',
    edit_profile_btn: 'Edit Profile',
    sign_out_btn: 'Sign Out',
    server_settings: 'API Server Settings',
    quick_test: 'Quick test:',
    pending_assignment: 'Pending Assignment',
    tap_view_timeline: 'Tap to view full timeline →',
    how_sub: 'Every citizen and visitor acts as an ambassador to preserve the historical charm of Johor.',
    featured_eyebrow: 'HERITAGE & ECO LANDMARKS',
    view_all: 'View all →',
    details_btn: 'Details',
    cta_eyebrow: 'JOHOR TOURISM YEAR 2026',
    cta_title: 'Help Keep Johor Beautiful & Safe',
    cta_sub: 'Every report makes a difference. Upload evidence with GPS pinning in under two minutes.',
    cta_btn: 'File A Complaint Now',
    chat_ai_badge: 'AI CONCIERGE',
    chat_camera: 'Camera',
    chat_gallery: 'Gallery',
    chat_signin_cta: 'Sign In to Attach GPS & Photo →',
    chat_ticket_tap: 'Tap to view case timeline & details →',
    chat_loc_ph: 'Landmark / street name (optional)',
    ai_prediction: 'AI Prediction',
    category_label: 'Category',
    smart_council: 'Smart Council',
    report_submitted: 'Report Submitted!',
    switch_to_register: "Don't have an account? Register here",
    switch_to_login: 'Already have an account? Sign in',
    role_admin: 'Officer / Admin',
    role_user: 'Tourist / Resident',
    tap_switch_public: 'Tap to switch to Public Tourist Tabs',
    tap_switch_admin: 'Tap to switch to Admin Dashboard & Triage Tabs',
    current_endpoint: 'Current endpoint',
    save_url: 'Save URL',
    reset_url: 'Reset',
    admin_ai_card_title: '🤖 AI Smart Triage & Routing',
    untriaged: 'Untriaged',
    suggested_cat: 'Suggested Category',
    suggested_council: 'Suggested Council',
    refresh_ai: 'Refresh AI',
    apply_route_ai: 'Apply & Route',
    current_label: 'Current',
    assign_notes_ph: 'Assignment notes (optional)...',
    status_remarks_ph: 'Official action remarks (min 5 chars, auto-translated for tourist)...',
    after_caption_ph: 'Restoration note (e.g. Graffiti cleaned by MBJB)...',
    cases_suffix: 'cases',
    form_district: 'District',
    form_name: 'Name *',
    form_name_ph: 'Enter name...',
    form_location: 'Location Address *',
    form_location_ph: 'Full address...',
    form_lat: 'Latitude (Optional)',
    form_lng: 'Longitude (Optional)',
    form_image_url: 'Image URL (Optional)',
    form_contact_info: 'Contact Info (Hotline / Email)',
    form_description: 'Description',
    confirm_delete: 'Confirm Delete',
    confirm_delete_msg: 'Delete "{name}"?',
    no_matching_complaints: 'No complaints match these filters.',
    admin_ai_triaged_count: 'AI Triaged: {done} / {total} cases',
    unable_analytics: 'Unable to load admin analytics.',
    retry: 'Retry',
    no_monthly_data: 'No monthly data recorded yet.',
    offline_banner: 'Cannot reach backend server — Tap to check API Server Settings',
    test_conn_btn: 'Test Connection',
    conn_ok: 'Connected ({ms} ms)',
    conn_fail: 'Connection failed: {msg}',
    server_url_hint: 'Paste a public HTTPS domain (e.g. https://xxx.trycloudflare.com) or local LAN IP (http://192.168.x.x:8000/api/v1).',
    lodged_on: 'Lodged on',
    ai_class_routing: 'AI Classification & Routing',
    tourism_issue: 'Tourism Issue',
    no_complaints_filter: 'No complaints found for this filter.',
    linked_dup_count: '+{count} linked',
    err_reset_code_invalid: 'Please enter the 6-digit verification code.',
    err_pw_min_6: 'New password must be at least 6 characters.',
    err_pw_mismatch: 'Confirmation password does not match the new password.',
  },
  ms: {
    ribbon: 'Tahun Melawat Johor 2026 — Pelihara Warisan Bersama!',
    brand_sub_public: 'SISTEM ADUAN PELANCONGAN & WARISAN',
    brand_sub_admin: 'PUSAT KAWALAN PENGUATKUASAAN',
    tab_home: 'Utama',
    tab_sites: 'Tarikan',
    tab_report: 'Lapor',
    tab_reports: 'Aduan',
    tab_ai: 'AI Chat',
    tab_account: 'Akaun',
    ai_card_badge: 'BOT SEMBANG AI • 24/7',
    ai_card_title: 'Pembantu AI Pelancongan Johor',
    ai_card_desc: 'Tanya sejarah & waktu buka tarikan, atau hantar aduan bergambar + GPS terus melalui sembang.',
    ai_cap_info: '🏛️ Info & Waktu',
    ai_cap_report: '📸 Aduan GPS + Foto',
    ai_cap_langs: '🌐 3 Bahasa',
    ai_open_btn: 'Buka Sembang AI',
    tab_overview: 'Analitik',
    tab_queue: 'Senarai',
    tab_manage: 'Urus',
    status_Pending: 'Menunggu',
    'status_Under Review': 'Semakan',
    'status_In Progress': 'Tindakan',
    status_Resolved: 'Selesai',
    priority_Low: 'Keutamaan Rendah',
    priority_Medium: 'Keutamaan Sederhana',
    priority_High: 'Keutamaan Tinggi',
    priority_Critical: 'Keutamaan Kritikal',
    hero_badge: 'Inisiatif Tahun Melawat Johor 2026',
    hero_title_1: 'Pelihara Warisan Kita.',
    hero_title_2: 'Jom Jaga Johor!',
    hero_desc: 'Nampak vandalisme atau kemudahan rosak? Ambil gambar, tanda lokasi GPS, dan maklumkan PBT tempatan serta-merta.',
    cta_lodge: 'Buat Aduan Sekarang',
    cta_explore: 'Terokai Tarikan',
    watch_title: 'Pemantauan Pelancongan Negeri',
    watch_sub: '10 Daerah & 15 PBT Dihubungkan',
    watch_live: 'Langsung',
    watch_total: 'Jumlah Kes',
    watch_resolved: 'Selesai',
    watch_sites: 'Tarikan',
    watch_progress: 'Tindakan',
    track_title: 'Penjejak Aduan Awam',
    track_hint: 'Sudah ada Nombor Rujukan Aduan? Semak status terkini pihak majlis tanpa log masuk.',
    track_placeholder: 'Masukkan Rujukan (cth. CMP-2026-0001)',
    track_btn: 'Semak',
    how_eyebrow: 'PROSES 3 LANGKAH MUDAH',
    how_title: 'Cara Jom Jaga Johor Berfungsi',
    step1_title: '1. Gambar & GPS',
    step1_desc: 'Ambil gambar lokasi dan rekod koordinat GPS tepat.',
    step2_title: '2. Haluan Pintar AI',
    step2_desc: 'Klasifikasi automatik ke 15 pihak berkuasa tempatan Johor.',
    step3_title: '3. Bukti Pemulihan',
    step3_desc: 'Pantau kemas kini PBT dan gambar Sebelum & Selepas.',
    featured_title: 'Tapak Warisan & Eko Terpilih',
    sites_search_ph: 'Cari tarikan (cth. Tanjung Piai, Sultan Ibrahim)...',
    all_districts: 'Semua Daerah',
    report_issue: 'Lapor Isu',
    reports_lodged: '{count} aduan direkodkan',
    governing_councils: 'Majlis Tempatan Bertanggungjawab',
    my_reports_title: 'Aduan Saya',
    total_submitted: 'Jumlah dihantar: {count}',
    new_btn: 'Baharu',
    all: 'Semua',
    report_page_title: 'Lapor Isu Pelancongan / Warisan',
    report_page_sub: 'Ambil gambar, tanda GPS, dan biarkan AI menghantar terus ke majlis Johor berkenaan.',
    sec_photos: '1. Gambar Bukti ({count}/5) *',
    take_photo: 'Ambil Foto',
    from_gallery: 'Dari Galeri',
    sec_gps: '2. Lokasi & GPS *',
    use_my_gps: 'Guna GPS Saya',
    sec_cat: '3. Kategori (Pengesanan AI)',
    ai_auto_detect: 'AI Kesan Automatik',
    sec_desc: '4. Penerangan Kejadian *',
    ai_preview_btn: 'Pratonton Klasifikasi & Haluan AI',
    submit_complaint_btn: 'Hantar Aduan Sekarang',
    auth_sign_in_title: 'Log Masuk ke Aplikasi JJJ',
    auth_register_title: 'Daftar Akaun Pelancong',
    auth_sign_in_btn: 'Log Masuk',
    auth_create_btn: 'Cipta Akaun',
    auth_demo_title: '⚡ Akaun Demo Pantas 1-Klik',
    notifications_title: 'Notifikasi',
    mark_all_read: 'Tandakan dibaca',
    no_notifications: 'Tiada notifikasi lagi.',
    mode_admin_active: 'Mod Komando Pegawai Aktif',
    mode_public_active: 'Mod Pelancong Awam Aktif',
    before_after_title: 'Gambar Sebelum & Selepas Pemulihan',
    before_label: 'Sebelum (Bukti Pengadu)',
    after_label: 'Selepas (Bukti PBT)',
    no_after: 'Menunggu gambar pengesahan pemulihan daripada pihak majlis.',
    verified_badge: 'Pemulihan Disahkan',
    sla_overdue: 'Lewat SLA',
    sla_breached_msg: 'Melebihi SLA (+{hours}j drpd had {target}j)',
    sla_within_msg: 'Dalam SLA (baki {hours}j drpd {target}j)',
    dup_nearby_title: 'Laporan Serupa Berdekatan ({no})',
    dup_nearby_desc: 'Dilaporkan sejauh {distance}m ({time}). Aduan akan dipautkan ke kes utama.',
    dup_master_banner: 'Dikelompokkan di bawah tiket utama {no} — Tindakan diselaraskan secara berpusat.',
    gis_title: 'Peta Titik Panas GIS Seluruh Johor',
    gis_sub: 'Taburan lokasi aduan di kesemua 10 daerah Johor',
    gis_open: 'Belum Selesai',
    gis_all: 'Semua Kes',
    gis_overdue: 'Lewat SLA',
    gis_cluster: 'Penanda Kluster',
    gis_heat: 'Peta Haba',
    admin_dash_title: 'Papan Pemuka Analitik',
    admin_queue_title: 'Senarai Aduan & Agihan',
    admin_manage_title: 'Pengurusan Direktori',
    admin_add_new: 'Tambah Baharu',
    admin_ai_batch: 'Haluan Pukal AI',
    admin_triage_assign: 'Nilai & Agih →',
    admin_trend_title: 'Aliran Masuk vs Penyelesaian',
    admin_cat_title: 'Taburan Kategori Isu',
    admin_dist_title: 'Jumlah Mengikut Daerah (10 Daerah)',
    admin_recent_title: 'Senarai Aduan Terkini',
    admin_assign_title: '1. Agih Bidang Kuasa Majlis (PBT)',
    admin_assign_btn: 'Sahkan Pengagihan',
    admin_status_title: '2. Kemas Kini Status & Maklum Pengguna',
    admin_status_btn: 'Kemas Kini Status & Maklum Pengguna',
    chat_title: 'Pembantu AI Pelancongan Johor',
    chat_sub: 'Info Tarikan • Pelbagai Bahasa • Aduan Pantas',
    chat_welcome: 'Selamat datang ke Tahun Melawat Johor 2026! Ketik kad fungsi di bawah atau butang pantas untuk mencuba:',
    chat_q1_short: '🏮 Waktu Buka',
    chat_q1: 'Bila Jalan Tan Hiok Nee tutup?',
    chat_q2_short: '💡 Lampu Rosak',
    chat_q2: 'Saya nampak lampu jalan rosak di sini',
    chat_q3_short: '🎨 Contengan',
    chat_q3: 'Ada vandalisme contengan di dinding warisan',
    chat_q4_short: '🗑️ Sampah Penuh',
    chat_q4: 'Tong sampah penuh melimpah di kawasan tarikan',
    chat_q5_short: '🤖 Fungsi AI',
    chat_q5: 'Apa yang anda boleh bantu?',
    chat_cap_1_t: '🏛️ Sejarah & Waktu Buka Tarikan',
    chat_cap_1_d: 'Semak sejarah & waktu lawatan mercu tanda Johor (Ketik untuk cuba)',
    chat_cap_2_t: '📸 Aduan Pantas GPS + Foto Terus',
    chat_cap_2_d: 'Ceritakan kerosakan atau vandalisme untuk buka kad GPS & muat naik foto',
    chat_cap_3_t: '🌐 Sokongan Pintar 3 Bahasa',
    chat_step_1: '① GPS',
    chat_step_2: '② Foto',
    chat_step_3: '③ Hantar',
    chat_placeholder: 'Tanya atau lapor isu (EN/BM/中文)...',
    chat_gps: 'Guna Lokasi GPS Semasa',
    chat_photo: 'Muat naik foto bukti (min 1)',
    chat_submit: 'Jana Tiket Aduan Terus',
    ai_ms_translation: 'Terjemahan Automatik AI (Bahasa Melayu PBT)',
    ai_native_reply: 'Terjemahan Automatik AI',
    loading_app: 'Memuatkan Jom Jaga Johor...',
    mode_admin: 'Admin',
    mode_public: 'Awam',
    cancel: 'Batal',
    save: 'Simpan',
    back: 'Kembali',
    edit: 'Sunting',
    delete: 'Padam',
    ok: 'OK',
    sign_in_required: 'Log Masuk Diperlukan',
    sign_in_report_sub: 'Sila log masuk dengan akaun pelancong atau penduduk untuk menghantar aduan.',
    go_to_login: 'Log Masuk / Daftar',
    my_reports_gate_title: 'Log Masuk untuk Lihat Aduan Anda',
    my_reports_gate_sub: 'Pantau kemas kini tindakan dan terima notifikasi daripada majlis tempatan Johor.',
    incident_details: 'Butiran Kejadian',
    assigned_council: 'Majlis Tempatan Bertanggungjawab',
    audit_timeline: 'Garis Masa Audit Status',
    pending_triage: 'Menunggu pengesahan operasi Tourism Johor.',
    open_gps: 'Buka GPS',
    updated_by: 'Dikemas kini oleh',
    unable_load: 'Gagal memuatkan butiran aduan.',
    no_attractions: 'Tiada tarikan sepadan dengan penapis.',
    district_suffix: 'Daerah',
    report_at_landmark: 'Lapor Isu di Tarikan Ini',
    linked_attraction: 'TARIKAN DIPAUTKAN',
    pick_on_map: 'Pilih di Peta Johor',
    pin_picker_title: 'Tanda Lokasi di Peta Jalan Johor',
    pin_picker_sub: 'Seret peta, cari tarikan, atau ketik + / - untuk zum.',
    pin_confirm_btn: 'Guna Lokasi Ini',
    pin_search_ph: 'Cari tarikan atau daerah Johor (cth. Desaru, Tan Hiok Nee)...',
    pin_drag_hint: 'Seret atau ketik peta untuk gerakkan pin',
    pin_resolving: 'Mengesan alamat jalan...',
    pin_autofill_addr: 'Isi alamat secara automatik daripada pin peta',
    pinned_gps_label: 'GPS Ditanda',
    location_ph: 'Alamat jalan atau mercu tanda (cth. Jalan Tan Hiok Nee, JB)',
    desc_ph: 'Terangkan vandalisme, laluan rosak, sampah atau bahaya keselamatan...',
    image_preview_hint: 'Semak foto di atas • Ketik X untuk tutup',
    gis_all_johor: 'Seluruh Johor',
    gis_review_case: 'Semak Kes →',
    urgent_cases_banner: '{count} Kes Kritikal / Tinggi Aktif — Ketik untuk Tindakan',
    sla_overdue_banner: '{count} Kes Lewat SLA — Ketik untuk Lihat',
    kpi_total: 'Jumlah Aduan',
    kpi_pending: 'Menunggu',
    kpi_review: 'Semakan',
    kpi_progress: 'Tindakan',
    kpi_resolved: 'Selesai',
    kpi_clearance: 'Kadar Selesai',
    btn_open_queue: 'Buka Senarai Aduan',
    btn_manage_dir: 'Urus Direktori',
    btn_export_csv: 'Eksport Laporan CSV',
    export_csv_done: 'Berjaya mengeksport {count} aduan ke CSV.',
    trend_sub: 'Kes diterima berbanding kes selesai',
    legend_received: 'Diterima',
    legend_resolved: 'Selesai',
    see_all: 'Lihat semua →',
    council_prefix: 'Majlis',
    unassigned: 'Belum Diagih',
    search_queue_ph: 'Cari no rujukan, pengadu, lokasi...',
    matching_count: '{count} aduan sepadan',
    tab_attractions: 'Tarikan',
    tab_councils: 'Majlis',
    tab_categories: 'Kategori',
    submitted_by: 'Dihantar oleh',
    clustered_dups: 'Laporan Berkelompok ({count}):',
    forgot_pw_link: 'Lupa Kata Laluan?',
    forgot_pw_title: 'Tetap Semula Kata Laluan',
    forgot_pw_sub: 'Masukkan e-mel berdaftar anda untuk menerima kod pengesahan 6 digit.',
    forgot_send_btn: 'Hantar Kod Pengesahan',
    reset_code_ph: 'Kod pengesahan 6 digit',
    new_pw_ph: 'Kata Laluan Baharu (min 6 aksara)',
    confirm_pw_ph: 'Sahkan Kata Laluan Baharu',
    reset_confirm_btn: 'Tetap Semula Kata Laluan',
    demo_code_hint: 'Kod Demo Tempatan: {code}',
    auth_sub_login: 'Log masuk sebagai Pelancong/Penduduk atau Pegawai PBT/Admin.',
    auth_sub_reg: 'Daftar dalam beberapa saat untuk membuat aduan di Johor.',
    live_notif_title: 'Kemas Kini Baharu PBT',
    ph_full_name: 'Nama Penuh',
    ph_email: 'Alamat E-mel',
    ph_phone: 'No Telefon (Pilihan)',
    ph_password: 'Kata Laluan',
    ph_confirm_password: 'Sahkan Kata Laluan',
    alert_error: 'Makluman',
    edit_profile_btn: 'Sunting Profil',
    sign_out_btn: 'Log Keluar',
    server_settings: 'Tetapan Pelayan API',
    quick_test: 'Ujian pantas:',
    pending_assignment: 'Menunggu Agihan',
    tap_view_timeline: 'Ketik untuk garis masa penuh →',
    how_sub: 'Setiap warga dan pelancong ialah duta untuk memelihara warisan sejarah Johor.',
    featured_eyebrow: 'MERCU TANDA WARISAN & EKO',
    view_all: 'Lihat semua →',
    details_btn: 'Butiran',
    cta_eyebrow: 'TAHUN MELAWAT JOHOR 2026',
    cta_title: 'Bantu Kekalkan Keindahan & Keselamatan Johor',
    cta_sub: 'Setiap aduan membawa perubahan. Muat naik bukti & GPS dalam masa kurang dua minit.',
    cta_btn: 'Hantar Aduan Sekarang',
    chat_ai_badge: 'PEMBANTU AI',
    chat_camera: 'Kamera',
    chat_gallery: 'Galeri',
    chat_signin_cta: 'Log Masuk untuk Lampir GPS & Foto →',
    chat_ticket_tap: 'Ketik untuk garis masa & butiran kes →',
    chat_loc_ph: 'Mercu tanda / nama jalan (pilihan)',
    ai_prediction: 'Ramalan AI',
    category_label: 'Kategori',
    smart_council: 'Majlis Pintar',
    report_submitted: 'Aduan Dihantar!',
    switch_to_register: 'Belum ada akaun? Daftar di sini',
    switch_to_login: 'Sudah ada akaun? Log masuk',
    role_admin: 'Pegawai / Admin',
    role_user: 'Pelancong / Penduduk',
    tap_switch_public: 'Ketik untuk tukar ke Mod Pelancong',
    tap_switch_admin: 'Ketik untuk tukar ke Papan Pemuka Admin',
    current_endpoint: 'Titik akhir semasa',
    save_url: 'Simpan URL',
    reset_url: 'Tetap Semula',
    admin_ai_card_title: '🤖 Penilaian & Haluan Pintar AI',
    untriaged: 'Belum Dinilai',
    suggested_cat: 'Kategori Dicadang',
    suggested_council: 'Majlis Dicadang',
    refresh_ai: 'Segar Semula AI',
    apply_route_ai: 'Guna & Agih',
    current_label: 'Semasa',
    assign_notes_ph: 'Catatan agihan (pilihan)...',
    status_remarks_ph: 'Catatan tindakan rasmi (min 5 aksara, diterjemah automatik)...',
    after_caption_ph: 'Catatan pemulihan (cth. Grafiti dibersihkan PBT)...',
    cases_suffix: 'kes',
    form_district: 'Daerah',
    form_name: 'Nama *',
    form_name_ph: 'Masukkan nama...',
    form_location: 'Alamat Lokasi *',
    form_location_ph: 'Alamat penuh...',
    form_lat: 'Latitud (Pilihan)',
    form_lng: 'Longitud (Pilihan)',
    form_image_url: 'URL Gambar (Pilihan)',
    form_contact_info: 'Maklumat Hubungan (Talian / E-mel)',
    form_description: 'Penerangan',
    confirm_delete: 'Sahkan Pemadaman',
    confirm_delete_msg: 'Padam "{name}"?',
    no_matching_complaints: 'Tiada aduan sepadan dengan penapis.',
    admin_ai_triaged_count: 'Dinilai AI: {done} / {total} kes',
    unable_analytics: 'Gagal memuatkan analitik admin.',
    retry: 'Cuba Lagi',
    no_monthly_data: 'Tiada data bulanan direkodkan lagi.',
    offline_banner: 'Pelayan tidak dapat dihubungi — Ketik untuk Tetapan API',
    test_conn_btn: 'Uji Sambungan',
    conn_ok: 'Berjaya disambung ({ms} ms)',
    conn_fail: 'Sambungan gagal: {msg}',
    server_url_hint: 'Masukkan domain HTTPS awam atau IP LAN tempatan (cth. http://192.168.x.x:8000/api/v1).',
    lodged_on: 'Difailkan pada',
    ai_class_routing: 'Klasifikasi & Haluan Pintar AI',
    tourism_issue: 'Isu Pelancongan',
    no_complaints_filter: 'Tiada aduan ditemui untuk penapis ini.',
    linked_dup_count: '+{count} dipautkan',
    err_reset_code_invalid: 'Sila masukkan kod pengesahan 6 digit.',
    err_pw_min_6: 'Kata laluan baharu sekurang-kurangnya 6 aksara.',
    err_pw_mismatch: 'Kata laluan pengesahan tidak sepadan dengan kata laluan baharu.',
  },
  zh: {
    ribbon: '2026 柔佛旅游年 — 携手保护历史古迹，共同举报破坏！',
    brand_sub_public: '柔佛旅游投诉与古迹保护系统',
    brand_sub_admin: '柔佛旅游执法与投诉指挥中心',
    tab_home: '首页',
    tab_sites: '景点',
    tab_report: '举报',
    tab_reports: '工单',
    tab_ai: 'AI 助理',
    tab_account: '我的',
    ai_card_badge: 'AI 智能客服 • 24/7 在线',
    ai_card_title: '柔佛旅游 AI 智能对话助理',
    ai_card_desc: '随时咨询景点历史与开放时间，或在聊天框直接定位拍照生成报修投诉工单。',
    ai_cap_info: '🏛️ 景点与开放时间',
    ai_cap_report: '📸 对话拍照报修',
    ai_cap_langs: '🌐 三语智能识别',
    ai_open_btn: '开启 AI 对话',
    tab_overview: '总览',
    tab_queue: '工单',
    tab_manage: '管理',
    status_Pending: '待审核',
    'status_Under Review': '审核中',
    'status_In Progress': '处理中',
    status_Resolved: '已修复',
    priority_Low: '低优先级',
    priority_Medium: '中优先级',
    priority_High: '高优先级',
    priority_Critical: '紧急危险',
    hero_badge: '2026 柔佛旅游年重点行动',
    hero_title_1: '守护历史古迹，',
    hero_title_2: 'Jom Jaga Johor!',
    hero_desc: '发现古迹涂鸦或旅游设施损坏？拍照、GPS 定位并智能派单至柔佛地方市议会。',
    cta_lodge: '立即提交投诉',
    cta_explore: '浏览柔佛景点',
    watch_title: '全柔佛旅游监管实时看板',
    watch_sub: '已联动全州 10 县区与 15 个地方市议会',
    watch_live: '实时',
    watch_total: '累计案件',
    watch_resolved: '已解决',
    watch_sites: '受监管景点',
    watch_progress: '处理中',
    track_title: '公众工单进度追踪',
    track_hint: '已有投诉工单编号？无需登录即可实时追踪市议会处理进度。',
    track_placeholder: '输入编号（如 CMP-2026-0001）',
    track_btn: '查询',
    how_eyebrow: '三步快速举报流程',
    how_title: 'Jom Jaga Johor 服务流程',
    step1_title: '1. 拍照定位',
    step1_desc: '上传现场破坏照片并自动采集精确 GPS 坐标。',
    step2_title: '2. AI 智能派单',
    step2_desc: '多语言理解问题并精准派给全柔 15 个地方市议会。',
    step3_title: '3. 整改前后对比',
    step3_desc: '实时查看市议会母语回执与修复前后对比照片。',
    featured_title: '精选历史古迹与生态景区',
    sites_search_ph: '搜索景点（如 Tanjung Piai, Sultan Ibrahim）...',
    all_districts: '全部县区',
    report_issue: '立即举报',
    reports_lodged: '已累计 {count} 条举报',
    governing_councils: '管辖地方市议会 (PBT)',
    my_reports_title: '我的举报记录',
    total_submitted: '共提交：{count} 笔',
    new_btn: '新建',
    all: '全部',
    report_page_title: '举报古迹破坏或旅游设施问题',
    report_page_sub: '拍照取证并获取 GPS 定位，系统 AI 将自动分类并智能派往对应柔佛市议会。',
    sec_photos: '1. 现场取证照片 ({count}/5) *',
    take_photo: '立即拍照',
    from_gallery: '相册选择',
    sec_gps: '2. GPS 坐标与地址 *',
    use_my_gps: '获取当前定位',
    sec_cat: '3. 问题分类（支持 AI 自动识别）',
    ai_auto_detect: 'AI 智能识别',
    sec_desc: '4. 现场情况详细描述 *',
    ai_preview_btn: 'AI 智能分类与派单预览',
    submit_complaint_btn: '立即提交投诉工单',
    auth_sign_in_title: '登录 JJJ 移动门户',
    auth_register_title: '注册游客账号',
    auth_sign_in_btn: '立即登录',
    auth_create_btn: '创建账号',
    auth_demo_title: '⚡ 一键体验演示账号',
    notifications_title: '系统通知',
    mark_all_read: '全部标为已读',
    no_notifications: '暂无系统通知。',
    mode_admin_active: '当前为执法官员管理模式',
    mode_public_active: '当前为游客/公众模式',
    before_after_title: '整改前后照片对比（Before & After）',
    before_label: '整改前（游客现场取证）',
    after_label: '整改后（市议会修复验收）',
    no_after: '暂无整改后验收照片，等待执法人员上传。',
    verified_badge: '已上传验收照',
    sla_overdue: '已超时',
    sla_breached_msg: 'SLA 已超时（逾期 {hours}h / 上限 {target}h）',
    sla_within_msg: '时效正常（剩余 {hours}h / 上限 {target}h）',
    dup_nearby_title: '附近已有类似举报 ({no})',
    dup_nearby_desc: '距离此处 {distance} 米处已有同类工单（{time}），提交后将自动关联主工单避免重复出队。',
    dup_master_banner: '本工单已自动聚类至主工单 {no} — 由市议会统一合并处置。',
    gis_title: '全柔佛 GIS 投诉热力与分布图',
    gis_sub: '按状态与 SLA 预警实时展示全州 10 县市坐标热点',
    gis_open: '仅未结案',
    gis_all: '全部工单',
    gis_overdue: 'SLA 超时',
    gis_cluster: '点位聚合',
    gis_heat: '热力分布',
    admin_dash_title: '全州态势分析看板',
    admin_queue_title: '投诉受理与分派队列',
    admin_manage_title: '基础名录与配置管理',
    admin_add_new: '新增',
    admin_ai_batch: 'AI 批量派单',
    admin_triage_assign: '审核与派单 →',
    admin_trend_title: '月度受理与结案趋势',
    admin_cat_title: '问题分类占比分布',
    admin_dist_title: '全柔 10 县市投诉量对比',
    admin_recent_title: '最新待处理工单队列',
    admin_assign_title: '1. 指派管辖市议会 (PBT)',
    admin_assign_btn: '确认派单指派',
    admin_status_title: '2. 更新工单状态并通知游客',
    admin_status_btn: '更新状态并推送母语通知',
    chat_title: '柔佛旅游 AI 小助理',
    chat_sub: '景点问答 • 多语言互译 • 对话式一键报修',
    chat_welcome: '你好！欢迎来到 2026 柔佛旅游年。点选下方功能卡片或快捷按钮，立刻体验我的能力：',
    chat_q1_short: '🏮 景点时间',
    chat_q1: '陈旭年文化街几点关门？',
    chat_q2_short: '💡 路灯损坏',
    chat_q2: '我在这边看到有路灯坏了',
    chat_q3_short: '🎨 举报涂鸦',
    chat_q3: '古迹墙面上有破坏涂鸦',
    chat_q4_short: '🗑️ 垃圾溢满',
    chat_q4: '景点垃圾桶溢满需要清理',
    chat_q5_short: '🤖 AI 能做什么',
    chat_q5: '你能做什么？',
    chat_cap_1_t: '🏛️ 景点历史与开放时间',
    chat_cap_1_d: '查询柔佛23个热门景点历史背景与游玩建议时间（点击试问）',
    chat_cap_2_t: '📸 对话式 GPS + 拍照一键报修',
    chat_cap_2_d: '直接描述涂鸦、路灯损坏或垃圾，AI 自动分类并弹出定位拍照卡',
    chat_cap_3_t: '🌐 三语智能识别与自动回复',
    chat_step_1: '① GPS定位',
    chat_step_2: '② 传照片',
    chat_step_3: '③ 一键提交',
    chat_placeholder: '输入问题或现场情况（中/英/巫）...',
    chat_gps: '获取当前 GPS 定位',
    chat_photo: '上传现场照片（至少 1 张）',
    chat_submit: '对话式生成投诉工单',
    ai_ms_translation: 'AI 自动翻译（标准马来文供 PBT 审阅）',
    ai_native_reply: 'AI 自动翻译',
    loading_app: '正在加载 Jom Jaga Johor...',
    mode_admin: '官员端',
    mode_public: '游客端',
    cancel: '取消',
    save: '保存',
    back: '返回',
    edit: '编辑',
    delete: '删除',
    ok: '确定',
    sign_in_required: '请先登录账号',
    sign_in_report_sub: '请使用游客或居民账号登录，即可提交投诉与上传现场证据照片。',
    go_to_login: '前往登录 / 注册',
    my_reports_gate_title: '登录后查看个人投诉记录',
    my_reports_gate_sub: '实时跟踪市议会维修进度并接收系统通知。',
    incident_details: '现场事件详情',
    assigned_council: '指派处理的地方市议会',
    audit_timeline: '状态变更审计时间轴',
    pending_triage: '等待柔佛旅游局运营中心审阅与分派。',
    open_gps: '在地图打开 GPS',
    updated_by: '处理人',
    unable_load: '无法加载该投诉工单详情。',
    no_attractions: '没有符合筛选条件的景点。',
    district_suffix: '县',
    report_at_landmark: '举报此景点问题',
    linked_attraction: '已关联景点',
    pick_on_map: '在柔佛地图选点',
    pin_picker_title: '在柔佛实景街道地图上定位',
    pin_picker_sub: '可拖动街道地图、搜索景点或点 + / - 缩放定位。',
    pin_confirm_btn: '使用当前位置',
    pin_search_ph: '搜索柔佛景点或县区（如 Desaru, Tan Hiok Nee）...',
    pin_drag_hint: '拖动或点击街道地图移动红标',
    pin_resolving: '正在解析当前街道地址...',
    pin_autofill_addr: '自动根据地图定位填充地址栏',
    pinned_gps_label: '当前标定 GPS',
    location_ph: '街道地址或地标（如 Jalan Tan Hiok Nee, JB）',
    desc_ph: '请描述古迹涂鸦、损坏步道、垃圾或安全隐患（支持中/英/巫）...',
    image_preview_hint: '点击左右箭头切换图片 • 点击右上角关闭',
    gis_all_johor: '全柔佛州',
    gis_review_case: '查看处理 →',
    urgent_cases_banner: '当前有 {count} 笔紧急/高优先级工单待处理 — 点击查看',
    sla_overdue_banner: '{count} 笔工单已超出 SLA 时效 — 点击优先处理',
    kpi_total: '累计工单',
    kpi_pending: '待审核',
    kpi_review: '审核中',
    kpi_progress: '处理中',
    kpi_resolved: '已修复',
    kpi_clearance: '结案率',
    btn_open_queue: '进入工单队列',
    btn_manage_dir: '名录配置管理',
    btn_export_csv: '导出 CSV 报表',
    export_csv_done: '已成功生成 {count} 笔工单的 CSV 报表。',
    trend_sub: '每月受理数量与完成修复对比',
    legend_received: '受理',
    legend_resolved: '完成',
    see_all: '查看全部 →',
    council_prefix: '市议会',
    unassigned: '未分配',
    search_queue_ph: '搜索工单号、举报人、地址...',
    matching_count: '共匹配 {count} 笔工单',
    tab_attractions: '景点名录',
    tab_councils: '地方议会',
    tab_categories: '投诉分类',
    submitted_by: '提交人',
    clustered_dups: '已合并同类关联工单 ({count})：',
    forgot_pw_link: '忘记密码？',
    forgot_pw_title: '重置账号密码',
    forgot_pw_sub: '输入注册邮箱以获取 6 位数字验证码。',
    forgot_send_btn: '发送验证码',
    reset_code_ph: '6 位数字验证码',
    new_pw_ph: '新密码（至少 6 位）',
    confirm_pw_ph: '确认新密码',
    reset_confirm_btn: '确认重置密码',
    demo_code_hint: '本地演示验证码：{code}',
    auth_sub_login: '支持游客/居民账号或地方市议会官员登录。',
    auth_sub_reg: '几秒即可完成注册，随时随地举报问题。',
    live_notif_title: '市议会最新通知',
    ph_full_name: '姓名',
    ph_email: '电子邮箱',
    ph_phone: '手机号码（选填）',
    ph_password: '密码',
    ph_confirm_password: '确认密码',
    alert_error: '提示',
    edit_profile_btn: '编辑资料',
    sign_out_btn: '退出登录',
    server_settings: 'API 服务器地址设置',
    quick_test: '快速查询：',
    pending_assignment: '待分派处理',
    tap_view_timeline: '点击查看完整处理进度 →',
    how_sub: '每位居民与游客都是守护柔佛历史风貌与清洁环境的行动大使。',
    featured_eyebrow: '历史古迹与生态地标',
    view_all: '查看全部 →',
    details_btn: '详情',
    cta_eyebrow: '2026 柔佛旅游年',
    cta_title: '携手共建洁净安全的美丽柔佛',
    cta_sub: '每一次举报都在改善旅游体验。只需不到两分钟即可上传照片与 GPS 坐标。',
    cta_btn: '立即提交举报',
    chat_ai_badge: 'AI 智能助理',
    chat_camera: '拍照',
    chat_gallery: '相册',
    chat_signin_cta: '登录后即可上传照片和 GPS →',
    chat_ticket_tap: '点击查看工单进度与详情 →',
    chat_loc_ph: '补充地标或街道名称（选填）',
    ai_prediction: 'AI 智能研判',
    category_label: '分类',
    smart_council: '智能派单议会',
    report_submitted: '投诉提交成功！',
    switch_to_register: '还没有账号？点击这里注册',
    switch_to_login: '已有账号？返回登录',
    role_admin: '执法官员 / 管理员',
    role_user: '游客 / 本地居民',
    tap_switch_public: '点击切换回公众游客界面',
    tap_switch_admin: '点击切换至管理员指挥中心',
    current_endpoint: '当前接口地址',
    save_url: '保存地址',
    reset_url: '恢复默认',
    admin_ai_card_title: '🤖 AI 智能分诊与派单建议',
    untriaged: '未评估',
    suggested_cat: 'AI 建议分类',
    suggested_council: 'AI 建议市议会',
    refresh_ai: '重新分析',
    apply_route_ai: '采纳并派单',
    current_label: '当前指派',
    assign_notes_ph: '分派备注说明（选填）...',
    status_remarks_ph: '官方处理回复（至少 5 字，系统会自动互译通知游客）...',
    after_caption_ph: '整改说明（如：市议会已清理完毕）...',
    cases_suffix: '笔',
    form_district: '所属县区',
    form_name: '名称 *',
    form_name_ph: '请输入名称...',
    form_location: '位置地址 *',
    form_location_ph: '完整地址...',
    form_lat: '纬度（选填）',
    form_lng: '经度（选填）',
    form_image_url: '图片链接（选填）',
    form_contact_info: '联系方式（热线 / 邮箱）',
    form_description: '详细说明',
    confirm_delete: '确认删除',
    confirm_delete_msg: '确定要删除“{name}”吗？',
    no_matching_complaints: '没有符合当前条件的投诉工单。',
    admin_ai_triaged_count: 'AI 已分诊：{done} / {total} 笔工单',
    unable_analytics: '无法加载后台统计数据。',
    retry: '重试',
    no_monthly_data: '暂无月度统计数据。',
    offline_banner: '无法连接后端服务器 — 点击前往设置公网 HTTPS 或局域网地址',
    test_conn_btn: '测试连接',
    conn_ok: '连接成功（延迟 {ms} ms）',
    conn_fail: '连接失败：{msg}',
    server_url_hint: '支持粘贴公网 HTTPS 域名（如 https://xxx.trycloudflare.com）或电脑局域网 IP（系统会自动补全 /api/v1）。',
    lodged_on: '提交时间：',
    ai_class_routing: 'AI 智能分类与派单路由',
    tourism_issue: '旅游投诉案件',
    no_complaints_filter: '当前筛选条件下暂无投诉工单。',
    linked_dup_count: '已关联 +{count}',
    err_reset_code_invalid: '请输入 6 位数字验证码。',
    err_pw_min_6: '新密码至少需要 6 位字符。',
    err_pw_mismatch: '重复密码与新密码不相同。',
  },
};

const CATEGORY_MAP: Record<string, { ms: string; zh: string }> = {
  'Vandalism & Heritage Defacement': {
    ms: 'Vandalisme & Pencemaran Warisan',
    zh: '古迹涂鸦与文物破坏',
  },
  'Littering & Waste Management': {
    ms: 'Pembuangan Sampah & Sisa',
    zh: '乱扔垃圾与卫生管理',
  },
  'Facility & Infrastructure Damage': {
    ms: 'Kerosakan Kemudahan & Infrastruktur',
    zh: '公共设施与基础设施损坏',
  },
  'Environmental Pollution': {
    ms: 'Pencemaran Alam Sekitar',
    zh: '环境与水源污染',
  },
  'Overcrowding & Safety Hazards': {
    ms: 'Kesesakan & Bahaya Keselamatan',
    zh: '人潮拥挤与安全隐患',
  },
  'Tourism Service & Pricing Malpractice': {
    ms: 'Salah Laku Perkhidmatan & Harga Pelancongan',
    zh: '旅游欺诈与乱收费行为',
  },
};

const CATEGORY_DESC_MAP: Record<string, { ms: string; zh: string }> = {
  'Vandalism & Heritage Defacement': {
    ms: 'Vandalisme contengan, kerosakan fizikal, papan tanda dicalar atau kerosakan disengajakan ke atas monumen dan bangunan warisan.',
    zh: '涂鸦破坏、建筑墙体损伤、纪念铭牌刮花或对历史古迹、文物及文化遗产建筑的蓄意破坏。',
  },
  'Littering & Waste Management': {
    ms: 'Sampah tidak dikutip, tong sampah melimpah, pembuangan plastik dan laluan pantai atau hutan yang tidak bersih.',
    zh: '垃圾未及时清理、垃圾桶溢满、随意丢弃塑料废弃物以及海滩或森林步道卫生恶劣。',
  },
  'Facility & Infrastructure Damage': {
    ms: 'Laluan kayu rosak, pagar keselamatan hilang, tandas awam rosak, papan arah rosak dan lampu jalan warisan tidak menyala.',
    zh: '木栈道破损、安全护栏缺失、公共洗手间损坏、景区指示牌故障及老街/公园路灯不亮。',
  },
  'Environmental Pollution': {
    ms: 'Pelepasan kumbahan haram, pencemaran air di kawasan tarikan, pembuangan bahan kimia dan pembakaran terbuka.',
    zh: '非法排污、旅游景区水域污染、化学废弃物倾倒及自然保护区周边露天焚烧。',
  },
  'Overcrowding & Safety Hazards': {
    ms: 'Laluan kecemasan terhalang, struktur bangunan berisiko runtuh, longkang terbuka dan ketiadaan kawalan aliran pengunjung.',
    zh: '消防通道受阻、建筑结构存在严重安全隐患、敞开式排水沟渠及缺少人流疏导护栏。',
  },
  'Tourism Service & Pricing Malpractice': {
    ms: 'Kegiatan ulat tiket haram, caj parkir melampau tanpa kebenaran, pemandu pelancong tidak berlesen dan kutipan bayaran mengelirukan.',
    zh: '非法拉客宰客、擅自收取高额停车费、无证导游从业及误导性旅游收费行为。',
  },
};

const DISTRICT_ZH_MAP: Record<string, string> = {
  'Johor Bahru': '新山 (Johor Bahru)',
  'Batu Pahat': '峇株巴辖 (Batu Pahat)',
  Kluang: '居銮 (Kluang)',
  'Kota Tinggi': '哥打丁宜 (Kota Tinggi)',
  Kulai: '古来 (Kulai)',
  Mersing: '丰盛港 (Mersing)',
  Muar: '麻坡 (Muar)',
  Pontian: '笨珍 (Pontian)',
  Segamat: '昔加末 (Segamat)',
  Tangkak: '东甲 (Tangkak)',
};

const PRIORITY_WORD_MAP: Record<string, { ms: string; zh: string }> = {
  Critical: { ms: 'Kritikal', zh: '紧急 Critical' },
  High: { ms: 'Tinggi', zh: '高优先级' },
  Medium: { ms: 'Sederhana', zh: '中优先级' },
  Low: { ms: 'Rendah', zh: '低优先级' },
};

const ATTRACTION_LOCALE_MAP: Record<
  string,
  { msName: string; zhName: string; msDesc: string; zhDesc: string }
> = {
  'Sultan Ibrahim Building (Bukit Timbalan)': {
    msName: 'Bangunan Sultan Ibrahim (Bukit Timbalan)',
    zhName: '苏丹依布拉欣大楼（皇家山）',
    msDesc: 'Mercu tanda pentadbiran diraja bersejarah dibina pada tahun 1940 yang menggabungkan seni bina Saracenik dan klasik Inggeris menghadap Selat Johor.',
    zhDesc: '建于 1940 年的历史皇家行政地标，融合撒拉逊与英式古典建筑风格，俯瞰柔佛海峡。',
  },
  'Istana Besar & Royal Abu Bakar Museum': {
    msName: 'Istana Besar & Muzium Diraja Abu Bakar',
    zhName: '柔佛大皇宫与皇家阿布峇卡博物馆',
    msDesc: 'Dibina atas titah Sultan Sir Abu Bakar pada tahun 1866, istana agung ini menempatkan alat kebesaran diraja, artifak antik dan khazanah negeri Johor.',
    zhDesc: '由苏丹阿布峇卡于 1866 年下令建造的宏伟皇宫，馆内珍藏柔佛王室御用文物与历史瑰宝。',
  },
  'Tan Hiok Nee Cultural & Heritage Street': {
    msName: 'Jalan Budaya & Warisan Tan Hiok Nee',
    zhName: '陈旭年文化老街',
    msDesc: 'Jalan bersejarah yang dinamakan sempena tokoh perintis Johor, menampilkan rumah kedai pra-perang, kedai roti tradisional, galeri antik dan acara kebudayaan.',
    zhDesc: '以柔佛先贤命名的活力历史文化街区，保留战前南洋骑楼老店、传统古早味烘焙、古董画廊与民俗节庆活动。',
  },
  'Sultan Abu Bakar State Mosque': {
    msName: 'Masjid Negeri Sultan Abu Bakar',
    zhName: '苏丹阿布峇卡州立清真寺',
    msDesc: 'Masjid bersejarah di atas bukit yang dibina pada tahun 1900 dengan gabungan seni bina kolonial Victoria dan motif Moor klasik.',
    zhDesc: '建于 1900 年的山顶历史清真寺，巧妙融合维多利亚殖民风与古典摩尔式建筑艺术。',
  },
  'Perigi Batu Pahat (Chiseled Rock Well)': {
    msName: 'Perigi Batu Pahat (Perigi Terpahat)',
    zhName: '峇株巴辖古凿石井',
    msDesc: 'Perigi bersejarah abad ke-15 yang dipahat pada batu pejal oleh tentera Siam selepas gagal menyerang Melaka; asal usul nama bandar "Batu Pahat".',
    zhDesc: '15 世纪由退兵暹罗军队在花岗岩上凿出的历史古井，也是“峇株巴辖（凿石）”地名的由来。',
  },
  'Minyak Beku Heritage Lighthouse & Coastal Pier': {
    msName: 'Rumah Api Warisan Minyak Beku & Jeti Pantai',
    zhName: '米那务固百年灯塔与海滨码头',
    msDesc: 'Tanjung pantai indah dengan rumah api zaman kolonial menghadap Selat Melaka, terkenal untuk memancing dan penerokaan warisan budaya.',
    zhDesc: '俯瞰马六甲海峡的秀丽海岬与殖民时期灯塔，深受海钓客及历史古迹爱好者欢迎。',
  },
  'Kluang Heritage Railway Station & RailCoffee': {
    msName: 'Stesen Keretapi Warisan Kluang & RailCoffee',
    zhName: '居銮历史火车站与火车头咖啡店',
    msDesc: 'Stesen kereta api kolonial Tanah Melayu yang dibuka pada tahun 1915, terkenal dengan roti bakar arang asli dan kopi tradisional.',
    zhDesc: '1915 年启用的英殖民古迹火车站，以炭烤传统面包与百年古早味南洋咖啡闻名全马。',
  },
  'Gunung Lambak Eco-Recreation Forest': {
    msName: 'Hutan Eko-Rimba Gunung Lambak',
    zhName: '南峇山生态森林公园',
    msDesc: 'Hutan simpan gunung berkembar setinggi 510 meter dengan denai hutan hujan primer, jambatan gantung dan kepelbagaian spesies burung.',
    zhDesc: '海拔 510 米的双峰生态保护区，拥有原始热带雨林步道、空中吊桥与丰富鸟类生态。',
  },
  'Kota Johor Lama Historical Defense Fort': {
    msName: 'Kubu Pertahanan Sejarah Kota Johor Lama',
    zhName: '旧柔佛古城堡遗址',
    msDesc: 'Pusat pemerintahan bersejarah Kesultanan Johor yang berkubu batu (Kota Batu) selepas kejatuhan Melaka pada 1511, menghadap Sungai Johor.',
    zhDesc: '1511 年马六甲王朝沦陷后柔佛帝国的石砌古城都城遗址，扼守柔佛河畔。',
  },
  'Kota Tinggi Waterfalls': {
    msName: 'Air Terjun Kota Tinggi',
    zhName: '哥打丁宜龙望瀑布',
    msDesc: 'Air terjun terkenal di kaki Gunung Muntahak dengan kolam mandi semula jadi yang sejuk dan flora hutan hujan yang subur.',
    zhDesc: '位于蒙达哈山脚下的著名天然雨林瀑布景区，拥有清凉山泉泳池与茂密植被。',
  },
  'Desaru Coast & Heritage Fishing Village': {
    msName: 'Pantai Desaru & Kampung Nelayan Warisan',
    zhName: '迪沙鲁海岸与传统渔村',
    msDesc: 'Persisiran pantai pasir keemasan sepanjang 22 kilometer yang dipadukan dengan perkampungan nelayan Melayu tradisional serta ekosistem marin.',
    zhDesc: '绵延 22 公里的金色沙滩海岸线，融合传统马来渔村风情与丰富海洋生态。',
  },
  'Gunung Pulai Nature Reserve & Cascades': {
    msName: 'Hutan Simpan Alam Semula Jadi & Jeram Gunung Pulai',
    zhName: '蒲莱山自然保护区与溪流瀑布',
    msDesc: 'Kawasan tadahan air hutan dara terlindung setinggi 654 meter dengan menara telekomunikasi bersejarah dan anak sungai hutan yang jernih.',
    zhDesc: '海拔 654 米的原生集水雨林保护区，保留历史电信塔与清澈山间溪流。',
  },
  'Putuo Village Bamboo Forest & Sanctuary': {
    msName: 'Hutan Buluh & Pusat Budaya Kampung Putuo',
    zhName: '古来普陀村竹林文化园区',
    msDesc: 'Pusat budaya seluas 43 ekar yang mempesonakan dengan rumpun buluh yang subur, pokok hajat lama dan arca seni kerohanian.',
    zhDesc: '占地 43 英亩的静谧竹林人文秘境，设有翠绿竹海步道、百年许愿树与艺术装置。',
  },
  'Mersing Harbour Centre & Pulau Tioman Jetty': {
    msName: 'Pusat Pelabuhan Mersing & Jeti Pulau Tioman',
    zhName: '丰盛港海港中心与刁曼岛码头',
    msDesc: 'Pintu masuk maritim bersejarah yang menghubungkan tanah besar ke Pulau Tioman, Pulau Rawa dan Taman Laut Sultan Iskandar.',
    zhDesc: '连接马来半岛与刁曼岛、拉哇岛及苏丹依斯干达海洋公园的百年航运门户。',
  },
  'Pantai Penyabong Heritage Fishermen Bay': {
    msName: 'Teluk Nelayan Warisan Pantai Penyabong',
    zhName: '兴楼云冰柏雅梦传统渔港海湾',
    msDesc: 'Teluk pantai tenang yang terkenal dengan jeti kayu tradisional, formasi batu karang pantai dan makanan laut tempatan yang segar.',
    zhDesc: '以传统木栈桥、海岸奇岩景观与地道海鲜风味著称的宁静渔村海湾。',
  },
  'Muar Royal Heritage Walk & Pre-War Architecture': {
    msName: 'Jejak Warisan Diraja Muar & Seni Bina Pra-Perang',
    zhName: '麻坡香妃皇城老街与战前南洋建筑群',
    msDesc: 'Bandar Maharani Bandar Diraja yang menampilkan deretan rumah kedai Art Deco tahun 1920-an dan klasik Selat yang terpelihara indah serta seni mural.',
    zhDesc: '香妃皇城保留完好的 1920 年代装饰艺术（Art Deco）与海峡战前骑楼老街及壁画艺术区。',
  },
  'Tanjung Emas Waterfront & Sultan Ismail Esplanade': {
    msName: 'Taman Rekreasi Tanjung Emas & Persiaran Sultan Ismail',
    zhName: '麻坡黄金丹绒滨河公园',
    msDesc: 'Taman tepi sungai diraja di muara Sungai Muar menghadap Selat Melaka, lengkap dengan taman landskap indah dan perkhidmatan pelayaran sungai.',
    zhDesc: '麻河汇入马六甲海峡的皇家滨海公园，园林绿意盎然并设有游船观光码头。',
  },
  'Tanjung Piai National Park (Southernmost Tip of Mainland Asia)': {
    msName: 'Taman Negara Tanjung Piai (Penghujung Selatan Benua Asia)',
    zhName: '丹绒比艾国家公园（亚洲大陆最南端）',
    msDesc: 'Titik paling selatan benua Asia dengan monumen glob ikonik serta kawasan paya bakau Ramsar yang diiktiraf antarabangsa.',
    zhDesc: '亚洲大陆最南端地理坐标地标所在，建有地球仪纪念碑及国际拉姆萨尔红树林湿地保护区。',
  },
  'Pulau Kukup Mangrove National Park': {
    msName: 'Taman Negara Paya Bakau Pulau Kukup',
    zhName: '龟咯岛红树林国家公园',
    msDesc: 'Salah satu pulau paya bakau tidak berpenghuni terbesar di dunia, dilengkapi laluan papan kayu bertingkat dan menara pemerhati.',
    zhDesc: '全球最大的无人居住红树林海岛之一，建有高架木栈道与红树林观鸟瞭望塔。',
  },
  'Air Terjun Sungai Bantang (Bekok)': {
    msName: 'Air Terjun Sungai Bantang (Bekok)',
    zhName: '彼咯双溪班登生态瀑布',
    msDesc: 'Hutan lipur yang tenang dengan air terjun bertingkat yang jernih, tapak perkhemahan dan pintu masuk ke hutan hujan Endau-Rompin.',
    zhDesc: '溪水清澈见底的多层森林瀑布景区，设有露营营地并通往古老兴楼云冰雨林。',
  },
  'Dataran Segamat & Historical Clock Tower': {
    msName: 'Dataran Segamat & Menara Jam Bersejarah',
    zhName: '昔加末广场与百年纪念钟楼',
    msDesc: 'Dataran sivik bersejarah yang menampilkan menara jam istiadat diraja dan monumen peringatan warisan daerah Segamat.',
    zhDesc: '昔加末地标市民广场，矗立着见证地方历史记忆的皇家纪念钟楼与文物碑铭。',
  },
  'Gunung Ledang National Park (Sagil Entrance)': {
    msName: 'Taman Negara Gunung Ledang (Pintu Sagil)',
    zhName: '金山国家公园（沙吉入口）',
    msDesc: 'Gunung Ophir yang penuh legenda Puteri Gunung Ledang (1,276 m), kaya dengan flora hutan gunung dan air terjun yang menyegarkan.',
    zhDesc: '海拔 1,276 米的传奇金山（金山公主传说发源地），拥有高山植物群落与天然瀑布。',
  },
  'Tangkak Cultural Textile & Heritage Quarter': {
    msName: 'Kuarters Tekstil Budaya & Warisan Tangkak',
    zhName: '东甲布庄文化与传统织染街区',
    msDesc: 'Pekan pasar budaya terkenal di seluruh Malaysia dengan tenunan fabrik warisan, koleksi batik serta sajian tradisi tempatan.',
    zhDesc: '闻名全马的传统纺织布庄名镇，汇集精致娘惹与峇迪布艺及地道风味美食。',
  },
};

interface LocaleContextValue {
  locale: AppLocale;
  setLocale: (next: AppLocale) => void;
  t: (key: string, params?: Record<string, string | number>) => string;
  tCategory: (name?: string | null) => string;
  tCategoryDesc: (categoryName?: string | null, fallback?: string | null) => string;
  tDistrict: (name?: string | null) => string;
  tAttractionName: (name?: string | null) => string;
  tAttractionDesc: (name?: string | null, fallback?: string | null) => string;
  tAiReasoning: (raw?: string | null) => string;
  tSystemRemarks: (raw?: string | null) => string;
  tNotification: (raw?: string | null) => string;
  tContactInfo: (raw?: string | null) => string;
}

const LocaleContext = createContext<LocaleContextValue | undefined>(undefined);

export function LocaleProvider({ children }: { children: React.ReactNode }) {
  const [locale, setLocaleState] = useState<AppLocale>('en');

  useEffect(() => {
    AsyncStorage.getItem(LOCALE_STORAGE_KEY).then((saved) => {
      if (saved === 'en' || saved === 'ms' || saved === 'zh') {
        setLocaleState(saved);
      }
    });
  }, []);

  const setLocale = (next: AppLocale) => {
    setLocaleState(next);
    AsyncStorage.setItem(LOCALE_STORAGE_KEY, next).catch(() => {});
  };

  const t = (key: string, params?: Record<string, string | number>): string => {
    let text = DICTIONARY[locale]?.[key] || DICTIONARY.en[key] || key;
    if (params) {
      Object.entries(params).forEach(([k, v]) => {
        text = text.replace(new RegExp(`\\{${k}\\}`, 'g'), String(v));
      });
    }
    return text;
  };

  const tCategory = (name?: string | null): string => {
    if (!name) return '';
    if (locale === 'en') return name;
    return CATEGORY_MAP[name]?.[locale] ?? name;
  };

  const tCategoryDesc = (categoryName?: string | null, fallback?: string | null): string => {
    if (locale === 'en' || !categoryName) return fallback ?? '';
    return CATEGORY_DESC_MAP[categoryName]?.[locale] ?? (fallback ?? '');
  };

  const tDistrict = (name?: string | null): string => {
    if (!name) return '';
    if (locale === 'zh') return DISTRICT_ZH_MAP[name] ?? name;
    return name;
  };

  const tAiReasoning = (raw?: string | null): string => {
    if (!raw) return '';
    if (locale === 'en') return raw;

    let out = raw;
    if (locale === 'zh') {
      out = out
        .replace(/Detected signals:\s*/gi, '识别关键词：')
        .replace(/Classified by contextual baseline analysis\.?\s*/gi, '基于语义上下文基线分析完成分类')
        .replace(/No explicit hazard keywords detected;\s*/gi, '未检测到特定险情关键词，')
        .replace(/\.?\s*Assigned (Critical|High|Medium|Low) priority\.?/gi, (_, p: string) => `；AI 判定优先级为【${PRIORITY_WORD_MAP[p]?.zh ?? p}】`)
        .replace(/\b(Critical|High|Medium|Low) urgency(?:\s+assigned)?\.?/gi, (_, p: string) => `判定优先级为【${PRIORITY_WORD_MAP[p]?.zh ?? p}】`)
        .replace(/\s*Routed via landmark '([^']+)' \(([^)]+)\) to ([^.]+)\.?/gi, (_, lm: string, dist: string, auth: string) => `；已关联景区「${lm}」（${tDistrict(dist)}），自动派单至【${auth}】。`)
        .replace(/\s*Matched location context \('([^']+)'\) to ([^.]+)\.?/gi, '；按位置上下文关键词（"$1"）匹配派单至【$2】。')
        .replace(/\s*Routed via district jurisdiction \(([^)]+)\) to ([^.]+)\.?/gi, (_, dist: string, auth: string) => `；按所属县区管辖权（${tDistrict(dist)}）派单至【${auth}】。`)
        .replace(/\s*Geospatial GPS routing placed pin ([0-9.]+ km) from (.+?) zone\.?/gi, '；GPS 空间距离匹配距【$2】辖区约 $1。')
        .replace(/\s*Routed to primary state gateway council \(([^)]+)\)\.?/gi, '；按默认州属主窗口派单至【$1】。')
        .replace(/\s*Linked to attraction '([^']+)' managed by ([^.]+)\.?/gi, '；关联景区「$1」，归属【$2】管辖。')
        .replace(/\s*Routed to ([^.]+?) via landmark & district jurisdiction\.?/gi, '；按地标及县区规则派单至【$1】。');
      return out.replace(/^；+/, '');
    }

    out = out
      .replace(/Detected signals:\s*/gi, 'Isyarat dikesan: ')
      .replace(/Classified by contextual baseline analysis\.?\s*/gi, 'Diklasifikasikan melalui analisis konteks asas. ')
      .replace(/No explicit hazard keywords detected;\s*/gi, 'Tiada kata kunci bahaya khusus dikesan; ')
      .replace(/\.?\s*Assigned (Critical|High|Medium|Low) priority\.?/gi, (_, p: string) => `. Keutamaan ${PRIORITY_WORD_MAP[p]?.ms ?? p} ditetapkan.`)
      .replace(/\s*Routed via landmark '([^']+)' \(([^)]+)\) to ([^.]+)\.?/gi, " Dihalakan melalui mercu tanda '$1' ($2) ke $3.")
      .replace(/\s*Matched location context \('([^']+)'\) to ([^.]+)\.?/gi, " Dipadankan mengikut konteks lokasi ('$1') ke $2.")
      .replace(/\s*Routed via district jurisdiction \(([^)]+)\) to ([^.]+)\.?/gi, ' Dihalakan melalui bidang kuasa daerah ($1) ke $2.')
      .replace(/\s*Geospatial GPS routing placed pin ([0-9.]+ km) from (.+?) zone\.?/gi, ' Penghalaan GPS memadankan pin $1 dari zon $2.')
      .replace(/\s*Routed to primary state gateway council \(([^)]+)\)\.?/gi, ' Dihalakan ke majlis pintu masuk utama negeri ($1).')
      .replace(/\s*Linked to attraction '([^']+)' managed by ([^.]+)\.?/gi, " Dipautkan ke tarikan '$1' di bawah seliaan $2.")
      .replace(/\s*Routed to ([^.]+?) via landmark & district jurisdiction\.?/gi, ' Dihalakan ke $1 mengikut bidang kuasa daerah.');
    return out;
  };

  const tSystemRemarks = (raw?: string | null): string => {
    if (!raw) return '';
    if (locale === 'en') return raw;

    // Preserve user/officer human remarks untouched; translate system audit templates
    const lodgedMatch = raw.match(
      /^Complaint lodged via ([^.]+)\.\s*(AI auto-classified as '([^']+)'|Submitted under selected category \(AI suggested '([^']+)'\))(?:\s+and smart-routed to ([^[]+))?\s*\[(Critical|High|Medium|Low) Priority,\s*([0-9.]+)% confidence\]\.(.*)$/i
    );
    if (lodgedMatch) {
      const channelRaw = lodgedMatch[1].trim();
      const autoCat = lodgedMatch[3];
      const suggCat = lodgedMatch[4];
      const council = lodgedMatch[5]?.trim();
      const prio = lodgedMatch[6];
      const conf = lodgedMatch[7];
      const tail = lodgedMatch[8]?.trim() ?? '';

      if (locale === 'zh') {
        const ch = /Mobile/i.test(channelRaw) ? '手机 App' : /Chatbot|AI/i.test(channelRaw) ? 'AI 对话助手' : 'Web 网页端';
        const catTxt = autoCat
          ? `AI 自动分类为「${tCategory(autoCat)}」`
          : `用户自选分类（AI 建议「${tCategory(suggCat)}」）`;
        const councilTxt = council ? `，智能派单至【${council}】` : '';
        const tailMatch = tail.match(/Linked to master ticket ([\w-]+) \(([0-9.]+m) away within 48h\)/i);
        const tailTxt = tailMatch
          ? ` 已自动关联 48 小时内半径 100m 主工单 ${tailMatch[1]}（相距 ${tailMatch[2]}），避免重复派单。`
          : '';
        return `通过${ch}提交工单。${catTxt}${councilTxt}【${PRIORITY_WORD_MAP[prio]?.zh ?? prio}，置信度 ${conf}%】。${tailTxt}`;
      }

      const chMs = /Mobile/i.test(channelRaw) ? 'Aplikasi Mudah Alih' : /Chatbot|AI/i.test(channelRaw) ? 'Pembantu AI' : 'Portal Web';
      const catMs = autoCat
        ? `diklasifikasikan secara automatik oleh AI sebagai '${tCategory(autoCat)}'`
        : `dihantar di bawah kategori pilihan (AI mencadangkan '${tCategory(suggCat)}')`;
      const councilMs = council ? ` dan diagihkan ke ${council}` : '';
      const tailMatchMs = tail.match(/Linked to master ticket ([\w-]+) \(([0-9.]+m) away within 48h\)/i);
      const tailMs = tailMatchMs
        ? ` Dipautkan ke tiket induk ${tailMatchMs[1]} (jarak ${tailMatchMs[2]} dalam 48 jam).`
        : '';
      return `Aduan dihantar melalui ${chMs}. Aduan ${catMs}${councilMs} [Keutamaan ${PRIORITY_WORD_MAP[prio]?.ms ?? prio}, keyakinan ${conf}%].${tailMs}`;
    }

    const dupClustered = raw.match(/^Clustered citizen report ([\w-]+) \(([0-9.]+m) away\) linked to this master ticket\.$/i);
    if (dupClustered) {
      return locale === 'zh'
        ? `已将附近同类别重复举报 ${dupClustered[1]}（相距 ${dupClustered[2]}）合并关联到此主工单。`
        : `Laporan berulang ${dupClustered[1]} (jarak ${dupClustered[2]}) telah dipautkan ke tiket induk ini.`;
    }

    const assignMatch = raw.match(/^Assigned to ([^.]+)\.(.*)$/i);
    if (assignMatch && locale === 'zh') {
      return `已指派给【${assignMatch[1]}】处理。${assignMatch[2] ?? ''}`;
    }

    return raw;
  };

  const tContactInfo = (raw?: string | null): string => {
    if (!raw) return '';
    if (locale === 'zh') {
      return raw
        .replace(/Hotline:/gi, '热线电话：')
        .replace(/Email:/gi, '电子邮箱：')
        .replace(/Portal:/gi, '官方门户：');
    }
    if (locale === 'ms') {
      return raw
        .replace(/Hotline:/gi, 'Talian:')
        .replace(/Email:/gi, 'E-mel:')
        .replace(/Portal:/gi, 'Portal:');
    }
    return raw;
  };

  const tNotification = (raw?: string | null): string => {
    if (!raw) return '';
    if (locale === 'en') return raw;

    const extractPhotoTail = (text: string): { core: string; hasPhotos: boolean } => {
      const hasPhotos = /Before\s*&\s*After restoration photos are now available/i.test(text);
      const core = text.replace(/\s*Before\s*&\s*After restoration photos are now available to view\.?/i, '').trim();
      return { core, hasPhotos };
    };

    const { core, hasPhotos } = extractPhotoTail(raw);
    const photoSuffix = hasPhotos
      ? locale === 'zh'
        ? ' 整改前后对比照片已上传，可点击查看。'
        : ' Foto pemulihan Sebelum & Selepas kini boleh dilihat.'
      : '';

    // 1. Received + smart-routed
    const receivedRouted = core.match(
      /^Your complaint ([\w-]+) has been received and smart-routed to (.+?)\.(?:\s*Linked with nearby active report ([\w-]+)\.)?$/i
    );
    if (receivedRouted) {
      const no = receivedRouted[1];
      const council = receivedRouted[2];
      const masterNo = receivedRouted[3];
      if (locale === 'zh') {
        const dup = masterNo ? ` 已自动关联附近同区主工单 ${masterNo}。` : '';
        return `您的投诉工单 ${no} 已受理，并智能派单至【${council}】。${dup}`;
      }
      const dupMs = masterNo ? ` Dipautkan dengan aduan aktif berdekatan ${masterNo}.` : '';
      return `Aduan anda ${no} telah diterima dan diagihkan secara pintar ke ${council}.${dupMs}`;
    }

    // 2. Received + queued for review
    const receivedQueued = core.match(
      /^(?:Thank you for reporting\.\s*)?Your complaint ([\w-]+) has been received and queued for review(?: by Johor Tourism authorities)?\.(?:\s*Linked with nearby active report ([\w-]+)\.)?$/i
    );
    if (receivedQueued) {
      const no = receivedQueued[1];
      const masterNo = receivedQueued[2];
      if (locale === 'zh') {
        const dup = masterNo ? ` 已关联附近同类工单 ${masterNo}。` : '';
        return `感谢您的举报！投诉工单 ${no} 已成功受理，正等待柔佛旅游监管部门审阅分配。${dup}`;
      }
      const dupMs = masterNo ? ` Dipautkan dengan aduan berdekatan ${masterNo}.` : '';
      return `Terima kasih! Aduan anda ${no} telah diterima dan sedang menunggu semakan pihak berkuasa Pelancongan Johor.${dupMs}`;
    }

    // 3. Assigned to council
    const assigned = core.match(
      /^Your complaint ([\w-]+)(?:\s*\(([^)]+)\))? has been (?:verified and )?assigned to (.+?)(?:\s+for municipal (?:inspection|enforcement))?\.$/i
    );
    if (assigned) {
      const no = assigned[1];
      const site = assigned[2];
      const council = assigned[3];
      if (locale === 'zh') {
        const sitePart = site ? `（${tAttractionName(site)}）` : '';
        return `您的投诉工单 ${no}${sitePart} 已完成核实并指派至【${council}】前往现场执法处理。`;
      }
      const sitePartMs = site ? ` (${site})` : '';
      return `Aduan anda ${no}${sitePartMs} telah disahkan dan diagihkan kepada ${council} untuk tindakan penguatkuasaan.`;
    }

    // 4. Resolved
    const resolved = core.match(
      /^Great news!\s*Your complaint ([\w-]+) has been marked as RESOLVED\.(?:\s*Thank you for helping keep Johor beautiful!)?$/i
    );
    if (resolved) {
      const no = resolved[1];
      return locale === 'zh'
        ? `好消息！您的投诉工单 ${no} 已完成整改并标记为【已解决 Resolved】。感谢您共同守护柔佛古迹与景区环境！${photoSuffix}`
        : `Berita baik! Aduan anda ${no} telah ditandakan sebagai SELESAI. Terima kasih kerana membantu menjaga keindahan Johor!${photoSuffix}`;
    }

    // 5. In Progress
    const inProgress = core.match(
      /^Work in progress:\s*Your complaint ([\w-]+) remediation team has been dispatched on-site\.$/i
    );
    if (inProgress) {
      const no = inProgress[1];
      return locale === 'zh'
        ? `处理中：您的投诉工单 ${no} 维修执法团队已派往现场处置。${photoSuffix}`
        : `Dalam tindakan: Pasukan pembaikan untuk aduan ${no} telah digerakkan ke lokasi.${photoSuffix}`;
    }

    // 6. Under Review
    const underReview = core.match(
      /^Your complaint ([\w-]+) is currently under technical review by enforcement officers\.$/i
    );
    if (underReview) {
      const no = underReview[1];
      return locale === 'zh'
        ? `审核中：您的投诉工单 ${no} 正在由执法官员进行技术审查与核实。${photoSuffix}`
        : `Dalam semakan: Aduan anda ${no} sedang diteliti secara teknikal oleh pegawai penguatkuasa.${photoSuffix}`;
    }

    // 7. Generic status update
    const updated = core.match(
      /^Your complaint ([\w-]+) (?:status was updated|has been updated) to ([A-Za-z ]+?)(?:\s+by\s+.+)?\.$/i
    );
    if (updated) {
      const no = updated[1];
      const st = updated[2].trim();
      const statusZh: Record<string, string> = {
        Pending: '待处理',
        'Under Review': '审核中',
        'In Progress': '处理中',
        Resolved: '已解决',
      };
      const statusMs: Record<string, string> = {
        Pending: 'Menunggu',
        'Under Review': 'Dalam Semakan',
        'In Progress': 'Dalam Tindakan',
        Resolved: 'Selesai',
      };
      return locale === 'zh'
        ? `工单状态更新：您的投诉 ${no} 当前进度已更新为【${statusZh[st] ?? st}】。${photoSuffix}`
        : `Status dikemas kini: Aduan anda ${no} kini berstatus ${statusMs[st] ?? st}.${photoSuffix}`;
    }

    return raw;
  };

  const tAttractionName = (name?: string | null): string => {
    if (!name) return '';
    if (locale === 'en') return name;
    const entry = ATTRACTION_LOCALE_MAP[name];
    if (!entry) return name;
    return locale === 'zh' ? entry.zhName : entry.msName;
  };

  const tAttractionDesc = (name?: string | null, fallback?: string | null): string => {
    if (locale === 'en' || !name) return fallback ?? '';
    const entry = ATTRACTION_LOCALE_MAP[name];
    if (!entry) return fallback ?? '';
    return locale === 'zh' ? entry.zhDesc : entry.msDesc;
  };

  return (
    <LocaleContext.Provider
      value={{
        locale,
        setLocale,
        t,
        tCategory,
        tCategoryDesc,
        tDistrict,
        tAttractionName,
        tAttractionDesc,
        tAiReasoning,
        tSystemRemarks,
        tNotification,
        tContactInfo,
      }}
    >
      {children}
    </LocaleContext.Provider>
  );
}

export function useLocale() {
  const ctx = useContext(LocaleContext);
  if (!ctx) {
    throw new Error('useLocale must be used within LocaleProvider');
  }
  return ctx;
}
