import React, { useState, useEffect, useCallback } from 'react';
import {
  View, Text, FlatList, TouchableOpacity, TextInput,
  StyleSheet, RefreshControl, ActivityIndicator,
  ScrollView, Image,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import { productsAPI, categoriesAPI } from '../api/config';
import { useCart } from '../context/CartContext';
import { useAuth } from '../context/AuthContext';
import { COLORS, SIZES, RADIUS, SHADOW } from '../theme';

const CATEGORY_ICONS = {
  'Electronics':   '📱',
  'Fashion':       '👗',
  'Food & Drink':  '🍫',
  'Home & Living': '🏠',
  'All':           '🛍️',
};

// ── PRODUCT CARD ──────────────────────────────
function ProductCard({ item, onPress, onAddCart }) {
  const [adding, setAdding] = useState(false);
  const emoji = CATEGORY_ICONS[item.category] || '📦';

  const handleAdd = async () => {
    setAdding(true);
    await onAddCart(item.id);
    setAdding(false);
  };

  return (
    <TouchableOpacity style={card.outer} onPress={onPress} activeOpacity={0.92}>
      <View style={card.wrap}>
      <View style={card.imgWrap}>
        {item.image
          ? <Image source={{ uri: item.image_url }} style={card.img} resizeMode="cover" />
          : <Text style={card.emoji}>{emoji}</Text>
        }
        {item.stock <= 5 && item.stock > 0 && (
          <View style={card.badge}><Text style={card.badgeText}>Only {item.stock} left</Text></View>
        )}
        {item.stock <= 0 && (
          <View style={[card.badge, { backgroundColor: COLORS.muted }]}>
            <Text style={card.badgeText}>Sold out</Text>
          </View>
        )}
      </View>
      <View style={card.body}>
        <Text style={card.name} numberOfLines={2}>{item.name}</Text>
        <View style={card.footer}>
          <Text style={card.price}>₵{parseFloat(item.price).toFixed(2)}</Text>
          <TouchableOpacity
            style={[card.addBtn, item.stock <= 0 && { opacity: 0.4 }]}
            onPress={handleAdd}
            disabled={item.stock <= 0 || adding}
            activeOpacity={0.8}
          >
            {adding
              ? <ActivityIndicator size="small" color="#000" />
              : <Ionicons name="add" size={18} color="#000" />
            }
          </TouchableOpacity>
        </View>
      </View>
      </View>
    </TouchableOpacity>
  );
}

const card = StyleSheet.create({
  outer:     { flex: 1, maxWidth: '50%', paddingHorizontal: 6, marginBottom: 14 },
  wrap:      { backgroundColor: COLORS.white, borderRadius: RADIUS.lg, ...SHADOW.sm, overflow: 'hidden' },
  imgWrap:   { width: '100%', aspectRatio: 1, backgroundColor: COLORS.bg, alignItems: 'center', justifyContent: 'center' },
  img:       { width: '100%', height: '100%' },
  emoji:     { fontSize: 52 },
  badge:     { position: 'absolute', top: 8, left: 8, backgroundColor: COLORS.error, borderRadius: RADIUS.sm, paddingHorizontal: 8, paddingVertical: 3 },
  badgeText: { fontSize: 9, fontWeight: '800', color: '#fff' },
  body:      { padding: 10 },
  name:      { fontSize: 12, fontWeight: '700', color: COLORS.text, lineHeight: 17, minHeight: 34, marginBottom: 10 },
  footer:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  price:     { fontSize: 14, fontWeight: '900', color: COLORS.text },
  addBtn:    { width: 30, height: 30, borderRadius: 9, backgroundColor: COLORS.accent, alignItems: 'center', justifyContent: 'center' },
});

// ── CATEGORY CHIP ─────────────────────────────
function CatChip({ label, active, onPress }) {
  return (
    <TouchableOpacity
      style={[chip.wrap, active && chip.active]}
      onPress={onPress}
      activeOpacity={0.8}
    >
      <Text style={chip.icon}>{CATEGORY_ICONS[label] || '🏷️'}</Text>
      <Text style={[chip.label, active && chip.labelActive]}>{label}</Text>
    </TouchableOpacity>
  );
}
const chip = StyleSheet.create({
  wrap:        { flexDirection: 'row', alignItems: 'center', gap: 5, paddingHorizontal: 14, paddingVertical: 8, borderRadius: RADIUS.full, backgroundColor: COLORS.white, borderWidth: 1.5, borderColor: COLORS.border, marginRight: 8 },
  active:      { backgroundColor: COLORS.primary, borderColor: COLORS.primary },
  icon:        { fontSize: 13 },
  label:       { fontSize: 12, fontWeight: '700', color: COLORS.text },
  labelActive: { color: COLORS.accent },
});

export default function HomeScreen({ navigation }) {
  const { addToCart, itemCount } = useCart();
  const { user } = useAuth();
  const [products,    setProducts]    = useState([]);
  const [categories,  setCategories]  = useState([]);
  const [activecat,   setActiveCat]   = useState('All');
  const [loading,     setLoading]     = useState(true);
  const [refreshing,  setRefreshing]  = useState(false);
  const [search,      setSearch]      = useState('');

  const fetchData = useCallback(async () => {
    const params = {};
    if (activecat !== 'All') params.category = activecat;
    if (search.trim())        params.q = search.trim();

    const [pRes, cRes] = await Promise.all([
      productsAPI.list(params),
      categories.length === 0 ? categoriesAPI.list() : Promise.resolve({ ok: false }),
    ]);

    if (pRes.ok && Array.isArray(pRes.data.products)) setProducts(pRes.data.products);
    else if (pRes.ok && Array.isArray(pRes.data))     setProducts(pRes.data);

    if (cRes.ok) {
      const cats = Array.isArray(cRes.data) ? cRes.data : (cRes.data.categories || []);
      setCategories([{ id: 0, name: 'All' }, ...cats]);
    } else if (categories.length === 0) {
      setCategories([
        { id: 0, name: 'All' },
        { id: 1, name: 'Electronics' },
        { id: 2, name: 'Fashion' },
        { id: 3, name: 'Food & Drink' },
        { id: 4, name: 'Home & Living' },
      ]);
    }
    setLoading(false);
    setRefreshing(false);
  }, [activecat, search]);

  useEffect(() => { fetchData(); }, [fetchData]);

  const onRefresh = () => { setRefreshing(true); fetchData(); };

  const handleAdd = async (productId) => {
    if (!user) { navigation.navigate('Login'); return; }
    await addToCart(productId);
  };

  const renderItem = ({ item }) => (
    <ProductCard
      item={item}
      onPress={() => navigation.navigate('Product', { product: item, id: item.id })}
      onAddCart={handleAdd}
    />
  );

  const ListHeader = () => (
    <View>
      {/* Hero */}
      <LinearGradient colors={['#1A1A2E', '#2D2D54']} style={hero.wrap}>
        <View style={hero.content}>
          <Text style={hero.title}>Shop Everything,{'\n'}<Text style={hero.titleAccent}>Delivered in Ghana</Text></Text>
          <Text style={hero.sub}>Electronics, fashion, food & more</Text>
          <View style={hero.badge}>
            <Ionicons name="shield-checkmark" size={12} color={COLORS.accent} />
            <Text style={hero.badgeText}>MTN MoMo · Card · Fast Delivery</Text>
          </View>
        </View>
        <Text style={hero.emoji}>🛍️</Text>
      </LinearGradient>

      {/* Categories */}
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.catRow}
        style={{ marginTop: 16 }}
      >
        {categories.map(c => (
          <CatChip
            key={c.id}
            label={c.name}
            active={activecat === c.name}
            onPress={() => setActiveCat(c.name)}
          />
        ))}
      </ScrollView>

      {/* Section title */}
      <View style={styles.sectionHeader}>
        <Text style={styles.sectionTitle}>
          {activecat === 'All' ? 'All Products' : activecat}
        </Text>
        <Text style={styles.sectionCount}>{products.length} items</Text>
      </View>
    </View>
  );

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      {/* Navbar */}
      <View style={styles.nav}>
        <View style={styles.navLogo}>
          <View style={styles.navMark}><Text style={styles.navMarkText}>D</Text></View>
          <Text style={styles.navName}>Digi<Text style={{ color: COLORS.accent }}>Shop</Text></Text>
        </View>

        {/* Search bar */}
        <View style={styles.searchWrap}>
          <Ionicons name="search-outline" size={15} color={COLORS.muted} />
          <TextInput
            style={styles.searchInput}
            placeholder="Search products…"
            placeholderTextColor={COLORS.muted}
            value={search}
            onChangeText={setSearch}
            onSubmitEditing={fetchData}
            returnKeyType="search"
          />
          {!!search && (
            <TouchableOpacity onPress={() => { setSearch(''); }}>
              <Ionicons name="close-circle" size={16} color={COLORS.muted} />
            </TouchableOpacity>
          )}
        </View>

        {/* Cart */}
        <TouchableOpacity
          style={styles.cartBtn}
          onPress={() => navigation.navigate('Cart')}
          activeOpacity={0.8}
        >
          <Ionicons name="bag-outline" size={22} color={COLORS.white} />
          {itemCount > 0 && (
            <View style={styles.cartBadge}>
              <Text style={styles.cartBadgeText}>{itemCount > 9 ? '9+' : itemCount}</Text>
            </View>
          )}
        </TouchableOpacity>
      </View>

      {loading ? (
        <View style={styles.loader}>
          <ActivityIndicator size="large" color={COLORS.accent} />
          <Text style={styles.loaderText}>Loading products…</Text>
        </View>
      ) : (
        <FlatList
          data={products}
          renderItem={renderItem}
          keyExtractor={item => String(item.id)}
          numColumns={2}
          contentContainerStyle={styles.grid}
          columnWrapperStyle={styles.row}
          ListHeaderComponent={ListHeader}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={COLORS.accent} />}
          ListEmptyComponent={
            <View style={styles.empty}>
              <Text style={styles.emptyEmoji}>🔍</Text>
              <Text style={styles.emptyTitle}>No products found</Text>
              <Text style={styles.emptySub}>Try a different search or category</Text>
            </View>
          }
          showsVerticalScrollIndicator={false}
        />
      )}
    </SafeAreaView>
  );
}

const hero = StyleSheet.create({
  wrap:      { marginHorizontal: 16, borderRadius: RADIUS.xl, padding: 20, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', overflow: 'hidden', marginTop: 12 },
  content:   { flex: 1 },
  title:     { fontSize: 18, fontWeight: '900', color: '#fff', letterSpacing: -0.5, lineHeight: 24, marginBottom: 8 },
  titleAccent:{ color: COLORS.accent },
  sub:       { fontSize: 12, color: 'rgba(255,255,255,0.55)', marginBottom: 10 },
  badge:     { flexDirection: 'row', alignItems: 'center', gap: 5, backgroundColor: 'rgba(245,158,11,0.12)', borderRadius: 8, paddingHorizontal: 10, paddingVertical: 5, alignSelf: 'flex-start' },
  badgeText: { fontSize: 11, fontWeight: '700', color: COLORS.accent },
  emoji:     { fontSize: 56, marginLeft: 8 },
});

const styles = StyleSheet.create({
  safe:         { flex: 1, backgroundColor: COLORS.bg },
  nav:          { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 16, paddingVertical: 10, backgroundColor: COLORS.primary, gap: 10 },
  navLogo:      { flexDirection: 'row', alignItems: 'center', gap: 7 },
  navMark:      { width: 30, height: 30, borderRadius: 8, backgroundColor: COLORS.accent, alignItems: 'center', justifyContent: 'center' },
  navMarkText:  { fontSize: 15, fontWeight: '900', color: '#000' },
  navName:      { fontSize: 16, fontWeight: '900', color: '#fff' },
  searchWrap:   { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 7, backgroundColor: 'rgba(255,255,255,0.1)', borderRadius: 10, paddingHorizontal: 12, paddingVertical: 8 },
  searchInput:  { flex: 1, fontSize: 13, color: '#fff', padding: 0 },
  cartBtn:      { width: 36, height: 36, borderRadius: 10, backgroundColor: 'rgba(255,255,255,0.1)', alignItems: 'center', justifyContent: 'center', position: 'relative' },
  cartBadge:    { position: 'absolute', top: -4, right: -4, backgroundColor: COLORS.accent, borderRadius: 999, width: 16, height: 16, alignItems: 'center', justifyContent: 'center' },
  cartBadgeText:{ fontSize: 9, fontWeight: '800', color: '#000' },
  catRow:       { paddingHorizontal: 16, paddingVertical: 4 },
  sectionHeader:{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 16, paddingVertical: 12 },
  sectionTitle: { fontSize: 16, fontWeight: '900', color: COLORS.text },
  sectionCount: { fontSize: 12, color: COLORS.muted, fontWeight: '600' },
  grid:         { paddingHorizontal: 10, paddingBottom: 24 },
  row:          { paddingHorizontal: 0 },
  loader:       { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 12 },
  loaderText:   { fontSize: SIZES.md, color: COLORS.muted },
  empty:        { alignItems: 'center', paddingVertical: 48 },
  emptyEmoji:   { fontSize: 48, marginBottom: 12 },
  emptyTitle:   { fontSize: SIZES.xl, fontWeight: '800', color: COLORS.text, marginBottom: 6 },
  emptySub:     { fontSize: SIZES.md, color: COLORS.muted },
});
