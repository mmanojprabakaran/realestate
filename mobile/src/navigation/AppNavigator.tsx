import React from 'react';
import { ActivityIndicator, View } from 'react-native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../context/AuthContext';
import LoginScreen from '../screens/LoginScreen';
import DashboardScreen from '../screens/DashboardScreen';
import PropertiesScreen from '../screens/PropertiesScreen';
import PropertyDetailScreen from '../screens/PropertyDetailScreen';
import EnquiriesScreen from '../screens/EnquiriesScreen';
import EnquiryDetailScreen from '../screens/EnquiryDetailScreen';
import FollowupsScreen from '../screens/FollowupsScreen';
import ProfileScreen from '../screens/ProfileScreen';
import AddPropertyScreen from '../screens/AddPropertyScreen';

const Stack = createNativeStackNavigator();
const Tab = createBottomTabNavigator();

function MainTabs() {
  return (
    <Tab.Navigator
      screenOptions={({ route }) => ({
        tabBarActiveTintColor: '#0b1f3a',
        tabBarIcon: ({ color, size }) => {
          const map: Record<string, keyof typeof Ionicons.glyphMap> = {
            Dashboard: 'speedometer-outline',
            Properties: 'business-outline',
            Enquiries: 'headset-outline',
            Followups: 'calendar-outline',
            Profile: 'person-circle-outline',
          };
          return <Ionicons name={map[route.name] || 'ellipse'} size={size} color={color} />;
        },
      })}
    >
      <Tab.Screen name="Dashboard" component={DashboardScreen} />
      <Tab.Screen name="Properties" component={PropertiesScreen} options={{ title: 'Approvals' }} />
      <Tab.Screen name="Enquiries" component={EnquiriesScreen} />
      <Tab.Screen name="Followups" component={FollowupsScreen} options={{ title: 'Follow-ups' }} />
      <Tab.Screen name="Profile" component={ProfileScreen} />
    </Tab.Navigator>
  );
}

export default function AppNavigator() {
  const { user, loading } = useAuth();
  if (loading) {
    return <View style={{ flex: 1, justifyContent: 'center', alignItems: 'center' }}><ActivityIndicator size="large" color="#0b1f3a" /></View>;
  }

  return (
    <Stack.Navigator>
      {!user ? (
        <Stack.Screen name="Login" component={LoginScreen} options={{ headerShown: false }} />
      ) : (
        <>
          <Stack.Screen name="Main" component={MainTabs} options={{ headerShown: false }} />
          <Stack.Screen name="PropertyDetail" component={PropertyDetailScreen} options={{ title: 'Property Review' }} />
          <Stack.Screen name="AddProperty" component={AddPropertyScreen} options={{ title: 'Add property' }} />
          <Stack.Screen name="EnquiryDetail" component={EnquiryDetailScreen} options={{ title: 'CRM Enquiry' }} />
        </>
      )}
    </Stack.Navigator>
  );
}
