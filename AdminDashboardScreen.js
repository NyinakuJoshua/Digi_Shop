import React from 'react';
import { View, Text, TouchableOpacity, StyleSheet, ScrollView } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, RADIUS, SHADOW } from '../theme';

function AdminCard({ icon, title, text, onPress }) {
  return (
    <TouchableOpacity style={styles.card} onPress={onPress} activeOpacity={0.9}>
      <View style={styles.iconWrap}>
        <Ionicons name={icon} size={22} color={COLORS.accent} />
      </View>
      <Text style={styles.cardTitle}>{title}</Text>
      <Text style={styles.cardText}>{text}</Text>
      <View style={styles.cardLink}>
        <Text style={styles.cardLinkText}>Open</Text>
        <Ionicons name="arrow-forward" size={14} color={COLORS.accent} />
      </View>
    </TouchableOpacity>
  );
}

export default function AdminDashboardScreen({ navigation }) {
  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.headerBtn}>
          <Ionicons name="arrow-back" size={20} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Admin Dashboard</Text>
        <View style={styles.headerGhost} />
      </View>

      <ScrollView contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
        <View style={styles.hero}>
          <Text style={styles.heroEyebrow}>ADMIN CONTROL</Text>
          <Text style={styles.heroTitle}>Manage orders, users and system settings from the app.</Text>
          <Text style={styles.heroText}>This brings the web admin actions into the mobile workflow instead of sending you back to the browser.</Text>
        </View>

        <AdminCard
          icon="bar-chart-outline"
          title="Analytics"
          text="Review clustered-column analytics for sales, status mix and category performance."
          onPress={() => navigation.navigate('AdminAnalytics')}
        />
        <AdminCard
          icon="receipt-outline"
          title="Order Management"
          text="Review customer orders and update fulfillment status."
          onPress={() => navigation.navigate('AdminOrders')}
        />
        <AdminCard
          icon="people-outline"
          title="User Management"
          text="Search accounts and ban or activate customers and vendors."
          onPress={() => navigation.navigate('AdminUsers')}
        />
        <AdminCard
          icon="pricetags-outline"
          title="Category Management"
          text="Add or delete product categories directly from the app."
          onPress={() => navigation.navigate('AdminCategories')}
        />
        <AdminCard
          icon="settings-outline"
          title="Store Settings"
          text="Edit store operations, payments, shipping and security settings."
          onPress={() => navigation.navigate('Settings')}
        />
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.bg },
  header: { backgroundColor: COLORS.primary, paddingHorizontal: 16, paddingVertical: 14, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  headerBtn: { width: 36, height: 36, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.12)', alignItems: 'center', justifyContent: 'center' },
  headerGhost: { width: 36, height: 36 },
  headerTitle: { color: '#fff', fontSize: 18, fontWeight: '900' },
  content: { padding: 16 },
  hero: { backgroundColor: COLORS.primary, borderRadius: RADIUS.xl, padding: 20, marginBottom: 16, ...SHADOW.sm },
  heroEyebrow: { color: COLORS.accent, fontSize: 11, fontWeight: '800', letterSpacing: 1 },
  heroTitle: { color: '#fff', fontSize: 24, fontWeight: '900', lineHeight: 30, marginTop: 8 },
  heroText: { color: 'rgba(255,255,255,0.7)', fontSize: 13, lineHeight: 20, marginTop: 10 },
  card: { backgroundColor: '#fff', borderRadius: RADIUS.lg, padding: 18, marginBottom: 12, ...SHADOW.sm },
  iconWrap: { width: 44, height: 44, borderRadius: 14, backgroundColor: COLORS.accentLight, alignItems: 'center', justifyContent: 'center', marginBottom: 12 },
  cardTitle: { color: COLORS.text, fontSize: 16, fontWeight: '800', marginBottom: 6 },
  cardText: { color: COLORS.muted, fontSize: 13, lineHeight: 20 },
  cardLink: { flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 14 },
  cardLinkText: { color: COLORS.accentDark, fontSize: 13, fontWeight: '800' },
});
