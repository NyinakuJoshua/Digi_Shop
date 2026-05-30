import React, { createContext, useContext, useState, useEffect } from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { cartAPI } from '../api/config';
import { useAuth } from './AuthContext';

const CartContext = createContext(null);

export function CartProvider({ children }) {
  const { user } = useAuth();
  const [items,   setItems]   = useState([]);
  const [loading, setLoading] = useState(false);

  const subtotal  = items.reduce((s, i) => s + parseFloat(i.price) * i.quantity, 0);
  const itemCount = items.reduce((s, i) => s + i.quantity, 0);

  // Fetch cart when user logs in
  useEffect(() => {
    if (user) fetchCart();
    else      setItems([]);
  }, [user]);

  const fetchCart = async () => {
    setLoading(true);
    const { ok, data } = await cartAPI.get();
    if (ok && Array.isArray(data.items)) setItems(data.items);
    setLoading(false);
  };

  const addToCart = async (productId, qty = 1) => {
    const { ok, data } = await cartAPI.add(productId, qty);
    if (ok) await fetchCart();
    return ok;
  };

  const updateQty = async (productId, qty) => {
    await cartAPI.update(productId, qty);
    await fetchCart();
  };

  const removeItem = async (productId) => {
    await cartAPI.remove(productId);
    setItems(prev => prev.filter(i => i.product_id !== productId));
  };

  const clearCart = async () => {
    await cartAPI.clear();
    setItems([]);
  };

  return (
    <CartContext.Provider value={{
      items, loading, subtotal, itemCount,
      fetchCart, addToCart, updateQty, removeItem, clearCart,
    }}>
      {children}
    </CartContext.Provider>
  );
}

export const useCart = () => useContext(CartContext);
