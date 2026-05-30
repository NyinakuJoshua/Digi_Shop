import React, { useState, useCallback } from 'react';
import { View, Text, TextInput, FlatList, TouchableOpacity, StyleSheet, Image, ActivityIndicator } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { productsAPI } from '../api/config';
import { useCart } from '../context/CartContext';
import { COLORS, RADIUS, SHADOW } from '../theme';

const POPULAR = ['Samsung', 'Ankara dress', 'Shea butter', 'Earbuds', 'Mirror', 'Phone'];

function SearchProductCard({ item, onPress, onAddCart }) {
  const fallbackLabel = item.category ? item.category.slice(0, 2).toUpperCase() : 'PR';

  return (
    <TouchableOpacity style={ss.cardOuter} onPress={onPress} activeOpacity={0.9}>
      <View style={ss.card}>
        <View style={ss.cardImageWrap}>
          {item.image_url
            ? <Image source={{ uri: item.image_url }} style={ss.cardImage} resizeMode="cover" />
            : <Text style={ss.cardEmoji}>{fallbackLabel}</Text>}
        </View>

        <View style={ss.cardBody}>
          <Text style={ss.cardName} numberOfLines={2}>{item.name}</Text>
          <Text style={ss.resVendor} numberOfLines={1}>by {item.vendor || 'Unknown'}</Text>

          <View style={ss.cardFooter}>
            <Text style={ss.resPrice}>GHS {parseFloat(item.price).toFixed(2)}</Text>
            <TouchableOpacity style={ss.addBtn} onPress={() => onAddCart(item.id)}>
              <Ionicons name="add" size={16} color="#000" />
            </TouchableOpacity>
          </View>
        </View>
      </View>
    </TouchableOpacity>
  );
}

export default function SearchScreen({ navigation }) {
  const { addToCart } = useCart();
  const [query, setQuery] = useState('');
  const [results, setResults] = useState([]);
  const [loading, setLoading] = useState(false);
  const [searched, setSearched] = useState(false);

  const doSearch = useCallback(async (q) => {
    if (!q.trim()) {
      setResults([]);
      setSearched(false);
      return;
    }

    setLoading(true);
    setSearched(true);
    const { ok, data } = await productsAPI.list({ q: q.trim() });
    if (ok) setResults(Array.isArray(data.products) ? data.products : (Array.isArray(data) ? data : []));
    setLoading(false);
  }, []);

  const handleQuick = (tag) => {
    setQuery(tag);
    doSearch(tag);
  };

  return (
    <SafeAreaView style={ss.safe} edges={['top']}>
      <View style={ss.header}>
        <Text style={ss.headerTitle}>Search</Text>
        <View style={ss.searchWrap}>
          <Ionicons name="search" size={16} color={COLORS.muted} />
          <TextInput
            style={ss.searchInput}
            placeholder="Search products, brands..."
            placeholderTextColor={COLORS.muted}
            value={query}
            onChangeText={(q) => {
              setQuery(q);
              if (!q.trim()) {
                setResults([]);
                setSearched(false);
              }
            }}
            onSubmitEditing={() => doSearch(query)}
            returnKeyType="search"
            autoFocus={false}
          />
          {!!query && (
            <TouchableOpacity onPress={() => { setQuery(''); setResults([]); setSearched(false); }}>
              <Ionicons name="close-circle" size={16} color={COLORS.muted} />
            </TouchableOpacity>
          )}
          <TouchableOpacity onPress={() => doSearch(query)} style={ss.searchBtn}>
            <Text style={ss.searchBtnText}>Go</Text>
          </TouchableOpacity>
        </View>
      </View>

      {!searched ? (
        <View style={ss.suggestions}>
          <Text style={ss.sugLabel}>POPULAR SEARCHES</Text>
          <View style={ss.chips}>
            {POPULAR.map((tag) => (
              <TouchableOpacity key={tag} style={ss.chip} onPress={() => handleQuick(tag)} activeOpacity={0.8}>
                <Ionicons name="trending-up-outline" size={12} color={COLORS.accentDark} />
                <Text style={ss.chipText}>{tag}</Text>
              </TouchableOpacity>
            ))}
          </View>
        </View>
      ) : loading ? (
        <View style={ss.center}>
          <ActivityIndicator size="large" color={COLORS.accent} />
        </View>
      ) : results.length === 0 ? (
        <View style={ss.center}>
          <Text style={{ fontSize: 48 }}>No</Text>
          <Text style={ss.noResultsTitle}>No results for "{query}"</Text>
          <Text style={ss.noResultsSub}>Try a different keyword</Text>
        </View>
      ) : (
        <FlatList
          data={results}
          keyExtractor={(i) => String(i.id)}
          contentContainerStyle={ss.grid}
          numColumns={2}
          columnWrapperStyle={ss.row}
          showsVerticalScrollIndicator={false}
          ListHeaderComponent={<Text style={ss.resultCount}>{results.length} result{results.length !== 1 ? 's' : ''} for "{query}"</Text>}
          renderItem={({ item }) => (
            <SearchProductCard
              item={item}
              onPress={() => navigation.navigate('Product', { product: item, id: item.id })}
              onAddCart={addToCart}
            />
          )}
        />
      )}
    </SafeAreaView>
  );
}

const ss = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.bg },
  header: { backgroundColor: COLORS.primary, paddingHorizontal: 16, paddingTop: 12, paddingBottom: 14 },
  headerTitle: { fontSize: 18, fontWeight: '900', color: '#fff', marginBottom: 10 },
  searchWrap: { flexDirection: 'row', alignItems: 'center', gap: 8, backgroundColor: 'rgba(255,255,255,0.1)', borderRadius: 12, paddingHorizontal: 12, paddingVertical: 9 },
  searchInput: { flex: 1, fontSize: 14, color: '#fff', padding: 0 },
  searchBtn: { backgroundColor: COLORS.accent, borderRadius: 7, paddingHorizontal: 10, paddingVertical: 5 },
  searchBtnText: { fontSize: 12, fontWeight: '800', color: '#000' },
  suggestions: { padding: 16 },
  sugLabel: { fontSize: 10, fontWeight: '800', color: COLORS.muted, letterSpacing: 0.8, marginBottom: 12 },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { flexDirection: 'row', alignItems: 'center', gap: 5, backgroundColor: '#fff', borderRadius: 20, paddingHorizontal: 12, paddingVertical: 7, borderWidth: 1, borderColor: COLORS.border, ...SHADOW.sm },
  chipText: { fontSize: 13, fontWeight: '600', color: COLORS.text },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 8 },
  noResultsTitle: { fontSize: 16, fontWeight: '800', color: COLORS.text },
  noResultsSub: { fontSize: 13, color: COLORS.muted },
  grid: { paddingHorizontal: 10, paddingBottom: 24 },
  row: {},
  resultCount: { fontSize: 13, fontWeight: '700', color: COLORS.muted, marginBottom: 12, paddingHorizontal: 6 },
  cardOuter: { flex: 1, maxWidth: '50%', paddingHorizontal: 6, marginBottom: 12 },
  card: { backgroundColor: '#fff', borderRadius: RADIUS.lg, overflow: 'hidden', ...SHADOW.sm },
  cardImageWrap: { width: '100%', aspectRatio: 1, backgroundColor: COLORS.bg, alignItems: 'center', justifyContent: 'center', overflow: 'hidden' },
  cardImage: { width: '100%', height: '100%' },
  cardEmoji: { fontSize: 34 },
  cardBody: { padding: 12 },
  cardName: { fontSize: 13, fontWeight: '700', color: COLORS.text, lineHeight: 18, minHeight: 36, marginBottom: 4 },
  resVendor: { fontSize: 11, color: COLORS.muted, marginTop: 2 },
  cardFooter: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginTop: 10 },
  resPrice: { fontSize: 14, fontWeight: '900', color: COLORS.text },
  addBtn: { width: 28, height: 28, borderRadius: 8, backgroundColor: COLORS.accent, alignItems: 'center', justifyContent: 'center' },
});
