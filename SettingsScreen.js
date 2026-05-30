import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Modal,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { authAPI, adminSettingsAPI } from '../api/config';
import { useAuth } from '../context/AuthContext';
import { COLORS, RADIUS, SHADOW } from '../theme';

const defaultSettings = {
  store_name: 'Digi Shop',
  store_tagline: 'Shop smarter, sell faster.',
  support_email: 'support@digishop.com',
  support_phone: '+233 20 000 0000',
  business_address: 'Accra, Ghana',
  currency_code: 'GHS',
  currency_symbol: 'GHs',
  timezone_name: 'Africa/Accra',
  order_prefix: 'DIGI',
  low_stock_threshold: '5',
  tax_rate: '0',
  shipping_fee: '20',
  free_shipping_threshold: '250',
  returns_window_days: '7',
  homepage_announcement: 'Free delivery for qualifying orders.',
  allow_guest_checkout: '0',
  enable_cod: '1',
  enable_mobile_money: '1',
  enable_reviews: '1',
  enable_coupons: '1',
  enable_inventory_alerts: '1',
  maintenance_mode: '0',
};

const currencyOptions = [
  { code: 'GHS', symbol: 'GHs', label: 'Ghana Cedi (GHs)' },
  { code: 'USD', symbol: '$', label: 'US Dollar ($)' },
  { code: 'EUR', symbol: 'EUR', label: 'Euro (EUR)' },
  { code: 'GBP', symbol: 'GBP', label: 'British Pound (GBP)' },
  { code: 'NGN', symbol: 'NGN', label: 'Nigerian Naira (NGN)' },
  { code: 'KES', symbol: 'KES', label: 'Kenyan Shilling (KES)' },
  { code: 'ZAR', symbol: 'ZAR', label: 'South African Rand (ZAR)' },
];

const timezoneOptions = [
  { value: 'Africa/Accra', label: 'Africa/Accra (GMT+0)' },
  { value: 'Africa/Lagos', label: 'Africa/Lagos (GMT+1)' },
  { value: 'Africa/Nairobi', label: 'Africa/Nairobi (GMT+3)' },
  { value: 'Africa/Johannesburg', label: 'Africa/Johannesburg (GMT+2)' },
  { value: 'Europe/London', label: 'Europe/London' },
  { value: 'Europe/Paris', label: 'Europe/Paris' },
  { value: 'America/New_York', label: 'America/New_York' },
  { value: 'America/Chicago', label: 'America/Chicago' },
  { value: 'America/Denver', label: 'America/Denver' },
  { value: 'America/Los_Angeles', label: 'America/Los_Angeles' },
  { value: 'Asia/Dubai', label: 'Asia/Dubai' },
  { value: 'Asia/Kolkata', label: 'Asia/Kolkata' },
];

function SectionTitle({ title, subtitle }) {
  return (
    <View style={{ marginBottom: 10 }}>
      <Text style={styles.sectionTitle}>{title}</Text>
      {!!subtitle && <Text style={styles.sectionSub}>{subtitle}</Text>}
    </View>
  );
}

function Field({ label, value, onChangeText, keyboardType = 'default', multiline = false, placeholder }) {
  return (
    <View style={styles.field}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TextInput
        style={[styles.input, multiline && styles.textarea]}
        value={value}
        onChangeText={onChangeText}
        keyboardType={keyboardType}
        multiline={multiline}
        placeholder={placeholder}
        placeholderTextColor={COLORS.muted}
      />
    </View>
  );
}

function SelectField({ label, value, displayValue, onPress }) {
  return (
    <View style={styles.field}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TouchableOpacity style={styles.selectInput} onPress={onPress} activeOpacity={0.85}>
        <Text style={styles.selectText}>{displayValue || value}</Text>
        <Ionicons name="chevron-down" size={18} color={COLORS.muted} />
      </TouchableOpacity>
    </View>
  );
}

function ToggleRow({ label, hint, value, onValueChange }) {
  return (
    <View style={styles.toggleRow}>
      <View style={{ flex: 1, paddingRight: 12 }}>
        <Text style={styles.toggleLabel}>{label}</Text>
        <Text style={styles.toggleHint}>{hint}</Text>
      </View>
      <Switch
        trackColor={{ false: '#D1D5DB', true: COLORS.accentLight }}
        thumbColor={value ? COLORS.accent : '#fff'}
        value={value}
        onValueChange={onValueChange}
      />
    </View>
  );
}

export default function SettingsScreen({ navigation }) {
  const { user } = useAuth();
  const isAdmin = user?.role === 'admin';

  const [passwordForm, setPasswordForm] = useState({
    current_password: '',
    new_password: '',
    confirm_password: '',
  });
  const [settings, setSettings] = useState(defaultSettings);
  const [loadingSettings, setLoadingSettings] = useState(isAdmin);
  const [savingSettings, setSavingSettings] = useState(false);
  const [savingPassword, setSavingPassword] = useState(false);
  const [pickerState, setPickerState] = useState({ visible: false, type: '' });

  useEffect(() => {
    if (!isAdmin) return;

    let active = true;
    (async () => {
      const { ok, data } = await adminSettingsAPI.get();
      if (!active) return;
      if (ok && data.settings) {
        setSettings({ ...defaultSettings, ...data.settings });
      } else {
        Alert.alert('Settings', data.error || 'Could not load admin settings.');
      }
      setLoadingSettings(false);
    })();

    return () => {
      active = false;
    };
  }, [isAdmin]);

  const updateSetting = (key, value) => {
    setSettings((prev) => ({ ...prev, [key]: value }));
  };

  const toggleSetting = (key, value) => {
    setSettings((prev) => ({ ...prev, [key]: value ? '1' : '0' }));
  };

  const savePassword = async () => {
    if (!passwordForm.current_password || !passwordForm.new_password || !passwordForm.confirm_password) {
      Alert.alert('Password', 'Fill in all password fields.');
      return;
    }
    setSavingPassword(true);
    const { ok, data } = await authAPI.changePassword(
      passwordForm.current_password,
      passwordForm.new_password,
      passwordForm.confirm_password
    );
    setSavingPassword(false);
    if (!ok) {
      Alert.alert('Password', data.error || 'Unable to update password.');
      return;
    }
    setPasswordForm({ current_password: '', new_password: '', confirm_password: '' });
    Alert.alert('Password', data.message || 'Password updated successfully.');
  };

  const saveAdminSettings = async () => {
    setSavingSettings(true);
    const { ok, data } = await adminSettingsAPI.update(settings);
    setSavingSettings(false);
    if (!ok) {
      Alert.alert('Settings', data.error || 'Unable to save admin settings.');
      return;
    }
    if (data.settings) setSettings({ ...defaultSettings, ...data.settings });
    Alert.alert('Settings', data.message || 'Settings saved successfully.');
  };

  const openPicker = (type) => setPickerState({ visible: true, type });
  const closePicker = () => setPickerState({ visible: false, type: '' });

  const pickerOptions = pickerState.type === 'currency' ? currencyOptions : timezoneOptions;
  const pickerTitle = pickerState.type === 'currency' ? 'Select Currency' : 'Select Timezone';

  const currencyLabel = currencyOptions.find((item) => item.code === settings.currency_code)?.label || settings.currency_code;
  const timezoneLabel = timezoneOptions.find((item) => item.value === settings.timezone_name)?.label || settings.timezone_name;

  const applyPickerValue = (item) => {
    if (pickerState.type === 'currency') {
      setSettings((prev) => ({ ...prev, currency_code: item.code, currency_symbol: item.symbol }));
    } else {
      setSettings((prev) => ({ ...prev, timezone_name: item.value }));
    }
    closePicker();
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.headerIcon}>
          <Ionicons name="arrow-back" size={20} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>{isAdmin ? 'Admin Settings' : 'Account Settings'}</Text>
        <View style={styles.headerIconPlaceholder} />
      </View>

      <ScrollView contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
        <View style={styles.card}>
          <SectionTitle
            title="Security"
            subtitle="Update your account password with current-password verification."
          />
          <Field
            label="Current password"
            value={passwordForm.current_password}
            onChangeText={(value) => setPasswordForm((prev) => ({ ...prev, current_password: value }))}
            placeholder="Enter current password"
          />
          <Field
            label="New password"
            value={passwordForm.new_password}
            onChangeText={(value) => setPasswordForm((prev) => ({ ...prev, new_password: value }))}
            placeholder="At least 6 characters"
          />
          <Field
            label="Confirm new password"
            value={passwordForm.confirm_password}
            onChangeText={(value) => setPasswordForm((prev) => ({ ...prev, confirm_password: value }))}
            placeholder="Repeat new password"
          />
          <TouchableOpacity style={styles.primaryBtn} onPress={savePassword} disabled={savingPassword}>
            <Text style={styles.primaryBtnText}>{savingPassword ? 'Updating...' : 'Update Password'}</Text>
          </TouchableOpacity>
        </View>

        {isAdmin && (
          <>
            <View style={styles.card}>
              <SectionTitle
                title="Store Operations"
                subtitle="Professional commerce controls for brand identity, checkout rules and order defaults."
              />
              {loadingSettings ? (
                <ActivityIndicator color={COLORS.primary} style={{ paddingVertical: 28 }} />
              ) : (
                <>
                  <Field label="Store name" value={settings.store_name} onChangeText={(v) => updateSetting('store_name', v)} />
                  <Field label="Tagline" value={settings.store_tagline} onChangeText={(v) => updateSetting('store_tagline', v)} />
                  <Field label="Support email" value={settings.support_email} onChangeText={(v) => updateSetting('support_email', v)} keyboardType="email-address" />
                  <Field label="Support phone" value={settings.support_phone} onChangeText={(v) => updateSetting('support_phone', v)} keyboardType="phone-pad" />
                  <Field label="Business address" value={settings.business_address} onChangeText={(v) => updateSetting('business_address', v)} />
                  <SelectField label="Currency" value={settings.currency_code} displayValue={currencyLabel} onPress={() => openPicker('currency')} />
                  <SelectField label="Timezone" value={settings.timezone_name} displayValue={timezoneLabel} onPress={() => openPicker('timezone')} />
                  <Field label="Order prefix" value={settings.order_prefix} onChangeText={(v) => updateSetting('order_prefix', v)} />
                  <Field label="Low stock threshold" value={String(settings.low_stock_threshold)} onChangeText={(v) => updateSetting('low_stock_threshold', v)} keyboardType="numeric" />
                  <Field label="Tax rate (%)" value={String(settings.tax_rate)} onChangeText={(v) => updateSetting('tax_rate', v)} keyboardType="numeric" />
                  <Field label="Shipping fee" value={String(settings.shipping_fee)} onChangeText={(v) => updateSetting('shipping_fee', v)} keyboardType="numeric" />
                  <Field label="Free shipping threshold" value={String(settings.free_shipping_threshold)} onChangeText={(v) => updateSetting('free_shipping_threshold', v)} keyboardType="numeric" />
                  <Field label="Returns window (days)" value={String(settings.returns_window_days)} onChangeText={(v) => updateSetting('returns_window_days', v)} keyboardType="numeric" />
                  <Field
                    label="Homepage announcement"
                    value={settings.homepage_announcement}
                    onChangeText={(v) => updateSetting('homepage_announcement', v)}
                    multiline
                  />
                </>
              )}
            </View>

            <View style={styles.card}>
              <SectionTitle
                title="Checkout and Experience"
                subtitle="Toggles commonly found in established commerce admin apps."
              />
              <ToggleRow label="Guest checkout" hint="Let buyers order without creating an account." value={settings.allow_guest_checkout === '1'} onValueChange={(v) => toggleSetting('allow_guest_checkout', v)} />
              <ToggleRow label="Cash on delivery" hint="Offer cash collection on delivery." value={settings.enable_cod === '1'} onValueChange={(v) => toggleSetting('enable_cod', v)} />
              <ToggleRow label="Mobile money" hint="Keep local mobile payments enabled." value={settings.enable_mobile_money === '1'} onValueChange={(v) => toggleSetting('enable_mobile_money', v)} />
              <ToggleRow label="Product reviews" hint="Show customer ratings and reviews." value={settings.enable_reviews === '1'} onValueChange={(v) => toggleSetting('enable_reviews', v)} />
              <ToggleRow label="Coupons" hint="Allow promo and discount code campaigns." value={settings.enable_coupons === '1'} onValueChange={(v) => toggleSetting('enable_coupons', v)} />
              <ToggleRow label="Inventory alerts" hint="Flag products that reach low stock levels." value={settings.enable_inventory_alerts === '1'} onValueChange={(v) => toggleSetting('enable_inventory_alerts', v)} />
              <ToggleRow label="Maintenance mode" hint="Use for short operational windows and maintenance periods." value={settings.maintenance_mode === '1'} onValueChange={(v) => toggleSetting('maintenance_mode', v)} />
              <TouchableOpacity style={[styles.primaryBtn, { marginTop: 18 }]} onPress={saveAdminSettings} disabled={savingSettings || loadingSettings}>
                <Text style={styles.primaryBtnText}>{savingSettings ? 'Saving...' : 'Save Admin Settings'}</Text>
              </TouchableOpacity>
            </View>
          </>
        )}
      </ScrollView>

      <Modal visible={pickerState.visible} transparent animationType="slide" onRequestClose={closePicker}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>{pickerTitle}</Text>
              <TouchableOpacity onPress={closePicker}>
                <Ionicons name="close" size={22} color={COLORS.muted} />
              </TouchableOpacity>
            </View>
            <ScrollView showsVerticalScrollIndicator={false}>
              {pickerOptions.map((item) => {
                const key = pickerState.type === 'currency' ? item.code : item.value;
                const label = item.label;
                const selected = pickerState.type === 'currency'
                  ? settings.currency_code === item.code
                  : settings.timezone_name === item.value;

                return (
                  <TouchableOpacity key={key} style={[styles.optionRow, selected && styles.optionRowActive]} onPress={() => applyPickerValue(item)}>
                    <Text style={[styles.optionText, selected && styles.optionTextActive]}>{label}</Text>
                    {selected && <Ionicons name="checkmark" size={18} color={COLORS.accentDark} />}
                  </TouchableOpacity>
                );
              })}
            </ScrollView>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.bg },
  header: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 16,
    paddingVertical: 14,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  headerIcon: {
    width: 36,
    height: 36,
    borderRadius: 18,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: 'rgba(255,255,255,0.12)',
  },
  headerIconPlaceholder: { width: 36, height: 36 },
  headerTitle: { color: '#fff', fontSize: 18, fontWeight: '900' },
  content: { padding: 16, gap: 14 },
  card: {
    backgroundColor: '#fff',
    borderRadius: RADIUS.lg,
    padding: 16,
    ...SHADOW.sm,
  },
  sectionTitle: { fontSize: 17, fontWeight: '800', color: COLORS.text },
  sectionSub: { fontSize: 12, color: COLORS.muted, marginTop: 4, lineHeight: 18 },
  field: { marginTop: 14 },
  fieldLabel: { fontSize: 12, fontWeight: '700', color: COLORS.text, marginBottom: 6 },
  input: {
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 12,
    fontSize: 14,
    color: COLORS.text,
    backgroundColor: '#fff',
  },
  selectInput: {
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 14,
    backgroundColor: '#fff',
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  selectText: { fontSize: 14, color: COLORS.text, flex: 1, paddingRight: 12 },
  textarea: { minHeight: 90, textAlignVertical: 'top' },
  primaryBtn: {
    marginTop: 16,
    backgroundColor: COLORS.primary,
    borderRadius: 12,
    alignItems: 'center',
    paddingVertical: 13,
  },
  primaryBtnText: { color: COLORS.accent, fontSize: 14, fontWeight: '800' },
  toggleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 14,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.border,
  },
  toggleLabel: { fontSize: 14, fontWeight: '700', color: COLORS.text },
  toggleHint: { fontSize: 12, color: COLORS.muted, marginTop: 4, lineHeight: 18 },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.45)',
    justifyContent: 'flex-end',
  },
  modalCard: {
    backgroundColor: '#fff',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    padding: 18,
    maxHeight: '70%',
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 12,
  },
  modalTitle: { fontSize: 17, fontWeight: '800', color: COLORS.text },
  optionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 14,
    marginBottom: 10,
  },
  optionRowActive: {
    backgroundColor: COLORS.accentLight,
    borderColor: COLORS.accent,
  },
  optionText: { fontSize: 14, color: COLORS.text, flex: 1, paddingRight: 12 },
  optionTextActive: { fontWeight: '700' },
});
