import React, { useState } from 'react';
import { ActivityIndicator, Alert, Image, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { useAuth } from '../context/AuthContext';

export default function LoginScreen() {
  const { login } = useAuth();
  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [busy, setBusy] = useState(false);

  const onSubmit = async () => {
    if (!identifier.trim() || !password) return Alert.alert('Required', 'Enter email/mobile and password.');
    setBusy(true);
    try {
      await login(identifier.trim(), password);
    } catch (e: any) {
      Alert.alert('Login Failed', e?.response?.data?.message || 'Unable to sign in.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <View style={s.container}>
      <View style={s.brandRow}>
        <Image source={require('../../assets/logo.jpg')} style={s.logo} resizeMode="contain" />
        <Image source={require('../../assets/founder.jpg')} style={s.founder} resizeMode="cover" />
      </View>
      <Text style={s.brand}>SANVEEN Real-Estate &amp; Promoters</Text>
      <Text style={s.sub}>K. Sivaprakash · Founder</Text>
      <Text style={s.sub}>Admin &amp; Sales Team Portal</Text>
      <TextInput style={s.input} placeholder="Email or Mobile" autoCapitalize="none" value={identifier} onChangeText={setIdentifier} />
      <TextInput style={s.input} placeholder="Password" secureTextEntry value={password} onChangeText={setPassword} />
      <TouchableOpacity style={s.btn} onPress={onSubmit} disabled={busy}>
        {busy ? <ActivityIndicator color="#fff" /> : <Text style={s.btnText}>Sign In</Text>}
      </TouchableOpacity>
    </View>
  );
}

const s = StyleSheet.create({
  container: { flex: 1, justifyContent: 'center', padding: 24, backgroundColor: '#ffffff' },
  brandRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 16, marginBottom: 12 },
  logo: { width: 140, height: 110 },
  founder: { width: 96, height: 120, borderRadius: 16 },
  brand: { fontSize: 20, fontWeight: '700', color: '#0b1f3a', textAlign: 'center' },
  sub: { fontSize: 13, color: '#64748b', textAlign: 'center', marginBottom: 28, marginTop: 4 },
  input: { backgroundColor: '#f8fafc', borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 8, padding: 12, marginBottom: 14 },
  btn: { backgroundColor: '#0b1f3a', padding: 14, borderRadius: 8, alignItems: 'center' },
  btnText: { color: '#fff', fontWeight: '600', fontSize: 16 },
});
