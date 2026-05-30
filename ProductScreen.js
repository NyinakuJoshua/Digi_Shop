import React, { useState, useEffect } from 'react';
import {
  View, Text, ScrollView, TouchableOpacity, StyleSheet,
  Image, Dimensions, ActivityIndicator, Alert,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { productsAPI } from '../api/config';
import { useCart } from '../context/CartContext';
import { useAuth } from '../context/AuthContext';
import { COLORS, SIZES, RADIUS, SHADOW } from '../theme';

const { width } = Dimensions.get('window');
const EMOJI_MAP = { 'Electronics':'📱', 'Fashion':'👗', 'Food & Drink':'🍫', 'Home & Living':'🏠' };

function Stars({ rating, size = 14 }) {
  return (
    <View style={{ flexDirection: 'row', gap: 2 }}>
      {[1,2,3,4,5].map(i => (
        <Ionicons
          key={i}
          name={i <= Math.round(rating) ? 'star' : 'star-outline'}
          size={size}
          color={i <= Math.round(rating) ? COLORS.accent : COLORS.border}
        />
      ))}
    </View>
  );
}

export default function ProductScreen({ route, navigation }) {
  const { id, product: initialProduct } = route.params;
  const { addToCart } = useCart();
  const { user } = useAuth();

  const [product,   setProduct]   = useState(initialProduct || null);
  const [reviews,   setReviews]   = useState([]);
  const [qty,       setQty]       = useState(1);
  const [adding,    setAdding]    = useState(false);
  const [inWish,    setInWish]    = useState(false);
  const [activeTab, setActiveTab] = useState('description');
  const [loading,   setLoading]   = useState(!initialProduct);
  const [activeImage, setActiveImage] = useState(initialProduct?.image_url || null);

  useEffect(() => {
    if (id) {
      if (!initialProduct) {
        productsAPI.detail(id).then(({ ok, data }) => {
          if (ok) {
            const nextProduct = data.product || data;
            setProduct(nextProduct);
            setActiveImage((nextProduct.gallery_urls && nextProduct.gallery_urls[0]) || nextProduct.image_url || null);
          }
          setLoading(false);
        });
      }
      productsAPI.reviews(id).then(({ ok, data }) => {
        if (ok) setReviews(Array.isArray(data) ? data : (data.reviews || []));
      });
    }
  }, [id]);

  const avgRating = reviews.length
    ? (reviews.reduce((s, r) => s + r.rating, 0) / reviews.length).toFixed(1)
    : 0;

  const handleAddCart = async () => {
    if (!user) { Alert.alert('Sign In', 'Please sign in to add items to cart.', [{ text: 'Sign In', onPress: () => navigation.navigate('Login') }, { text: 'Cancel' }]); return; }
    setAdding(true);
    const ok = await addToCart(product.id, qty);
    setAdding(false);
    if (ok) Alert.alert('Added! 🛍️', `${qty}× ${product.name} added to your cart.`, [{ text: 'Continue Shopping' }, { text: 'View Cart', onPress: () => navigation.navigate('Cart') }]);
  };

  if (loading || !product) {
    return (
      <SafeAreaView style={styles.safe} edges={['top']}>
        <View style={styles.header}>
          <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
            <Ionicons name="arrow-back" size={22} color={COLORS.white} />
          </TouchableOpacity>
        </View>
        <View style={styles.loader}><ActivityIndicator size="large" color={COLORS.accent} /></View>
      </SafeAreaView>
    );
  }

  const emoji = EMOJI_MAP[product.category] || '📦';
  const outOfStock = product.stock <= 0;
  const lowStock   = !outOfStock && product.stock <= 5;
  const gallery = product.gallery_urls?.length ? product.gallery_urls : (product.image_url ? [product.image_url] : []);

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity style={styles.backBtn} onPress={() => navigation.goBack()} activeOpacity={0.8}>
          <Ionicons name="arrow-back" size={22} color={COLORS.white} />
        </TouchableOpacity>
        <Text style={styles.headerTitle} numberOfLines={1}>{product.name}</Text>
        <TouchableOpacity style={styles.wishBtn} onPress={() => setInWish(!inWish)} activeOpacity={0.8}>
          <Ionicons name={inWish ? 'heart' : 'heart-outline'} size={22} color={inWish ? '#EF4444' : COLORS.white} />
        </TouchableOpacity>
      </View>

      <ScrollView showsVerticalScrollIndicator={false}>
        {/* Image */}
        <View style={styles.imageBox}>
          {activeImage
            ? <Image source={{ uri: activeImage }} style={styles.image} resizeMode="cover" />
            : <Text style={styles.imgEmoji}>{emoji}</Text>
          }
          {lowStock   && <View style={[styles.stockBadge, { backgroundColor: COLORS.error }]}><Text style={styles.stockText}>Only {product.stock} left!</Text></View>}
          {outOfStock && <View style={[styles.stockBadge, { backgroundColor: COLORS.muted }]}><Text style={styles.stockText}>Out of Stock</Text></View>}
        </View>
        {gallery.length > 1 && (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.galleryRow}>
            {gallery.map((image, index) => (
              <TouchableOpacity key={`${image}-${index}`} style={[styles.galleryThumb, activeImage === image && styles.galleryThumbActive]} onPress={() => setActiveImage(image)} activeOpacity={0.85}>
                <Image source={{ uri: image }} style={styles.galleryThumbImg} resizeMode="cover" />
              </TouchableOpacity>
            ))}
          </ScrollView>
        )}

        <View style={styles.body}>
          {/* Category + Name */}
          <Text style={styles.category}>{product.category || 'General'}</Text>
          <Text style={styles.name}>{product.name}</Text>
          <Text style={styles.vendor}>by {product.vendor}</Text>

          {/* Rating + Price row */}
          <View style={styles.metaRow}>
            <View style={styles.ratingWrap}>
              <Stars rating={avgRating} />
              <Text style={styles.ratingText}>{avgRating > 0 ? avgRating : 'No reviews'}</Text>
              {reviews.length > 0 && <Text style={styles.reviewCount}>({reviews.length})</Text>}
            </View>
            <Text style={styles.price}>GH₵{parseFloat(product.price).toFixed(2)}</Text>
          </View>

          {/* Meta chips */}
          <View style={styles.chips}>
            {[
              { icon: 'cube-outline',       label: outOfStock ? 'Out of stock' : `${product.stock} in stock` },
              { icon: 'car-outline',        label: 'Fast delivery' },
              { icon: 'shield-checkmark',   label: 'Verified' },
              { icon: 'refresh-outline',    label: '7-day returns' },
            ].map(c => (
              <View key={c.label} style={styles.chip}>
                <Ionicons name={c.icon} size={11} color={COLORS.accent} />
                <Text style={styles.chipText}>{c.label}</Text>
              </View>
            ))}
          </View>

          {/* QTY + CART */}
          {!outOfStock && (
            <View style={styles.cartRow}>
              <View style={styles.qtyWrap}>
                <TouchableOpacity style={styles.qtyBtn} onPress={() => setQty(Math.max(1, qty - 1))}>
                  <Ionicons name="remove" size={18} color={COLORS.text} />
                </TouchableOpacity>
                <Text style={styles.qtyVal}>{qty}</Text>
                <TouchableOpacity style={styles.qtyBtn} onPress={() => setQty(Math.min(product.stock, qty + 1))}>
                  <Ionicons name="add" size={18} color={COLORS.text} />
                </TouchableOpacity>
              </View>
              <TouchableOpacity style={styles.addBtn} onPress={handleAddCart} disabled={adding} activeOpacity={0.85}>
                {adding
                  ? <ActivityIndicator color={COLORS.accent} />
                  : <><Ionicons name="bag-add" size={18} color={COLORS.accent} /><Text style={styles.addBtnText}>Add to Cart</Text></>
                }
              </TouchableOpacity>
            </View>
          )}
          {!outOfStock && (
            <TouchableOpacity
              style={styles.buyNowBtn}
              onPress={() => { handleAddCart(); setTimeout(() => navigation.navigate('Checkout'), 500); }}
              activeOpacity={0.85}
            >
              <Ionicons name="flash" size={16} color="#000" />
              <Text style={styles.buyNowText}>Buy Now</Text>
            </TouchableOpacity>
          )}

          {/* Tabs */}
          <View style={styles.tabs}>
            {['description', 'reviews'].map(tab => (
              <TouchableOpacity
                key={tab}
                style={[styles.tabBtn, activeTab === tab && styles.tabActive]}
                onPress={() => setActiveTab(tab)}
              >
                <Text style={[styles.tabLabel, activeTab === tab && styles.tabLabelActive]}>
                  {tab === 'description' ? 'Description' : `Reviews (${reviews.length})`}
                </Text>
              </TouchableOpacity>
            ))}
          </View>

          {activeTab === 'description' ? (
            <View style={styles.tabContent}>
              <Text style={styles.descText}>
                {product.description || 'Quality product available on Digi Shop. Secure payment via MTN MoMo, card and more. Fast delivery across Ghana.'}
              </Text>
              {['Authentic product from verified seller', 'Secure payment', 'Fast delivery across Ghana', '7-day returns accepted'].map(b => (
                <View key={b} style={styles.bullet}>
                  <View style={styles.bulletDot}><Text style={{ fontSize: 9, color: COLORS.success }}>✓</Text></View>
                  <Text style={styles.bulletText}>{b}</Text>
                </View>
              ))}
            </View>
          ) : (
            <View style={styles.tabContent}>
              {reviews.length === 0 ? (
                <View style={styles.noReviews}>
                  <Text style={{ fontSize: 32 }}>⭐</Text>
                  <Text style={styles.noReviewsText}>No reviews yet. Be the first!</Text>
                </View>
              ) : reviews.map((r, i) => (
                <View key={i} style={styles.reviewCard}>
                  <View style={styles.reviewHeader}>
                    <View style={styles.reviewAvatar}>
                      <Text style={styles.reviewAvatarText}>{(r.reviewer || r.name || '?')[0].toUpperCase()}</Text>
                    </View>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.reviewerName}>{r.reviewer || r.name}</Text>
                      <Stars rating={r.rating} size={12} />
                    </View>
                    <Text style={styles.reviewDate}>{r.date || ''}</Text>
                  </View>
                  <Text style={styles.reviewText}>{r.comment}</Text>
                </View>
              ))}
            </View>
          )}
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe:          { flex: 1, backgroundColor: COLORS.bg },
  header:        { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 16, paddingVertical: 12, backgroundColor: COLORS.primary, gap: 10 },
  backBtn:       { width: 36, height: 36, borderRadius: 10, backgroundColor: 'rgba(255,255,255,0.1)', alignItems: 'center', justifyContent: 'center' },
  wishBtn:       { width: 36, height: 36, borderRadius: 10, backgroundColor: 'rgba(255,255,255,0.1)', alignItems: 'center', justifyContent: 'center' },
  headerTitle:   { flex: 1, fontSize: 15, fontWeight: '700', color: '#fff' },
  loader:        { flex: 1, alignItems: 'center', justifyContent: 'center' },
  imageBox:      { width: '100%', aspectRatio: 1, backgroundColor: COLORS.white, alignItems: 'center', justifyContent: 'center', position: 'relative' },
  image:         { width: '100%', height: '100%' },
  galleryRow:    { paddingHorizontal: 16, paddingVertical: 12, gap: 10 },
  galleryThumb:  { width: 72, height: 72, borderRadius: 14, overflow: 'hidden', borderWidth: 2, borderColor: 'transparent', backgroundColor: COLORS.white },
  galleryThumbActive: { borderColor: COLORS.accent },
  galleryThumbImg: { width: '100%', height: '100%' },
  imgEmoji:      { fontSize: 96 },
  stockBadge:    { position: 'absolute', top: 12, left: 12, borderRadius: RADIUS.sm, paddingHorizontal: 10, paddingVertical: 4 },
  stockText:     { fontSize: 11, fontWeight: '800', color: '#fff' },
  body:          { padding: 18 },
  category:      { fontSize: 10, fontWeight: '800', color: COLORS.accentDark, textTransform: 'uppercase', letterSpacing: 0.8, marginBottom: 4 },
  name:          { fontSize: 22, fontWeight: '900', color: COLORS.text, letterSpacing: -0.5, lineHeight: 28, marginBottom: 4 },
  vendor:        { fontSize: 13, color: COLORS.textLight, marginBottom: 14 },
  metaRow:       { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 16 },
  ratingWrap:    { flexDirection: 'row', alignItems: 'center', gap: 6 },
  ratingText:    { fontSize: 13, fontWeight: '800', color: COLORS.text },
  reviewCount:   { fontSize: 12, color: COLORS.muted },
  price:         { fontSize: 26, fontWeight: '900', color: COLORS.text, letterSpacing: -0.5 },
  chips:         { flexDirection: 'row', flexWrap: 'wrap', gap: 7, marginBottom: 20 },
  chip:          { flexDirection: 'row', alignItems: 'center', gap: 5, backgroundColor: COLORS.white, borderWidth: 1, borderColor: COLORS.border, borderRadius: RADIUS.sm, paddingHorizontal: 10, paddingVertical: 6 },
  chipText:      { fontSize: 11, fontWeight: '600', color: COLORS.text },
  cartRow:       { flexDirection: 'row', gap: 10, marginBottom: 10 },
  qtyWrap:       { flexDirection: 'row', alignItems: 'center', borderWidth: 1.5, borderColor: COLORS.border, borderRadius: 12, overflow: 'hidden' },
  qtyBtn:        { width: 40, height: 48, alignItems: 'center', justifyContent: 'center', backgroundColor: COLORS.bg },
  qtyVal:        { width: 44, textAlign: 'center', fontSize: 16, fontWeight: '800', color: COLORS.text },
  addBtn:        { flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, backgroundColor: COLORS.primary, borderRadius: 12, height: 48, ...SHADOW.md },
  addBtnText:    { fontSize: SIZES.md, fontWeight: '800', color: COLORS.accent },
  buyNowBtn:     { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, backgroundColor: COLORS.accent, borderRadius: 12, height: 48, marginBottom: 24 },
  buyNowText:    { fontSize: SIZES.md, fontWeight: '900', color: '#000' },
  tabs:          { flexDirection: 'row', borderBottomWidth: 1.5, borderBottomColor: COLORS.border, marginBottom: 16 },
  tabBtn:        { flex: 1, paddingVertical: 11, alignItems: 'center', borderBottomWidth: 2, borderBottomColor: 'transparent', marginBottom: -1.5 },
  tabActive:     { borderBottomColor: COLORS.primary },
  tabLabel:      { fontSize: 13, fontWeight: '700', color: COLORS.muted },
  tabLabelActive:{ color: COLORS.text },
  tabContent:    { paddingBottom: 24 },
  descText:      { fontSize: 14, color: COLORS.textLight, lineHeight: 22, marginBottom: 16 },
  bullet:        { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 10 },
  bulletDot:     { width: 20, height: 20, borderRadius: 10, backgroundColor: COLORS.successBg, alignItems: 'center', justifyContent: 'center' },
  bulletText:    { fontSize: 13, color: COLORS.text },
  noReviews:     { alignItems: 'center', paddingVertical: 32, gap: 8 },
  noReviewsText: { fontSize: 13, color: COLORS.muted },
  reviewCard:    { backgroundColor: COLORS.white, borderRadius: RADIUS.md, padding: 14, marginBottom: 10, ...SHADOW.sm },
  reviewHeader:  { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 8 },
  reviewAvatar:  { width: 32, height: 32, borderRadius: 16, backgroundColor: COLORS.accent, alignItems: 'center', justifyContent: 'center' },
  reviewAvatarText: { fontSize: 13, fontWeight: '800', color: '#000' },
  reviewerName:  { fontSize: 13, fontWeight: '700', color: COLORS.text, marginBottom: 2 },
  reviewDate:    { fontSize: 11, color: COLORS.muted },
  reviewText:    { fontSize: 13, color: COLORS.textLight, lineHeight: 20 },
});
